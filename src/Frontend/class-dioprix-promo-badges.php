<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Promo_Badges {
	private static $rendered = array();

	/** The Free edition shows the standard badge in the standard colors; shapes and colors are part of Pro. */
	const DEFAULT_BG = '#62bd5a';
	const DEFAULT_FG = '#ffffff';

	public static function colors() {
		return array( 'bg' => self::DEFAULT_BG, 'fg' => self::DEFAULT_FG );
	}

	public static function shape() {
		return 'standard';
	}

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'render' ), 8 );
		// Product page: printed after the gallery and moved onto the main photo by the script.
		add_action( 'woocommerce_before_single_product_summary', array( __CLASS__, 'render_single' ), 25 );
		// Themes with their own product page layout (Flatsome, Woodmart, …) may not run the hook above.
		add_action( 'wp_footer', array( __CLASS__, 'render_single' ), 5 );
		// Block themes: the product gallery block.
		add_filter( 'render_block_woocommerce/product-image-gallery', array( __CLASS__, 'append_to_gallery_block' ) );
	}

	public static function assets() {
		if ( is_admin() || 'yes' !== get_option( 'dlv_sdr_promo_badges_enabled_9a7c', 'yes' ) ) return;
		wp_enqueue_style( 'dioprix-promo-badges', DIOPRIX_URL . 'assets/frontend/promo-badges.css', array(), Dioprix_Bootstrap::asset_version( 'assets/frontend/promo-badges.css' ) );
		$colors = self::colors();
		wp_add_inline_style( 'dioprix-promo-badges', '.dioprix-promo-badge{background-color:' . $colors['bg'] . ';color:' . $colors['fg'] . '!important}' );
		wp_enqueue_script( 'dioprix-promo-badges', DIOPRIX_URL . 'assets/frontend/promo-badges.js', array(), Dioprix_Bootstrap::asset_version( 'assets/frontend/promo-badges.js' ), true );
		wp_localize_script( 'dioprix-promo-badges', 'dioprixPromoBadges', array(
			'style' => get_option( 'dlv_sdr_promo_badge_style_9a7c', 'inside-left' ),
			'shape' => self::shape(),
		) );
	}

	private static $single_done = false;

	/** Badge on the main photo of the product page. */
	public static function render_single() {
		if ( self::$single_done || 'yes' !== get_option( 'dlv_sdr_promo_badges_enabled_9a7c', 'yes' ) ) return;
		if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
		// The page's own product, not a related product left in the global loop variable.
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product instanceof WC_Product ) return;
		$rule = self::rule_for_product( $product );
		if ( ! $rule ) return;
		$text = self::badge_text( $rule->ID );
		if ( '' === $text ) return;
		self::$single_done = true;
		echo '<span class="dioprix-promo-badge" data-dioprix-promo-badge="1" data-context="single">' . esc_html( $text ) . '</span>';
	}

	public static function append_to_gallery_block( $content ) {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) return $content;
		ob_start();
		self::render_single();
		return $content . ob_get_clean();
	}

	public static function render() {
		if ( 'yes' !== get_option( 'dlv_sdr_promo_badges_enabled_9a7c', 'yes' ) ) return;
		global $product;
		if ( ! $product instanceof WC_Product ) return;
		$product_id = $product->get_id();
		if ( isset( self::$rendered[ $product_id ] ) ) return;
		$rule = self::rule_for_product( $product );
		if ( ! $rule ) return;
		self::$rendered[ $product_id ] = true;
		$text = self::badge_text( $rule->ID );
		if ( '' === $text ) return;
		echo '<span class="dioprix-promo-badge" data-dioprix-promo-badge="1">' . esc_html( $text ) . '</span>';
	}

	private static function rule_for_product( $product ) {
		$product_id = $product->get_id();
		$parent_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product_id;
		$category_ids = wc_get_product_term_ids( $parent_id, 'product_cat' );
		foreach ( Dioprix_Rule_Store::execution_rules() as $rule ) {
			$id = $rule->ID;
			if ( '1' !== Dioprix_Rule_Store::meta( $id, 'promo_badge_enabled', '0' ) ) continue;
			if ( ! Dioprix_Rule_Conditions::schedule_and_role_match( $id ) ) continue;
			$scope = Dioprix_Rule_Store::meta( $id, 'scope', 'products' );
			if ( 'cart' === $scope ) continue;
			$excluded_products = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $id, 'excluded_product_ids', array() ) );
			$excluded_categories = array_map( 'absint', (array) Dioprix_Rule_Store::meta( $id, 'excluded_category_ids', array() ) );
			if ( in_array( $product_id, $excluded_products, true ) || in_array( $parent_id, $excluded_products, true ) || array_intersect( $excluded_categories, $category_ids ) ) continue;
			$match = false;
			if ( 'products' === $scope ) $match = (bool) array_intersect( array( $product_id, $parent_id ), array_map( 'absint', (array) Dioprix_Rule_Store::meta( $id, 'product_ids', array() ) ) );
			elseif ( 'categories' === $scope ) $match = (bool) array_intersect( $category_ids, array_map( 'absint', (array) Dioprix_Rule_Store::meta( $id, 'category_ids', array() ) ) );
			if ( $match ) return $rule; // execution order is the badge priority.
		}
		return null;
	}

	private static function badge_text( $rule_id ) {
		$type = Dioprix_Rule_Store::meta( $rule_id, 'discount_type', 'percentage' );
		$amount = (float) Dioprix_Rule_Store::meta( $rule_id, 'amount', 0 );
		$tiers = (array) Dioprix_Rule_Store::meta( $rule_id, 'quantity_tiers', array() );
		$max = 0.0;
		foreach ( $tiers as $tier ) $max = max( $max, (float) ( $tier['discount'] ?? 0 ) );
		$custom = trim( (string) Dioprix_Rule_Store::meta( $rule_id, 'promo_badge_text', '' ) );
		if ( '' === $custom ) {
			if ( 'quantity_tier' === $type ) $custom = __( 'UP TO −{max_discount}%', 'dioprix-pricing-rules' );
			elseif ( 'percentage' === $type ) $custom = '−{discount}%';
			else $custom = __( 'SPECIAL OFFER', 'dioprix-pricing-rules' );
		}
		$format = static function( $n ) { $v = number_format_i18n( (float) $n, 2 ); $v = rtrim( $v, '0' ); return rtrim( $v, ".," ); };
		return strtr( $custom, array( '{discount}' => $format( $amount ), '{max_discount}' => $format( $max ?: $amount ) ) );
	}
}
