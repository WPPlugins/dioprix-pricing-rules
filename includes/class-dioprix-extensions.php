<?php
defined( 'ABSPATH' ) || exit;

/**
 * Extension points of the Free edition.
 *
 * Dioprix Pro does not use these hooks: it is a separate, complete edition that replaces Free
 * (see the main plugin file). The hooks are for small extensions by other developers, which run together
 * with the Free edition.
 *
 * Actions
 * - dioprix_loaded                          The Free edition has loaded its classes (plugins_loaded, priority 20).
 * - dioprix_engines_loaded                  The storefront engines of the Free edition are running (WooCommerce active).
 * - dioprix_rule_form_fields( $rule_id, $scope )      Extra rows in the main table of the rule form.
 * - dioprix_rule_form_conditions( $rule_id, $scope )  Extra rows in "Schedule and audience" (shown instead of the locked rows).
 * - dioprix_rule_saved( $rule_id, $data )             After a rule was saved from the rule form (nonce and capability already checked).
 * - dioprix_settings_panel_{tab}                      Content of a locked settings tab (general, gifts, announcement, signup) supplied by an extension.
 * - dioprix_settings_saved                            After the settings form was saved (nonce and capability already checked).
 * - dioprix_home_after                                End of the plugin home page.
 *
 * Filters
 * - dioprix_pro_active( $installed )                  True when Pro is installed (option dioprix_pro_installed): upsell pages, banners and the menu button are hidden.
 * - dioprix_rule_sections( $sections )                Rule sections that are listed, ordered and applied.
 * - dioprix_section_scopes( $scopes )                 Section => rule scope of a new rule in that section.
 * - dioprix_rule_types( $types, $scope )              Rule types that can be chosen and saved for a scope.
 * - dioprix_rule_type_labels( $labels, $scope )       Labels of the rule types in the rule form.
 * - dioprix_rule_save_data( $data, $rule_id, $scope ) Values written when a rule is saved from the rule form.
 * - dioprix_rule_meta_keys( $keys )                   Rule fields written by the rule form.
 * - dioprix_can_apply_rule( $can, $rule_id )          Whether a rule may be applied at all (Free: Free types without Pro-only limits).
 * - dioprix_rule_conditions_met( $met, $rule_id, $timestamp ) Runtime conditions of a rule (Free: active dates).
 * - dioprix_show_review_notice( $show )              Whether the review request is due (moment of success or 3 days after activation; DIOPRIX_REVIEW_NOTICE on).
 *
 * The engines of the Free edition apply only the rule types they implement; an extension applies its own types.
 */
final class Dioprix_Extensions {
	/** Version of the extension API, for add-ons that need to check it. */
	const API_VERSION = '1.0';

	/**
	 * True when the store owns Pro: Pro writes its version to the option dioprix_pro_installed. Then the Free edition
	 * (for example while Pro is switched off for a test) shows no invitations to upgrade.
	 */
	public static function pro_active() {
		return (bool) apply_filters( 'dioprix_pro_active', '' !== (string) get_option( 'dioprix_pro_installed', '' ) );
	}

	/** Rule sections that are listed, ordered and applied. */
	public static function sections() {
		$sections = apply_filters( 'dioprix_rule_sections', Dioprix_Upsell::FREE_SECTIONS );
		return array_values( array_unique( array_filter( (array) $sections, 'is_string' ) ) );
	}

	/** Scope of a new rule in a section. */
	public static function section_scopes() {
		$scopes = array(
			'product_rules'   => 'products',
			'category_rules'  => 'categories',
			'cart_rules'      => 'cart',
			'bonus_rules'     => 'products',
			'attribute_rules' => 'attributes',
			'tag_bonus_rules' => 'tags',
		);
		return (array) apply_filters( 'dioprix_section_scopes', $scopes );
	}

	/** Rule types that can be chosen and saved for a scope. */
	public static function rule_types( $scope ) {
		$types = Dioprix_Upsell::FREE_TYPES[ $scope ] ?? array();
		return array_values( array_unique( array_filter( (array) apply_filters( 'dioprix_rule_types', $types, $scope ), 'is_string' ) ) );
	}

	/** Rule fields written by the rule form. */
	public static function meta_keys() {
		return array_values( array_unique( (array) apply_filters( 'dioprix_rule_meta_keys', Dioprix_Rule_Store::META_KEYS ) ) );
	}

	/** Whether a rule may be applied at all. */
	public static function can_apply_rule( $rule_id ) {
		return (bool) apply_filters( 'dioprix_can_apply_rule', Dioprix_Upsell::is_free_rule( $rule_id ), $rule_id );
	}
}
