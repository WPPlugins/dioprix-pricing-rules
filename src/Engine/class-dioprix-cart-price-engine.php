<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Cart_Price_Engine {
	private static $running = false;

	public static function init() {
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_prices' ), 30 );
		add_filter( 'woocommerce_cart_item_price', array( __CLASS__, 'render_cart_price' ), 20, 3 );
	}

	public static function apply_prices( $cart ) {
		if ( 'yes' !== get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' ) || self::$running || ! $cart || $cart->is_empty() || ( is_admin() && ! wp_doing_ajax() ) ) return;
		self::$running = true;

		$base_prices = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( ! isset( $cart->cart_contents[ $key ]['dlv_sdr_original_price'] ) ) {
				$cart->cart_contents[ $key ]['dlv_sdr_original_price'] = (float) $item['data']->get_price( 'edit' );
			}
			$base_prices[ $key ] = (float) $cart->cart_contents[ $key ]['dlv_sdr_original_price'];
			$cart->cart_contents[ $key ]['dlv_sdr_adjusted_price'] = $base_prices[ $key ];
			$item['data']->set_price( $base_prices[ $key ] );
		}
		if ( ! Dioprix_Compatibility::discounts_allowed( $cart ) ) {
			self::$running = false;
			return;
		}

		$mode = get_option( 'dlv_sdr_calculation_mode_9a7c', 'stack' );
		foreach ( Dioprix_Rule_Store::execution_rules() as $rule ) {
			$type = Dioprix_Rule_Store::meta( $rule->ID, 'discount_type', 'percentage' );
			// A fixed amount off the whole cart is a cart fee (Dioprix_Discount_Engine).
			if ( ! in_array( $type, array( 'percentage', 'quantity_tier', 'fixed_price', 'fixed' ), true ) || ( 'fixed' === $type && 'cart' === Dioprix_Rule_Store::meta( $rule->ID, 'scope', 'cart' ) ) || ! Dioprix_Rule_Conditions::schedule_and_role_match( $rule->ID ) ) continue;
			$keys = self::matching_keys( $rule->ID, $cart );
			$quantity = 0;
			$subtotal = 0.0;
			foreach ( $keys as $key ) {
				$quantity += (int) $cart->cart_contents[ $key ]['quantity'];
				$subtotal += $base_prices[ $key ] * (int) $cart->cart_contents[ $key ]['quantity'];
			}
			if ( ! self::ranges_match( $rule->ID, $quantity, $subtotal ) ) continue;
			$amount = 'quantity_tier' === $type ? self::tier_discount( $rule->ID, $quantity ) : max( 0, (float) Dioprix_Rule_Store::meta( $rule->ID, 'amount', 0 ) );
			if ( 'quantity_tier' === $type && $amount <= 0 ) continue;
			$max_discount = max( 0, (float) Dioprix_Rule_Store::meta( $rule->ID, 'max_discount', 0 ) );
			if ( $max_discount > 0 && $subtotal > 0 && 'percentage' === $type && 'cart' === Dioprix_Rule_Store::meta( $rule->ID, 'scope', 'cart' ) ) $amount = min( $amount, 100 * $max_discount / $subtotal );
			foreach ( $keys as $key ) {
				$current = (float) $cart->cart_contents[ $key ]['dlv_sdr_adjusted_price'];
				$base = 'stack' === $mode ? $current : $base_prices[ $key ];
				if ( in_array( $type, array( 'percentage', 'quantity_tier' ), true ) ) {
					$candidate = $base * ( 1 - min( 100, $amount ) / 100 );
				} elseif ( 'fixed_price' === $type ) {
					$candidate = min( $base, $amount );
				} else {
					$candidate = max( 0, $base - $amount );
				}
				$adjusted = max( 0, 'best' === $mode ? min( $current, $candidate ) : $candidate );
				$cart->cart_contents[ $key ]['dlv_sdr_adjusted_price'] = $adjusted;
			}
			if ( 'first' === $mode ) break;
			if ( '1' === Dioprix_Rule_Store::meta( $rule->ID, 'stop_processing', '0' ) ) break;
		}

		foreach ( $cart->get_cart() as $key => $item ) {
			$item['data']->set_price( $cart->cart_contents[ $key ]['dlv_sdr_adjusted_price'] );
		}
		self::$running = false;
	}

	private static function matching_keys( $rule_id, $cart ) {
		$scope = Dioprix_Rule_Store::meta( $rule_id, 'scope', 'cart' );
		$product_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'product_ids', array() ) );
		$category_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'category_ids', array() ) );
		$excluded_product_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_product_ids', array() ) );
		$excluded_category_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_category_ids', array() ) );
		$keys = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$product_id = (int) $item['product_id'];
			$variation_id = (int) $item['variation_id'];
			$term_ids = wc_get_product_term_ids( $product_id, 'product_cat' );
			if ( in_array( $product_id, $excluded_product_ids, true ) || in_array( $variation_id, $excluded_product_ids, true ) || array_intersect( $excluded_category_ids, $term_ids ) ) continue;
			$matches = 'cart' === $scope;
			if ( 'products' === $scope ) $matches = in_array( $product_id, $product_ids, true ) || in_array( $variation_id, $product_ids, true );
			if ( 'categories' === $scope ) $matches = (bool) array_intersect( $category_ids, $term_ids );
			if ( $matches ) $keys[] = $key;
		}
		return $keys;
	}

	private static function ranges_match( $rule_id, $quantity, $subtotal ) {
		if ( $quantity <= 0 || $subtotal <= 0 ) return false;
		$min_quantity = (int) Dioprix_Rule_Store::meta( $rule_id, 'min_quantity', 0 );
		$max_quantity = (int) Dioprix_Rule_Store::meta( $rule_id, 'max_quantity', 0 );
		$min_subtotal = (float) Dioprix_Rule_Store::meta( $rule_id, 'min_subtotal', 0 );
		$max_subtotal = (float) Dioprix_Rule_Store::meta( $rule_id, 'max_subtotal', 0 );
		return $quantity >= $min_quantity && ( ! $max_quantity || $quantity <= $max_quantity ) && $subtotal >= $min_subtotal && ( ! $max_subtotal || $subtotal <= $max_subtotal );
	}

	private static function tier_discount( $rule_id, $quantity ) {
		$discount = 0.0;
		foreach ( (array) Dioprix_Rule_Store::meta( $rule_id, 'quantity_tiers', array() ) as $tier ) {
			// Early quantity-tier builds could persist JSON-decoded rows as objects.
			// PHP 8 fatals when an object is read with array-offset syntax.
			if ( is_object( $tier ) ) $tier = (array) $tier;
			if ( ! is_array( $tier ) ) continue;
			if ( $quantity >= absint( $tier['quantity'] ?? 0 ) ) $discount = max( $discount, (float) ( $tier['discount'] ?? 0 ) );
		}
		return min( 100, $discount );
	}

	public static function render_cart_price( $price_html, $cart_item, $cart_item_key ) {
		if ( ! isset( $cart_item['dlv_sdr_original_price'], $cart_item['dlv_sdr_adjusted_price'] ) ) return $price_html;
		$original = (float) $cart_item['dlv_sdr_original_price'];
		$adjusted = (float) $cart_item['dlv_sdr_adjusted_price'];
		if ( $adjusted >= $original ) return $price_html;
		$product = $cart_item['data'];
		$original_display = wc_get_price_to_display( $product, array( 'price' => $original ) );
		$adjusted_display = wc_get_price_to_display( $product, array( 'price' => $adjusted ) );
		return sprintf(
			'<del aria-label="%1$s">%2$s</del> <ins aria-label="%3$s">%4$s</ins>',
			esc_attr__( 'Original price', 'dioprix-pricing-rules' ),
			wc_price( $original_display ),
			esc_attr__( 'Discounted price', 'dioprix-pricing-rules' ),
			wc_price( $adjusted_display )
		);
	}
}
