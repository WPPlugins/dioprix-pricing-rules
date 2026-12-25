<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Rule_Validator {
	public static function warnings( $rule_id ) {
		$warnings = array();
		$scope = Dioprix_Rule_Store::meta( $rule_id, 'scope', 'cart' );
		$type = Dioprix_Rule_Store::meta( $rule_id, 'discount_type', 'percentage' );
		$product_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'product_ids', array() ) );
		$category_ids = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'category_ids', array() ) );
		$excluded_products = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_product_ids', array() ) );
		$excluded_categories = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_category_ids', array() ) );

		if ( 'products' === $scope && ! $product_ids ) $warnings[] = __( 'No products are selected.', 'dioprix-pricing-rules' );
		if ( 'categories' === $scope && ! $category_ids ) $warnings[] = __( 'No categories are selected.', 'dioprix-pricing-rules' );
		if ( ! Dioprix_Extensions::can_apply_rule( $rule_id ) ) $warnings[] = __( 'This rule uses features of the Pro edition and is not applied.', 'dioprix-pricing-rules' );
		if ( in_array( $type, array( 'percentage', 'fixed', 'fixed_price' ), true ) && (float) Dioprix_Rule_Store::meta( $rule_id, 'amount', 0 ) <= 0 ) $warnings[] = __( 'Discount amount must be greater than zero.', 'dioprix-pricing-rules' );
		if ( 'quantity_tier' === $type && ! Dioprix_Rule_Store::meta( $rule_id, 'quantity_tiers', array() ) ) $warnings[] = __( 'Add at least one quantity tier.', 'dioprix-pricing-rules' );
		if ( array_intersect( $product_ids, $excluded_products ) ) $warnings[] = __( 'The same product or variation is both included and excluded.', 'dioprix-pricing-rules' );
		if ( array_intersect( $category_ids, $excluded_categories ) ) $warnings[] = __( 'The same category is both included and excluded.', 'dioprix-pricing-rules' );

		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				/* translators: %d are substituted with the corresponding discount or rule values. */
				$warnings[] = sprintf( __( 'Selected product #%d no longer exists.', 'dioprix-pricing-rules' ), $product_id );
				continue;
			}
			$term_product_id = $product->get_parent_id() ? $product->get_parent_id() : $product_id;
			if ( array_intersect( $excluded_categories, wc_get_product_term_ids( $term_product_id, 'product_cat' ) ) ) {
				/* translators: %s are substituted with the corresponding discount or rule values. */
				$warnings[] = sprintf( __( '%s is included but its category is excluded.', 'dioprix-pricing-rules' ), wp_strip_all_tags( $product->get_formatted_name() ) );
			}
		}

		self::compare_range( $warnings, $rule_id, 'min_quantity', 'max_quantity', __( 'quantity', 'dioprix-pricing-rules' ) );
		self::compare_range( $warnings, $rule_id, 'min_subtotal', 'max_subtotal', __( 'subtotal', 'dioprix-pricing-rules' ) );
		$start_date = Dioprix_Rule_Store::meta( $rule_id, 'start_date' );
		$end_date = Dioprix_Rule_Store::meta( $rule_id, 'end_date' );
		if ( $start_date && $end_date && $start_date > $end_date ) $warnings[] = __( 'The start date is later than the end date.', 'dioprix-pricing-rules' );
		return array_values( array_unique( $warnings ) );
	}

	private static function compare_range( &$warnings, $rule_id, $minimum_key, $maximum_key, $label ) {
		$minimum = (float) Dioprix_Rule_Store::meta( $rule_id, $minimum_key, 0 );
		$maximum = (float) Dioprix_Rule_Store::meta( $rule_id, $maximum_key, 0 );
		/* translators: %s are substituted with the corresponding discount or rule values. */
		if ( $maximum > 0 && $minimum > $maximum ) $warnings[] = sprintf( __( 'The minimum %s is greater than the maximum.', 'dioprix-pricing-rules' ), $label );
	}
}
