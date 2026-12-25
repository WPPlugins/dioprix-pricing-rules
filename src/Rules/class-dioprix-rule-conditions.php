<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Rule_Conditions {
	/**
	 * The rule is inside its active dates (store timezone). Add-ons check their own limits
	 * (weekdays, time, customers) through the dioprix_rule_conditions_met filter.
	 */
	public static function schedule_and_role_match( $rule_id, $timestamp = null ) {
		$timestamp = null === $timestamp ? time() : (int) $timestamp;
		$today = wp_date( 'Y-m-d', $timestamp, wp_timezone() );
		$start_date = Dioprix_Rule_Store::meta( $rule_id, 'start_date' );
		$end_date = Dioprix_Rule_Store::meta( $rule_id, 'end_date' );
		$met = ! ( ( $start_date && $today < $start_date ) || ( $end_date && $today > $end_date ) );
		return (bool) apply_filters( 'dioprix_rule_conditions_met', $met, $rule_id, $timestamp );
	}
}
