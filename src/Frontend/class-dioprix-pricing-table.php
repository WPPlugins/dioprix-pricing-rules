<?php
defined( 'ABSPATH' ) || exit;

/** Offer cards on the product page: quantity discounts and, with the offer table on, the other product and category rules. */
final class Dioprix_Pricing_Table {
	public static function init() {
		$positions = array(
			'before_price' => 9,
			'after_price'  => 15,
			'before_cart'  => 25,
			'after_cart'   => 35,
		);
		$position = get_option( 'dlv_sdr_table_position_9a7c', 'before_cart' );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render' ), $positions[ $position ] ?? 25 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function enqueue_assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
		wp_enqueue_style( 'dioprix-product-offers', DIOPRIX_URL . 'assets/frontend/product-offers.css', array(), Dioprix_Bootstrap::asset_version( 'assets/frontend/product-offers.css' ) );
		wp_enqueue_script( 'dioprix-product-offers', DIOPRIX_URL . 'assets/frontend/product-offers.js', array(), Dioprix_Bootstrap::asset_version( 'assets/frontend/product-offers.js' ), true );
	}

	public static function render() {
		if ( 'yes' !== get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' ) || ! Dioprix_Compatibility::discounts_allowed() ) return;
		global $product;
		if ( ! $product instanceof WC_Product ) return;

		$table_enabled = 'yes' === get_option( 'dlv_sdr_table_enabled_9a7c', 'no' );
		$items = array();
		foreach ( Dioprix_Rule_Store::execution_rules() as $rule ) {
			if ( ! Dioprix_Rule_Conditions::schedule_and_role_match( $rule->ID ) || ! self::matches_product( $rule->ID, $product ) ) continue;
			$type = Dioprix_Rule_Store::meta( $rule->ID, 'discount_type', 'percentage' );
			$is_quantity_offer = 'quantity_tier' === $type && '1' === Dioprix_Rule_Store::meta( $rule->ID, 'quantity_tier_product_page_enabled', '1' );
			if ( 'quantity_tier' === $type ? ! $is_quantity_offer : ! $table_enabled ) continue;

			$card_until = Dioprix_Offer_Blocks::until_label( 'card', Dioprix_Offer_Blocks::until_for_rule( $rule->ID ) );
			$order = (int) $rule->menu_order;

			if ( $is_quantity_offer ) {
				$left_template = trim( (string) Dioprix_Rule_Store::meta( $rule->ID, 'quantity_tier_left_text' ) );
				$right_template = trim( (string) Dioprix_Rule_Store::meta( $rule->ID, 'quantity_tier_right_text' ) );
				$lines = array();
				foreach ( (array) Dioprix_Rule_Store::meta( $rule->ID, 'quantity_tiers', array() ) as $tier ) {
					if ( is_object( $tier ) ) $tier = (array) $tier;
					if ( ! is_array( $tier ) ) continue;
					$quantity = max( 1, absint( $tier['quantity'] ?? 0 ) );
					$discount = min( 100, max( 0, (float) ( $tier['discount'] ?? 0 ) ) );
					if ( $discount <= 0 ) continue;
					$tokens = array( '{quantity}' => (string) $quantity, '{discount}' => wc_format_localized_decimal( $discount ) );
					/* translators: %d: number of units. */
					$left = $left_template ? strtr( $left_template, $tokens ) : sprintf( __( 'Buy %d units', 'dioprix-pricing-rules' ), $quantity );
					/* translators: %s: discount in percent. */
					$right = $right_template ? strtr( $right_template, $tokens ) : sprintf( __( '%s%% off', 'dioprix-pricing-rules' ), wc_format_localized_decimal( $discount ) );
					$lines[ $quantity ] = self::line( $left, $right );
				}
				if ( ! $lines ) continue;
				ksort( $lines );
				$items[] = array(
					'quantity' => (int) key( $lines ),
					'order'    => $order,
					'html'     => Dioprix_Offer_Blocks::card( array_values( $lines ), $card_until ),
				);
				continue;
			}

			$quantity = max( 1, (int) Dioprix_Rule_Store::meta( $rule->ID, 'min_quantity', 1 ) );
			$items[] = array(
				'quantity' => $quantity,
				'order'    => $order,
				'html'     => Dioprix_Offer_Blocks::card( array( self::line( self::left_label( $rule->ID, $quantity ), self::right_label( $rule->ID, $quantity ) ) ), $card_until ),
			);
		}
		if ( ! $items ) return;

		usort( $items, function ( $left, $right ) {
			$quantity_compare = $left['quantity'] <=> $right['quantity'];
			return $quantity_compare ?: ( $left['order'] <=> $right['order'] );
		} );
		echo '<div class="dioprix-offers dioprix-offers--position-' . esc_attr( get_option( 'dlv_sdr_table_position_9a7c', 'before_cart' ) ) . '" role="list" aria-label="' . esc_attr__( 'Available offers', 'dioprix-pricing-rules' ) . '">';
		// Every part of the block markup is escaped where it is built (Dioprix_Offer_Blocks, line()).
		foreach ( $items as $item ) echo wp_kses( $item['html'], Dioprix_Kses::allowed() );
		echo '</div>';
	}

	/** One "condition · benefit" line of a card; parts may hold the rule's own HTML. */
	private static function line( $left, $right ) {
		$html = '';
		if ( '' !== (string) $left ) $html .= '<span>' . wp_kses_post( $left ) . '</span><span class="dioprix-offer__sep" aria-hidden="true"> · </span>';
		return $html . '<span>' . wp_kses_post( $right ) . '</span>';
	}

	private static function matches_product( $rule_id, $product ) {
		$scope = Dioprix_Rule_Store::meta( $rule_id, 'scope', 'cart' );
		if ( 'cart' === $scope ) return false;
		$product_id = $product->get_id();
		$parent_id = $product->get_parent_id();
		$term_product_id = $parent_id ? $parent_id : $product_id;
		$term_ids = wc_get_product_term_ids( $term_product_id, 'product_cat' );
		$excluded_products = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_product_ids', array() ) );
		$excluded_categories = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_category_ids', array() ) );
		if ( in_array( $product_id, $excluded_products, true ) || ( $parent_id && in_array( $parent_id, $excluded_products, true ) ) || array_intersect( $excluded_categories, $term_ids ) ) return false;
		if ( 'products' === $scope ) {
			$ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'product_ids', array() ) );
			return in_array( $product_id, $ids, true ) || ( $parent_id && in_array( $parent_id, $ids, true ) );
		}
		if ( 'categories' === $scope ) return (bool) array_intersect( array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'category_ids', array() ) ), $term_ids );
		return false;
	}

	private static function left_label( $rule_id, $quantity ) {
		/* translators: %d: number of units. */
		return sprintf( __( 'Buy %d units', 'dioprix-pricing-rules' ), $quantity );
	}

	private static function right_label( $rule_id, $quantity ) {
		$type = Dioprix_Rule_Store::meta( $rule_id, 'discount_type', 'percentage' );
		$amount = (float) Dioprix_Rule_Store::meta( $rule_id, 'amount', 0 );
		/* translators: %s: discount in percent. */
		if ( 'percentage' === $type ) return sprintf( __( '%s%% off', 'dioprix-pricing-rules' ), wc_format_localized_decimal( $amount ) );
		/* translators: %s: discount amount. */
		if ( 'fixed' === $type ) return sprintf( __( '%s off', 'dioprix-pricing-rules' ), wc_price( $amount ) );
		/* translators: %s: price per item. */
		return sprintf( __( '%s each', 'dioprix-pricing-rules' ), wc_price( $amount ) );
	}
}
