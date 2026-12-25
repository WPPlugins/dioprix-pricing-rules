<?php
defined( 'ABSPATH' ) || exit;

/**
 * Fixed amount off the whole cart, added as a negative fee. Percentage cart rules and all product
 * and category rules change the item prices instead (Dioprix_Cart_Price_Engine).
 */
final class Dioprix_Discount_Engine {
	private static $calculating = false;
	/** A cart discount was added in the last calculation. */
	private static $applied = false;

	public static function has_applied_discount() {
		return self::$applied;
	}

	public static function init() {
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'calculate' ), 30 );
	}

	public static function calculate( $cart ) {
		if ( 'yes' !== get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' ) || self::$calculating || ! $cart || $cart->is_empty() || ( is_admin() && ! wp_doing_ajax() ) || ! Dioprix_Compatibility::discounts_allowed( $cart ) ) return;
		self::$calculating = true;
		self::$applied     = false;
		$remaining = max( 0, (float) $cart->get_subtotal() );
		$mode = get_option( 'dlv_sdr_calculation_mode_9a7c', 'stack' );
		$best = null;

		foreach ( Dioprix_Rule_Store::execution_rules() as $rule ) {
			$type = Dioprix_Rule_Store::meta( $rule->ID, 'discount_type', 'percentage' );
			if ( 'fixed' !== $type || 'cart' !== Dioprix_Rule_Store::meta( $rule->ID, 'scope', 'cart' ) ) continue;
			$match = self::matching_cart_values( $rule->ID, $cart );
			if ( ! self::conditions_match( $rule->ID, $match['quantity'], $match['subtotal'] ) ) continue;
			$discount = min( $match['subtotal'], max( 0, (float) Dioprix_Rule_Store::meta( $rule->ID, 'amount', 0 ) ) );
			$discount = min( $remaining, $discount );
			if ( $discount <= 0 ) continue;
			$custom_label = Dioprix_Rule_Store::meta( $rule->ID, 'cart_label' );
			/* translators: %s: rule name. */
			$label = $custom_label ? $custom_label : sprintf( __( 'Discount: %s', 'dioprix-pricing-rules' ), $rule->post_title );
			if ( 'best' === $mode ) {
				if ( null === $best || $discount > $best['discount'] ) $best = array( 'discount' => $discount, 'label' => $label );
				continue;
			}
			$cart->add_fee( $label, -1 * $discount, false );
			self::$applied = true;
			$remaining -= $discount;
			if ( 'first' === $mode ) break;
			if ( $remaining <= 0 || '1' === Dioprix_Rule_Store::meta( $rule->ID, 'stop_processing', '0' ) ) break;
		}
		if ( $best ) {
			$cart->add_fee( $best['label'], -1 * $best['discount'], false );
			self::$applied = true;
		}
		self::$calculating = false;
	}

	private static function matching_cart_values( $rule_id, $cart ) {
		$excluded_product_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_product_ids', array() ) );
		$excluded_category_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_category_ids', array() ) );
		$result = array( 'subtotal' => 0.0, 'quantity' => 0 );
		foreach ( $cart->get_cart() as $item ) {
			$product_id = (int) $item['product_id'];
			$variation_id = (int) $item['variation_id'];
			$term_ids = wc_get_product_term_ids( $product_id, 'product_cat' );
			if ( in_array( $product_id, $excluded_product_ids, true ) || in_array( $variation_id, $excluded_product_ids, true ) || array_intersect( $excluded_category_ids, $term_ids ) ) continue;
			$result['subtotal'] += (float) $item['line_subtotal'];
			$result['quantity'] += (int) $item['quantity'];
		}
		return $result;
	}

	private static function conditions_match( $rule_id, $quantity, $subtotal ) {
		if ( $subtotal <= 0 || $quantity <= 0 ) return false;
		$min_subtotal = (float) Dioprix_Rule_Store::meta( $rule_id, 'min_subtotal', 0 );
		$max_subtotal = (float) Dioprix_Rule_Store::meta( $rule_id, 'max_subtotal', 0 );
		if ( $subtotal < $min_subtotal || ( $max_subtotal && $subtotal > $max_subtotal ) ) return false;
		return Dioprix_Rule_Conditions::schedule_and_role_match( $rule_id );
	}
}
