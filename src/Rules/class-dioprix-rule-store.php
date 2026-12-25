<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Rule_Store {
	const POST_TYPE = 'dlv_sdr_rule';
	/** Fields of a rule edited by the Free edition. */
	const META_KEYS = array( 'scope', 'discount_type', 'amount', 'max_discount', 'quantity_tiers', 'quantity_tier_product_page_enabled', 'quantity_tier_left_text', 'quantity_tier_right_text', 'product_ids', 'category_ids', 'excluded_product_ids', 'excluded_category_ids', 'min_quantity', 'max_quantity', 'min_subtotal', 'max_subtotal', 'start_date', 'end_date', 'cart_label', 'stop_processing', 'promo_badge_enabled', 'promo_badge_text' );

	/** Fields holding a list of values. */
	const LIST_KEYS = array( 'quantity_tiers', 'cart_amount_tiers', 'product_ids', 'category_ids', 'tag_ids', 'attribute_term_ids', 'excluded_product_ids', 'excluded_category_ids', 'weekdays', 'user_roles', 'product_page_product_ids', 'product_page_category_ids', 'product_page_tag_ids' );

	/**
	 * Every field a rule can have, including the fields of the Pro edition. Export and import keep them,
	 * so rules can move between Free and Pro stores without losing settings.
	 */
	const ALL_META_KEYS = array( 'scope', 'discount_type', 'amount', 'max_discount', 'quantity_tiers', 'cart_amount_tiers', 'quantity_tier_product_page_enabled', 'quantity_tier_left_text', 'quantity_tier_right_text', 'product_ids', 'category_ids', 'tag_ids', 'attribute_term_ids', 'excluded_product_ids', 'excluded_category_ids', 'min_quantity', 'max_quantity', 'min_subtotal', 'max_subtotal', 'start_date', 'end_date', 'weekdays', 'start_time', 'end_time', 'user_roles', 'cart_label', 'minimum_order_message', 'stop_processing', 'buy_quantity', 'free_quantity', 'bogo_product_page_enabled', 'bogo_product_page_left_text', 'bogo_product_page_right_text', 'second_item_product_page_enabled', 'second_item_product_page_left_text', 'second_item_product_page_right_text', 'gift_product_id', 'gift_quantity', 'product_page_enabled', 'product_page_scope', 'product_page_product_ids', 'product_page_category_ids', 'product_page_tag_ids', 'product_page_left_text', 'product_page_right_text', 'promo_badge_enabled', 'promo_badge_text', 'announce_enabled', 'announce_text', 'announce_link_text', 'announce_link_url', 'countdown_enabled', 'min_order_color', 'customer_history', 'min_orders', 'min_spent', 'registered_within_days', 'announce_guests', 'announce_guest_text', 'popup_enabled', 'popup_title', 'popup_text', 'popup_delay', 'popup_color', 'popup_position', 'popup_trigger', 'popup_form', 'popup_image', 'popup_logo', 'popup_button', 'popup_tab', 'popup_snooze', 'bogo_percent', 'bogo_pick', 'bogo_limit', 'second_item_nth', 'second_item_mode', 'gift_percent', 'gift_every', 'gift_max', 'gift_choices' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
	}

	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels' => array(
					'name'          => __( 'Dioprix', 'dioprix-pricing-rules' ),
					'singular_name' => __( 'Smart Discount Rule', 'dioprix-pricing-rules' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
			)
		);
	}

	public static function all() {
		return get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => -1,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			)
		);
	}

	public static function execution_sections() {
		return Dioprix_Extensions::sections();
	}

	public static function execution_rules() {
		$defaults = self::execution_sections();
		$order = (array) get_option( 'dlv_sdr_execution_order_9a7c', $defaults );
		$order = array_values( array_unique( array_merge( array_intersect( $order, $defaults ), $defaults ) ) );
		$enabled = self::enabled_sections();
		$positions = array_flip( $order );
		$rules = array_values( array_filter( self::all(), function ( $rule ) use ( $enabled ) {
			return 'publish' === $rule->post_status && in_array( self::section_for_rule( $rule->ID ), $enabled, true ) && Dioprix_Extensions::can_apply_rule( $rule->ID );
		} ) );
		usort( $rules, function ( $left, $right ) use ( $positions ) {
			$left_section = self::section_for_rule( $left->ID );
			$right_section = self::section_for_rule( $right->ID );
			$section_compare = ( $positions[ $left_section ] ?? 99 ) <=> ( $positions[ $right_section ] ?? 99 );
			return $section_compare ?: ( (int) $left->menu_order <=> (int) $right->menu_order );
		} );
		return $rules;
	}

	/**
	 * Enabled rule sections. A section introduced after the settings were last saved
	 * (for example "attribute_rules") is not in the stored order yet and is treated as enabled.
	 */
	public static function enabled_sections() {
		$defaults = self::execution_sections();
		$enabled = (array) get_option( 'dlv_sdr_enabled_sections_9a7c', $defaults );
		$saved_order = get_option( 'dlv_sdr_execution_order_9a7c', null );
		if ( is_array( $saved_order ) ) $enabled = array_merge( $enabled, array_diff( $defaults, $saved_order ) );
		return array_values( array_intersect( $defaults, $enabled ) );
	}

	/** Rule section a rule belongs to; add-ons can place their own rule types with the dioprix_rule_section filter. */
	public static function section_for_rule( $rule_id ) {
		return (string) apply_filters( 'dioprix_rule_section', self::default_section( $rule_id ), $rule_id );
	}

	private static function default_section( $rule_id ) {
		$type = self::meta( $rule_id, 'discount_type', 'percentage' );
		$scope = self::meta( $rule_id, 'scope', 'cart' );
		if ( 'free_gift' === $type ) return 'bonus_rules';
		if ( 'tags' === $scope ) return 'tag_bonus_rules';
		if ( 'attributes' === $scope ) return 'attribute_rules';
		if ( 'categories' === $scope ) return 'category_rules';
		if ( 'cart' === $scope ) return 'cart_rules';
		return 'product_rules';
	}

	public static function get( $rule_id ) {
		$post = get_post( $rule_id );
		return $post && self::POST_TYPE === $post->post_type ? $post : null;
	}

	/**
	 * @param int        $rule_id Rule ID, 0 for a new rule.
	 * @param array      $data    Values.
	 * @param array|null $keys    Fields to write; the Free fields by default, so the Pro fields of a rule stay as they are.
	 */
	public static function save( $rule_id, $data, $keys = null ) {
		$post_data = array(
			'ID'          => $rule_id,
			'post_type'   => self::POST_TYPE,
			'post_title'  => $data['name'],
			'post_status' => $data['enabled'] ? 'publish' : 'draft',
			'menu_order'  => $data['priority'],
		);
		$result = $rule_id ? wp_update_post( $post_data, true ) : wp_insert_post( $post_data, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		foreach ( null === $keys ? Dioprix_Extensions::meta_keys() : $keys as $key ) {
			// A missing list is stored empty as a list, a missing text as an empty text.
			update_post_meta( $result, '_dlv_sdr_' . $key, $data[ $key ] ?? ( in_array( $key, self::LIST_KEYS, true ) ? array() : '' ) );
		}
		return $result;
	}

	public static function delete( $rule_id ) {
		return self::get( $rule_id ) ? wp_delete_post( $rule_id, true ) : false;
	}

	public static function meta( $rule_id, $key, $default = '' ) {
		$value = get_post_meta( $rule_id, '_dlv_sdr_' . $key, true );
		return '' === $value ? $default : $value;
	}
}
