<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Compatibility {
	public static function discounts_allowed( $cart = null ) {
		if ( 'disable_with_coupon' !== get_option( 'dlv_sdr_coupon_policy_9a7c', 'combine' ) ) return true;
		if ( null === $cart && function_exists( 'WC' ) && WC() ) $cart = WC()->cart;
		return ! $cart || ! is_callable( array( $cart, 'get_applied_coupons' ) ) || ! $cart->get_applied_coupons();
	}
}
