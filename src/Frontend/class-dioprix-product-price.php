<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Product_Price {
	private static $rendering = false;

	public static function init() {
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'render_price' ), 30, 2 );
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'add_variation_price_data' ), 30, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_variation_script' ) );
		add_action( 'wp_ajax_dioprix_price_preview', array( __CLASS__, 'ajax_price_preview' ) );
		add_action( 'wp_ajax_nopriv_dioprix_price_preview', array( __CLASS__, 'ajax_price_preview' ) );
	}

	public static function enqueue_variation_script() {
		if ( ! is_product() ) return;
		wp_enqueue_script( 'dioprix-variation-price', DIOPRIX_URL . 'assets/frontend/variation-price.js', array( 'jquery', 'wc-add-to-cart-variation' ), Dioprix_Bootstrap::asset_version( 'assets/frontend/variation-price.js' ), true );
		wp_localize_script( 'dioprix-variation-price', 'dioprixPricePreview', array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'dioprix_price_preview' ) ) );
	}

	public static function ajax_price_preview() {
		check_ajax_referer( 'dioprix_price_preview', 'nonce' );
		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_purchasable() ) wp_send_json_error( array( 'message' => __( 'Product is unavailable.', 'dioprix-pricing-rules' ) ), 404 );
		$original = (float) $product->get_price( 'edit' );
		if ( $original <= 0 ) wp_send_json_error( array( 'message' => __( 'Product price is unavailable.', 'dioprix-pricing-rules' ) ), 400 );
		$discounted = 'yes' === get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' ) && Dioprix_Compatibility::discounts_allowed() ? self::discounted_price( $product, $original, $quantity ) : $original;
		wp_send_json_success( array( 'html' => self::single_price_html( $product, $original, $discounted ) ) );
	}

	public static function render_price( $price_html, $product ) {
		if ( 'yes' !== get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' ) || self::$rendering || ( is_admin() && ! wp_doing_ajax() ) || ! $product instanceof WC_Product || ! Dioprix_Compatibility::discounts_allowed() ) return $price_html;
		if ( $product->is_type( 'variable' ) ) return self::render_variable_price( $price_html, $product );
		$original = (float) $product->get_price( 'edit' );
		if ( $original <= 0 ) return $price_html;
		self::$rendering = true;
		$discounted = self::discounted_price( $product, $original );
		self::$rendering = false;
		if ( $discounted >= $original ) return $price_html;
		$original_display = wc_get_price_to_display( $product, array( 'price' => $original ) );
		$discounted_display = wc_get_price_to_display( $product, array( 'price' => $discounted ) );
		return sprintf(
			'<del aria-label="%1$s">%2$s</del> <ins aria-label="%3$s">%4$s</ins>',
			esc_attr__( 'Original price', 'dioprix-pricing-rules' ),
			wc_price( $original_display ),
			esc_attr__( 'Discounted price', 'dioprix-pricing-rules' ),
			wc_price( $discounted_display )
		);
	}

	public static function add_variation_price_data( $data, $parent, $variation ) {
		if ( 'yes' !== get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' ) || ! $variation instanceof WC_Product_Variation || ! Dioprix_Compatibility::discounts_allowed() ) return $data;
		$original = (float) $variation->get_price( 'edit' );
		if ( $original <= 0 ) return $data;
		$discounted = self::discounted_price( $variation, $original );
		$data['dioprix_price_html'] = self::single_price_html( $variation, $original, $discounted );
		return $data;
	}

	private static function single_price_html( $product, $original, $discounted ) {
		$original_display = wc_get_price_to_display( $product, array( 'price' => $original ) );
		if ( $discounted >= $original ) return wc_price( $original_display );
		$discounted_display = wc_get_price_to_display( $product, array( 'price' => $discounted ) );
		return sprintf(
			'<del aria-label="%1$s">%2$s</del> <ins aria-label="%3$s">%4$s</ins>',
			esc_attr__( 'Original price', 'dioprix-pricing-rules' ),
			wc_price( $original_display ),
			esc_attr__( 'Discounted price', 'dioprix-pricing-rules' ),
			wc_price( $discounted_display )
		);
	}

	private static function render_variable_price( $price_html, $product ) {
		self::$rendering = true;
		$original_prices = array();
		$discounted_prices = array();
		$discounted_variations = 0;
		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || ! $variation->is_purchasable() ) continue;
			$original = (float) $variation->get_price( 'edit' );
			if ( $original <= 0 ) continue;
			$original_prices[] = wc_get_price_to_display( $variation, array( 'price' => $original ) );
			$discounted = self::discounted_price( $variation, $original );
			if ( $discounted < $original ) $discounted_variations++;
			$discounted_prices[] = wc_get_price_to_display( $variation, array( 'price' => $discounted ) );
		}
		self::$rendering = false;
		if ( ! $original_prices || ! $discounted_prices || min( $discounted_prices ) >= min( $original_prices ) && max( $discounted_prices ) >= max( $original_prices ) ) return $price_html;
		$new_html = self::price_range_html( min( $discounted_prices ), max( $discounted_prices ) );
		if ( $discounted_variations < count( $discounted_prices ) ) return $new_html;
		$old_html = self::price_range_html( min( $original_prices ), max( $original_prices ) );
		return sprintf( '<del aria-label="%1$s">%2$s</del> <ins aria-label="%3$s">%4$s</ins>', esc_attr__( 'Original price', 'dioprix-pricing-rules' ), $old_html, esc_attr__( 'Discounted price', 'dioprix-pricing-rules' ), $new_html );
	}

	private static function price_range_html( $minimum, $maximum ) {
		return $minimum !== $maximum ? wc_format_price_range( $minimum, $maximum ) : wc_price( $minimum );
	}

	private static function discounted_price( $product, $original, $quantity = 1 ) {
		$discounted = $original;
		$mode = get_option( 'dlv_sdr_calculation_mode_9a7c', 'stack' );
		foreach ( Dioprix_Rule_Store::execution_rules() as $rule ) {
			if ( 'publish' !== $rule->post_status || ! self::matches_product( $rule->ID, $product ) || ! self::conditions_match( $rule->ID, $original, $quantity ) ) continue;
			$type = Dioprix_Rule_Store::meta( $rule->ID, 'discount_type', 'percentage' );
			$amount = 'quantity_tier' === $type ? self::tier_discount( $rule->ID, $quantity ) : max( 0, (float) Dioprix_Rule_Store::meta( $rule->ID, 'amount', 0 ) );
			if ( 'quantity_tier' === $type && $amount <= 0 ) continue;
			$base = 'stack' === $mode ? $discounted : $original;
			if ( in_array( $type, array( 'percentage', 'quantity_tier' ), true ) ) $candidate = $base * ( 1 - min( 100, $amount ) / 100 );
			elseif ( 'fixed_price' === $type ) $candidate = min( $base, $amount );
			elseif ( 'fixed' === $type ) $candidate = max( 0, $base - $amount );
			else continue;
			$discounted = 'best' === $mode ? min( $discounted, $candidate ) : $candidate;
			if ( 'first' === $mode ) break;
			if ( '1' === Dioprix_Rule_Store::meta( $rule->ID, 'stop_processing', '0' ) ) break;
		}
		return max( 0, $discounted );
	}

	private static function tier_discount( $rule_id, $quantity ) {
		$discount = 0.0;
		foreach ( (array) Dioprix_Rule_Store::meta( $rule_id, 'quantity_tiers', array() ) as $tier ) {
			if ( is_object( $tier ) ) $tier = (array) $tier;
			if ( ! is_array( $tier ) ) continue;
			if ( $quantity >= absint( $tier['quantity'] ?? 0 ) ) $discount = max( $discount, (float) ( $tier['discount'] ?? 0 ) );
		}
		return min( 100, $discount );
	}

	private static function matches_product( $rule_id, $product ) {
		$scope = Dioprix_Rule_Store::meta( $rule_id, 'scope', 'cart' );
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

	private static function conditions_match( $rule_id, $unit_price, $quantity = 1 ) {
		$quantity = max( 1, (int) $quantity );
		$min_quantity = (int) Dioprix_Rule_Store::meta( $rule_id, 'min_quantity', 0 );
		$max_quantity = (int) Dioprix_Rule_Store::meta( $rule_id, 'max_quantity', 0 );
		$min_subtotal = (float) Dioprix_Rule_Store::meta( $rule_id, 'min_subtotal', 0 );
		$max_subtotal = (float) Dioprix_Rule_Store::meta( $rule_id, 'max_subtotal', 0 );
		$subtotal = $unit_price * $quantity;
		if ( $quantity < $min_quantity || ( $max_quantity && $quantity > $max_quantity ) || $subtotal < $min_subtotal || ( $max_subtotal && $subtotal > $max_subtotal ) ) return false;
		return Dioprix_Rule_Conditions::schedule_and_role_match( $rule_id );
	}
}
