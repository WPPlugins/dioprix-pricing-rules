<?php
defined( 'ABSPATH' ) || exit;

/**
 * What the Free edition can run, and the "Pro" labels shown next to features of the Pro edition.
 *
 * The Free edition contains no code of the Pro features: rules of a Pro type stay in the database
 * untouched (for example after moving from Pro back to Free), they are simply not applied.
 */
final class Dioprix_Upsell {
	/** Page about the Pro edition on the CiertoSoft site. */
	const URL = 'https://ciertosoft.com/dioprix-discount-rules-woocommerce/';

	/**
	 * Sections of the Pro page on the CiertoSoft site (HTML anchors of its blocks).
	 * "Learn more" next to a locked feature opens the section that describes it.
	 */
	const FEATURE_ANCHORS = array(
		'offer-types' => 'offer-types', // Eight kinds of offers: gifts, "Buy N, get M", every N-th, tags, attributes, cart tiers.
		'display'     => 'display',     // Badges, offer blocks, countdown, announcement bar.
		'targeting'   => 'targeting',   // Weekdays, time, customer groups, purchase history.
		'signup'      => 'signup',      // Sign-up discount and popup.
		'analytics'   => 'analytics',   // Analytics.
		'demo'        => 'demo',        // Interactive demo: badge shapes and colors, offer looks, countdown.
	);

	/** Checkout on the CiertoSoft site; a plan is added to the cart by its product ID. */
	const CHECKOUT_URL = 'https://ciertosoft.com/checkout/';

	/** Anchor of the plans on the "Free vs Pro" page: "Upgrade to Pro" buttons open that page right at the plans. */
	const PLANS_ANCHOR = 'dioprix-plans';

	/**
	 * Paid plans, the same as on the CiertoSoft site. Edit only the price and the product ID here;
	 * the crossed-out price and the saving are calculated with PRICE_MARKUP, as on the site.
	 */
	const PLANS = array(
		'year' => array(
			array( 'sites' => 1, 'price' => 79, 'product' => 37362, 'popular' => true ),
			array( 'sites' => 5, 'price' => 149, 'product' => 37363, 'popular' => false ),
		),
		'life' => array(
			array( 'sites' => 1, 'price' => 199, 'product' => 37364, 'popular' => true ),
			array( 'sites' => 5, 'price' => 399, 'product' => 37365, 'popular' => false ),
		),
	);

	/** Crossed-out price = price × (1 + markup), rounded to whole euros. */
	const PRICE_MARKUP = 0.45;

	/** Rule sections of the Free edition. */
	const FREE_SECTIONS = array( 'product_rules', 'category_rules', 'cart_rules' );

	/** Rule sections of the Pro edition, shown as locked tabs. */
	const PRO_SECTIONS = array( 'bonus_rules', 'attribute_rules', 'tag_bonus_rules' );

	/** Rule types of the Free edition by scope. */
	const FREE_TYPES = array(
		'products'   => array( 'percentage', 'quantity_tier', 'fixed', 'fixed_price' ),
		'categories' => array( 'percentage', 'quantity_tier', 'fixed', 'fixed_price' ),
		'cart'       => array( 'percentage', 'fixed' ),
	);

	/**
	 * Where "Upgrade to Pro" buttons lead: the "Free vs Pro" page inside the plugin, right at the plans.
	 *
	 * @param string $campaign Kept for the callers; the page is inside the plugin.
	 */
	public static function url( $campaign = 'admin' ) {
		unset( $campaign );
		return self::page_url() . '#' . self::PLANS_ANCHOR;
	}

	/**
	 * Plans on the Pro page of the CiertoSoft site (anchor #pricing).
	 *
	 * @param string $campaign Where the link was clicked.
	 */
	public static function site_pricing_url( $campaign = 'admin' ) {
		return add_query_arg( array( 'utm_source' => 'dioprix-pricing-rules', 'utm_medium' => sanitize_key( $campaign ) ), self::URL ) . '#pricing';
	}

	/**
	 * Section of the Pro page on the CiertoSoft site that describes a feature.
	 *
	 * @param string $topic    Key of FEATURE_ANCHORS.
	 * @param string $campaign Where the link was clicked.
	 */
	public static function learn_url( $topic, $campaign = 'learn-more' ) {
		$anchor = self::FEATURE_ANCHORS[ $topic ] ?? '';
		$url    = add_query_arg( array( 'utm_source' => 'dioprix-pricing-rules', 'utm_medium' => sanitize_key( $campaign ) ), self::URL );
		return '' === $anchor ? $url : $url . '#' . $anchor;
	}

	/**
	 * "Learn more" link to the site, opened in a new tab.
	 *
	 * @param string $topic Key of FEATURE_ANCHORS.
	 * @param string $class CSS classes of the link.
	 */
	public static function learn_link( $topic, $class = '' ) {
		return '<a' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' href="' . esc_url( self::learn_url( $topic, 'learn-' . $topic ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Learn more', 'dioprix-pricing-rules' ) . '</a>';
	}

	/** Site section for a locked card, by the place it is shown. */
	private static function topic_for( $campaign ) {
		$topics = array(
			'settings-gifts'        => 'offer-types',
			'settings-announcement' => 'display',
			'settings-signup'       => 'signup',
			'bonus_rules'           => 'offer-types',
			'attribute_rules'       => 'offer-types',
			'tag_bonus_rules'       => 'offer-types',
		);
		return $topics[ $campaign ] ?? '';
	}

	/**
	 * Checkout link of a plan on the CiertoSoft site.
	 *
	 * @param int    $product  Product ID of the plan.
	 * @param string $campaign Where the link was clicked.
	 */
	public static function checkout_url( $product, $campaign = 'plans' ) {
		return add_query_arg( array( 'add-to-cart' => absint( $product ), 'utm_source' => 'dioprix-pricing-rules', 'utm_medium' => sanitize_key( $campaign ) ), self::CHECKOUT_URL );
	}

	/** True when a rule can be applied by the Free edition. */
	public static function is_free_rule( $rule_id ) {
		$scope = Dioprix_Rule_Store::meta( $rule_id, 'scope', 'cart' );
		$type  = Dioprix_Rule_Store::meta( $rule_id, 'discount_type', 'percentage' );
		if ( ! isset( self::FREE_TYPES[ $scope ] ) || ! in_array( $type, self::FREE_TYPES[ $scope ], true ) ) return false;
		return ! self::has_pro_conditions( $rule_id );
	}

	/**
	 * Weekdays, time, customer groups or purchase history set in the Pro edition. Such a rule is not applied by Free:
	 * without these limits it would reach customers it was never meant for (for example a wholesale-only price).
	 */
	public static function has_pro_conditions( $rule_id ) {
		foreach ( array( 'weekdays', 'start_time', 'end_time', 'user_roles', 'customer_history' ) as $key ) {
			// Empty fields are stored as '' or as an empty array.
			$value = Dioprix_Rule_Store::meta( $rule_id, $key, '' );
			if ( is_array( $value ) ? array_filter( $value ) : '' !== trim( (string) $value ) ) return true;
		}
		// Purchase history limits (first order, returning or loyal customers).
		if ( absint( Dioprix_Rule_Store::meta( $rule_id, 'registered_within_days', 0 ) ) > 0 ) return true;
		if ( absint( Dioprix_Rule_Store::meta( $rule_id, 'min_orders', 0 ) ) > 0 || (float) Dioprix_Rule_Store::meta( $rule_id, 'min_spent', 0 ) > 0 ) return true;
		return false;
	}

	/** Admin page "Free vs Pro". */
	const PAGE_SLUG = 'dioprix-pro';

	/** The plugin glyph (two price tags) as a line icon, like the other icons of the plugin; static SVG. */
	const GLYPH = '<svg class="dioprix-glyph" viewBox="0 0 412 328" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" vector-effect="non-scaling-stroke" d="M160.25 299.92 C159.82 297.77 145.78 283.56 143.25 280.75 C138.80 275.81 134.53 270.69 130.08 265.75 C124.80 259.88 119.20 254.29 113.92 248.42 C109.89 243.94 106.11 239.23 102.08 234.75 C100.11 232.55 97.89 230.61 95.92 228.42 C94.99 227.38 94.35 226.12 93.42 225.08 C91.97 223.48 90.36 222.02 88.92 220.42 C87.94 219.33 87.23 218.01 86.25 216.92 C84.06 214.49 81.60 212.35 79.42 209.92 C76.52 206.70 74.05 202.28 72.12 198.42 C69.44 193.06 69.32 183.25 69.92 177.25 C70.14 175.04 72.09 169.97 73.12 167.92 C77.54 159.07 84.50 153.73 90.85 146.58 C93.37 143.75 95.88 140.90 98.42 138.08 C102.08 134.01 106.26 130.48 109.92 126.42 C121.97 113.02 135.14 100.73 147.12 87.25 C150.46 83.49 154.51 80.35 157.85 76.58 C162.23 71.65 166.99 67.00 171.42 62.08 C175.67 57.35 180.64 53.32 184.85 48.58 C188.57 44.40 192.51 40.41 196.25 36.25 C199.20 32.97 213.35 20.16 214.25 17.58 C213.81 15.37 210.40 12.90 208.75 11.42 C205.69 8.67 201.23 7.36 197.42 6.22 C196.34 5.89 195.18 6.19 194.08 6.08 C186.70 5.34 178.98 5.34 171.58 6.08 C170.43 6.20 169.21 5.88 168.08 6.22 C163.79 7.50 159.95 9.10 155.92 11.12 C154.91 11.62 154.16 12.51 153.25 13.15 C145.84 18.34 139.87 26.01 133.88 32.75 C130.29 36.80 126.11 40.45 122.28 44.28 C114.00 52.56 105.69 60.96 97.88 69.75 C90.79 77.73 82.25 84.43 75.15 92.42 C72.14 95.80 68.60 98.73 65.58 102.08 C62.68 105.30 59.76 108.51 56.88 111.75 C51.37 117.96 44.83 123.22 39.25 129.42 C37.59 131.26 36.08 133.24 34.42 135.08 C29.28 140.79 23.38 145.71 18.25 151.42 C17.32 152.45 16.68 153.72 15.75 154.75 C14.76 155.85 13.50 156.87 12.65 158.08 C9.39 162.75 6.85 167.98 5.22 173.42 C4.99 174.18 5.18 174.98 4.95 175.75 C4.68 176.64 4.18 177.48 4.08 178.42 C3.84 180.81 4.08 183.35 4.08 185.75 C4.08 187.61 3.90 189.57 4.08 191.42 C4.18 192.40 4.67 193.32 4.95 194.25 C5.15 194.91 4.99 195.60 5.18 196.25 C5.79 198.26 6.34 200.53 7.28 202.42 C10.24 208.33 14.01 213.02 18.42 217.92 C19.45 219.07 20.21 220.43 21.25 221.58 C24.76 225.48 28.24 229.35 31.75 233.25 C32.48 234.06 32.86 235.11 33.58 235.92 C37.46 240.23 41.37 244.44 45.25 248.75 C46.03 249.61 46.47 250.72 47.25 251.58 C49.01 253.54 51.27 255.25 52.78 257.42 C55.04 260.64 57.96 263.17 60.58 266.08 C61.41 267.00 61.92 268.17 62.75 269.08 C67.46 274.32 72.37 279.35 77.08 284.58 C77.96 285.56 78.54 286.77 79.42 287.75 C83.72 292.53 88.12 297.14 92.42 301.92 C95.98 305.88 99.49 311.05 103.92 314.15 C108.18 317.13 112.82 319.21 117.75 320.68 C119.28 321.14 120.86 320.76 122.42 320.92 C136.65 322.34 146.23 315.45 155.42 305.25 C156.83 303.68 159.57 301.86 160.25 299.92Z M268.42 4.15 C267.55 4.32 266.76 4.70 265.92 4.95 C264.78 5.29 263.54 4.85 262.42 5.18 C257.59 6.63 252.62 8.41 248.42 11.35 C243.09 15.08 239.55 20.62 234.75 24.88 C230.84 28.36 227.25 32.36 223.75 36.25 C220.78 39.55 217.55 42.62 214.58 45.92 C210.24 50.75 205.27 54.92 200.92 59.75 C199.41 61.42 198.09 63.25 196.58 64.92 C191.19 70.91 184.98 76.08 179.58 82.08 C166.41 96.72 151.97 110.02 138.88 124.75 C136.30 127.65 133.32 130.57 130.42 133.15 C125.28 137.71 120.69 143.14 116.08 148.25 C111.45 153.40 106.20 157.95 101.58 163.08 C98.97 165.98 96.48 170.16 95.35 173.92 C95.14 174.63 95.16 175.38 94.95 176.08 C94.68 176.97 94.18 177.81 94.08 178.75 C93.34 186.18 94.32 194.52 98.68 200.75 C102.22 205.80 106.65 209.70 110.75 214.25 C111.88 215.51 112.78 216.99 113.92 218.25 C116.21 220.79 118.79 223.04 121.08 225.58 C125.32 230.29 129.34 235.21 133.58 239.92 C135.82 242.40 138.34 244.60 140.58 247.08 C141.56 248.17 142.27 249.49 143.25 250.58 C148.38 256.28 153.79 261.72 158.92 267.42 C159.85 268.45 160.49 269.72 161.42 270.75 C163.15 272.67 165.18 274.33 166.88 276.25 C170.73 280.58 174.71 284.78 178.58 289.08 C179.88 290.52 180.96 292.15 182.25 293.58 C184.75 296.37 187.58 298.80 190.08 301.58 C190.96 302.56 191.54 303.77 192.42 304.75 C194.39 306.94 196.61 308.89 198.58 311.08 C199.58 312.19 200.12 313.57 201.25 314.58 C203.32 316.45 205.96 317.92 208.25 319.52 C210.34 320.98 216.58 323.67 219.08 323.92 C220.15 324.02 221.18 323.87 222.25 324.08 C223.78 324.39 225.50 325.07 227.08 324.92 C229.39 324.69 231.60 324.15 233.92 323.92 C234.89 323.82 235.67 323.29 236.58 323.02 C242.68 321.19 248.01 317.85 252.75 313.58 C259.74 307.30 266.12 300.22 272.75 293.58 C278.85 287.48 285.40 281.69 291.12 275.25 C299.56 265.75 309.67 257.75 318.12 248.25 C320.21 245.90 322.76 243.94 324.85 241.58 C328.15 237.88 331.88 234.15 335.58 230.85 C338.99 227.82 341.84 224.15 345.25 221.12 C349.70 217.16 354.16 212.70 358.12 208.25 C362.18 203.68 367.05 199.82 371.12 195.25 C382.17 182.82 398.05 171.91 405.55 156.92 C406.55 154.93 407.15 152.69 407.78 150.58 C408.07 149.61 407.89 148.57 408.18 147.58 C408.44 146.74 408.83 145.98 408.92 145.08 C409.49 139.33 408.92 133.21 408.92 127.42 C408.92 114.81 408.92 102.19 408.92 89.58 C408.92 76.03 408.92 62.47 408.92 48.92 C408.92 42.86 409.51 35.86 408.92 29.92 C408.82 28.98 408.32 28.14 408.05 27.25 C407.84 26.54 408.03 25.79 407.82 25.08 C407.15 22.87 405.91 20.81 404.88 18.75 C401.38 11.75 393.43 7.37 386.25 5.22 C385.38 4.95 384.47 5.17 383.58 5.08 C382.37 4.96 381.31 4.21 380.08 4.08 C377.69 3.84 375.15 4.08 372.75 4.08 C367.47 4.08 362.19 4.08 356.92 4.08 C337.19 4.08 317.47 4.08 297.75 4.08 C290.86 4.08 283.97 4.08 277.08 4.08 C274.34 4.08 271.10 3.61 268.42 4.15Z M261.08 218.20A26.48 26.48 0 1 0 314.03 218.20A26.48 26.48 0 1 0 261.08 218.20Z M183.56 137.77A26.39 26.39 0 1 0 236.35 137.77A26.39 26.39 0 1 0 183.56 137.77Z M295.08 110.35 C296.60 110.00 298.10 110.42 299.58 110.72 C308.24 112.45 314.02 122.14 309.88 130.42 C308.11 133.97 304.85 136.52 302.25 139.42 C301.37 140.40 300.80 141.60 299.92 142.58 C298.68 143.96 297.32 145.21 296.08 146.58 C292.90 150.12 290.09 154.05 286.92 157.58 C273.97 171.97 261.52 186.71 248.58 201.08 C247.80 201.95 247.36 203.06 246.58 203.92 C239.01 212.33 231.81 221.01 224.25 229.42 C223.47 230.28 223.03 231.39 222.25 232.25 C220.65 234.03 218.85 235.64 217.25 237.42 C215.35 239.53 213.99 242.17 211.58 243.85 C205.68 247.98 198.36 246.91 192.75 242.98 C191.68 242.23 191.21 241.12 190.48 240.08 C187.56 235.90 186.98 230.70 189.28 226.08 C191.18 222.30 194.44 219.20 197.25 216.08 C198.23 214.99 198.93 213.67 199.92 212.58 C201.20 211.15 202.63 209.85 203.92 208.42 C206.91 205.09 209.59 201.24 212.58 197.92 C216.25 193.85 219.92 189.82 223.58 185.75 C224.46 184.77 225.04 183.56 225.92 182.58 C227.57 180.74 229.42 179.09 231.08 177.25 C231.86 176.39 232.31 175.28 233.08 174.42 C235.19 172.07 237.15 169.58 239.25 167.25 C250.06 155.24 260.60 142.94 271.42 130.92 C272.40 129.83 273.10 128.51 274.08 127.42 C278.34 122.69 282.36 117.67 287.08 113.42 C289.25 111.47 292.38 110.98 295.08 110.35Z M325.17 63.42A25.67 25.67 0 1 0 376.50 63.42A25.67 25.67 0 1 0 325.17 63.42Z"/></svg>';

	/** Lock icon (static SVG). */
	const LOCK_ICON = '<svg class="dioprix-lock" viewBox="0 0 16 16" width="10" height="10" aria-hidden="true" focusable="false"><path d="M4.5 7V5a3.5 3.5 0 0 1 7 0v2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><rect x="2.5" y="7" width="11" height="8" rx="1.6" fill="currentColor"/></svg>';

	/** The page about the Pro edition inside the plugin. */
	public static function page_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
	}

	/** Small "Pro" label with a lock. */
	public static function badge() {
		return '<span class="dioprix-pro-badge">' . self::LOCK_ICON . esc_html__( 'Pro', 'dioprix-pricing-rules' ) . '</span>';
	}

	/** Link to the Pro edition, styled as a button. */
	public static function button( $campaign = 'admin', $label = '' ) {
		// The store already owns Pro: no invitation to buy it.
		if ( Dioprix_Extensions::pro_active() ) return '';
		$label = '' === $label ? __( 'Upgrade to Pro', 'dioprix-pricing-rules' ) : $label;
		return '<a class="button dioprix-pro-button" href="' . esc_url( self::url( $campaign ) ) . '">' . esc_html( $label ) . '</a>';
	}

	/**
	 * A locked card: title, one line of text, the "Pro" label and a link.
	 *
	 * @param string $title Title.
	 * @param string $text  Description.
	 * @param string $icon  Dashicons class.
	 */
	public static function card( $title, $text, $icon = 'dashicons-lock', $campaign = 'admin' ) {
		return '<section class="dioprix-editor-card dioprix-pro-card"><span class="dioprix-pro-card__icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span><div class="dioprix-pro-card__body"><h2>' . esc_html( $title ) . ' ' . self::badge() . '</h2><p>' . esc_html( $text ) . '</p></div><div class="dioprix-pro-card__actions">' . ( '' !== self::topic_for( $campaign ) ? self::learn_link( self::topic_for( $campaign ), 'button dioprix-pro-card__learn' ) : '' ) . self::button( $campaign ) . '</div></section>';
	}

	/**
	 * A greyed-out row of the rule form.
	 *
	 * @param string $label Field label.
	 * @param string $text  What the field does in Pro.
	 */
	public static function row( $label, $text, $topic = 'targeting' ) {
		return '<tr class="dioprix-pro-row"><th>' . esc_html( $label ) . ' ' . self::badge() . '</th><td><span class="dioprix-pro-row__text">' . esc_html( $text ) . '</span> ' . self::learn_link( $topic ) . '</td></tr>';
	}

	/** User option that remembers a closed banner. */
	const DISMISS_META = 'dlv_sdr_pro_banner_closed';

	public static function init() {
		add_action( 'admin_post_dioprix_close_pro_banner', array( __CLASS__, 'close_banner' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 90 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'menu_style' ) );
	}

	/** "Free vs Pro" page and the "Upgrade to Pro" button at the end of the plugin menu. */
	public static function register_menu() {
		if ( Dioprix_Extensions::pro_active() ) return;
		add_submenu_page( Dioprix_Admin_Shell::MENU_SLUG, __( 'Analytics', 'dioprix-pricing-rules' ), __( 'Analytics', 'dioprix-pricing-rules' ) . ' <span class="dioprix-menu-pro">' . esc_html__( 'Pro', 'dioprix-pricing-rules' ) . '</span>', 'manage_woocommerce', 'dioprix-analytics', array( __CLASS__, 'render_analytics' ) );
		// One menu item for the "Free vs Pro" page: the "Upgrade to Pro" button at the end of the menu.
		add_submenu_page( Dioprix_Admin_Shell::MENU_SLUG, __( 'Upgrade to Pro', 'dioprix-pricing-rules' ), '<span class="dioprix-menu-unlock">' . self::LOCK_ICON . esc_html__( 'Upgrade to Pro', 'dioprix-pricing-rules' ) . '</span>', 'manage_woocommerce', self::PAGE_SLUG, array( __CLASS__, 'render_page' ) );
	}

	/** Look of the "Upgrade to Pro" menu button on every admin screen (only this menu item). */
	public static function menu_style() {
		if ( Dioprix_Extensions::pro_active() ) return;
		wp_register_style( 'dioprix-menu-unlock', false, array(), DIOPRIX_VERSION );
		wp_enqueue_style( 'dioprix-menu-unlock' );
		wp_add_inline_style( 'dioprix-menu-unlock', '#adminmenu .dioprix-menu-pro{display:inline-block;margin-left:4px;padding:0 5px;border-radius:3px;background:rgba(255,255,255,.16);font-size:10px;font-weight:600;line-height:16px;vertical-align:1px}#adminmenu .dioprix-menu-unlock{display:inline-flex;align-items:center;gap:5px;margin:4px 0;padding:5px 10px;white-space:nowrap;border-radius:4px;background:#764992;color:#fff;font-weight:600}#adminmenu .dioprix-menu-unlock .dioprix-lock{width:11px;height:11px}#adminmenu a:hover .dioprix-menu-unlock,#adminmenu a:focus .dioprix-menu-unlock{background:#5b3870;color:#fff}' );
	}

	/** Price in euros without decimals for whole amounts. */
	private static function euro( $amount ) {
		return '€' . number_format_i18n( $amount, floor( $amount ) == $amount ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Float compared with its whole part.
	}

	/**
	 * Plans on the "Free vs Pro" page: yearly or lifetime, chosen with a switch (radio buttons, no script).
	 * The buttons open the checkout on the CiertoSoft site in a new tab.
	 */
	private static function render_plans() {
		$check = '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$modes = array(
			'year' => array( 'per' => __( 'per year', 'dioprix-pricing-rules' ), 'updates' => __( '1 year of updates and support', 'dioprix-pricing-rules' ), 'button' => __( 'Choose yearly', 'dioprix-pricing-rules' ) ),
			'life' => array( 'per' => __( 'one-time payment', 'dioprix-pricing-rules' ), 'updates' => __( 'Lifetime updates', 'dioprix-pricing-rules' ), 'button' => __( 'Get lifetime', 'dioprix-pricing-rules' ) ),
		);
		?>
		<section id="<?php echo esc_attr( self::PLANS_ANCHOR ); ?>" class="dioprix-editor-card dioprix-plans">
			<div class="dioprix-plans__head">
				<span class="dioprix-eyebrow"><?php esc_html_e( 'Pricing', 'dioprix-pricing-rules' ); ?></span>
				<h2><?php esc_html_e( 'Choose your license', 'dioprix-pricing-rules' ); ?></h2>
				<p><?php esc_html_e( 'Every paid plan includes all Pro features. Only the number of sites differs.', 'dioprix-pricing-rules' ); ?></p>
			</div>
			<input class="dioprix-plans__mode" type="radio" name="dlv_sdr_plan_mode" id="dioprix-plan-year" value="year" checked>
			<input class="dioprix-plans__mode" type="radio" name="dlv_sdr_plan_mode" id="dioprix-plan-life" value="life">
			<div class="dioprix-plans__switch" role="group" aria-label="<?php echo esc_attr__( 'Billing period', 'dioprix-pricing-rules' ); ?>">
				<label for="dioprix-plan-year"><?php esc_html_e( 'Yearly', 'dioprix-pricing-rules' ); ?></label>
				<label for="dioprix-plan-life"><?php esc_html_e( 'Lifetime', 'dioprix-pricing-rules' ); ?> <em><?php esc_html_e( 'Pay once', 'dioprix-pricing-rules' ); ?></em></label>
			</div>
			<?php foreach ( self::PLANS as $mode => $plans ) : ?>
			<div class="dioprix-plans__grid dioprix-plans__grid--<?php echo esc_attr( $mode ); ?>">
				<div class="dioprix-plan is-current">
					<h3><?php esc_html_e( 'Free', 'dioprix-pricing-rules' ); ?></h3>
					<p class="dioprix-plan__who"><?php esc_html_e( 'Your current edition', 'dioprix-pricing-rules' ); ?></p>
					<p class="dioprix-plan__price"><?php echo esc_html( self::euro( 0 ) ); ?></p>
					<p class="dioprix-plan__per"><?php esc_html_e( 'free forever', 'dioprix-pricing-rules' ); ?></p>
					<ul>
						<li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Percentage, fixed and quantity discounts', 'dioprix-pricing-rules' ); ?></li>
						<li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Product, category and cart rules', 'dioprix-pricing-rules' ); ?></li>
						<li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Promo badges and crossed-out prices', 'dioprix-pricing-rules' ); ?></li>
					</ul>
					<span class="button dioprix-plan__btn" aria-disabled="true"><?php esc_html_e( 'Installed', 'dioprix-pricing-rules' ); ?></span>
				</div>
				<?php
				foreach ( $plans as $plan ) :
					$full = (int) round( $plan['price'] * ( 1 + self::PRICE_MARKUP ) );
					$save = $full - $plan['price'];
					?>
				<div class="dioprix-plan<?php echo esc_attr( $plan['popular'] ? ' is-popular' : '' ); ?>">
					<?php if ( $plan['popular'] ) : ?><span class="dioprix-plan__badge"><?php esc_html_e( 'Most popular', 'dioprix-pricing-rules' ); ?></span><?php endif; ?>
					<h3><?php /* translators: %d: number of sites. */ echo esc_html( sprintf( _n( '%d site', '%d sites', $plan['sites'], 'dioprix-pricing-rules' ), $plan['sites'] ) ); ?></h3>
					<p class="dioprix-plan__who"><?php echo 1 === $plan['sites'] ? esc_html__( 'For a single store', 'dioprix-pricing-rules' ) : esc_html__( 'For agencies and several stores', 'dioprix-pricing-rules' ); ?></p>
					<p class="dioprix-plan__price"><?php echo esc_html( self::euro( $plan['price'] ) ); ?><?php if ( $save > 0 ) : ?> <s><?php echo esc_html( self::euro( $full ) ); ?></s><?php endif; ?></p>
					<p class="dioprix-plan__per"><?php echo esc_html( $modes[ $mode ]['per'] ); ?></p>
					<?php if ( $save > 0 ) : ?><p class="dioprix-plan__save"><?php /* translators: %s: amount saved, for example €36. */ echo esc_html( sprintf( __( 'Save %s', 'dioprix-pricing-rules' ), self::euro( $save ) ) ); ?></p><?php endif; ?>
					<ul>
						<li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php /* translators: %d: number of sites. */ echo esc_html( sprintf( _n( '%d site license', '%d site licenses', $plan['sites'], 'dioprix-pricing-rules' ), $plan['sites'] ) ); ?></li>
						<li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php esc_html_e( 'All Pro features', 'dioprix-pricing-rules' ); ?></li>
						<li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Sign-up popup, analytics and gifts', 'dioprix-pricing-rules' ); ?></li>
						<li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php echo esc_html( $modes[ $mode ]['updates'] ); ?></li>
					</ul>
					<a class="button<?php echo esc_attr( $plan['popular'] ? ' button-primary' : '' ); ?> dioprix-plan__btn" href="<?php echo esc_url( self::checkout_url( $plan['product'], 'plans-' . $mode ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $modes[ $mode ]['button'] ); ?></a>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endforeach; ?>
			<p class="dioprix-plans__note"><?php esc_html_e( 'Your rules and settings stay when you upgrade. Payment and the license key are on ciertosoft.com.', 'dioprix-pricing-rules' ); ?></p>
		</section>
		<?php
	}

	/** Analytics is part of Pro: the page explains what it shows. */
	public static function render_analytics() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$check = '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$items = array(
			__( 'Revenue with discounts, discounts given and orders for any period', 'dioprix-pricing-rules' ),
			__( 'Average order with and without a discount, compared with the previous period', 'dioprix-pricing-rules' ),
			__( 'Daily, weekly or monthly revenue chart', 'dioprix-pricing-rules' ),
			__( 'Every rule with its orders, discount and return per 1 of discount', 'dioprix-pricing-rules' ),
			__( 'Top discounted products', 'dioprix-pricing-rules' ),
			__( 'A dashboard widget with the last 30 days', 'dioprix-pricing-rules' ),
		);
		?>
		<div class="wrap dioprix-admin--modern dioprix-pro-page">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Analytics', 'dioprix-pricing-rules' ); ?></h1>
			<section class="dioprix-pro-hero">
				<span class="dioprix-pro-hero__pill"><?php echo wp_kses( self::LOCK_ICON, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Available in Pro', 'dioprix-pricing-rules' ); ?></span>
				<h2><?php esc_html_e( 'See what your discounts', 'dioprix-pricing-rules' ); ?> <span><?php esc_html_e( 'really earn', 'dioprix-pricing-rules' ); ?></span></h2>
				<p><?php esc_html_e( 'Analytics in Dioprix Pro shows how much revenue your discount rules bring and which of them pay off.', 'dioprix-pricing-rules' ); ?></p>
				<ul class="dioprix-pro-hero__list"><?php foreach ( $items as $item ) : ?><li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php echo esc_html( $item ); ?></li><?php endforeach; ?></ul>
				<a class="button button-primary dioprix-pro-hero__cta" href="<?php echo esc_url( self::url( 'analytics' ) ); ?>"><?php echo wp_kses( self::LOCK_ICON, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Upgrade to Pro', 'dioprix-pricing-rules' ); ?></a>
				<?php echo wp_kses( self::learn_link( 'analytics', 'button dioprix-pro-hero__learn' ), Dioprix_Kses::allowed() );?>
			</section>
		</div>
		<?php
	}

	/** Free vs Pro comparison: section => rows of [feature, in Free]. */
	private static function comparison() {
		return array(
			__( 'Discount types', 'dioprix-pricing-rules' ) => array(
				array( __( 'Percentage discount', 'dioprix-pricing-rules' ), true ),
				array( __( 'Fixed amount', 'dioprix-pricing-rules' ), true ),
				array( __( 'Fixed item price', 'dioprix-pricing-rules' ), true ),
				array( __( 'Quantity discount', 'dioprix-pricing-rules' ), true ),
				array( __( 'Discount on the whole cart', 'dioprix-pricing-rules' ), true ),
				array( __( 'Buy X, get Y: free or at a discount', 'dioprix-pricing-rules' ), false ),
				array( __( 'Every N-th item with discount', 'dioprix-pricing-rules' ), false ),
				array( __( 'Bonus products, gift to choose', 'dioprix-pricing-rules' ), false ),
				array( __( 'Cart amount tiers', 'dioprix-pricing-rules' ), false ),
				array( __( 'Minimum order amount', 'dioprix-pricing-rules' ), false ),
			),
			__( 'Where and when a rule applies', 'dioprix-pricing-rules' ) => array(
				array( __( 'Products and variations', 'dioprix-pricing-rules' ), true ),
				array( __( 'Categories', 'dioprix-pricing-rules' ), true ),
				array( __( 'Excluded products and categories', 'dioprix-pricing-rules' ), true ),
				array( __( 'Quantity and subtotal ranges', 'dioprix-pricing-rules' ), true ),
				array( __( 'Start and end dates', 'dioprix-pricing-rules' ), true ),
				array( __( 'Product tags', 'dioprix-pricing-rules' ), false ),
				array( __( 'Product attributes', 'dioprix-pricing-rules' ), false ),
				array( __( 'Weekdays and time of day', 'dioprix-pricing-rules' ), false ),
				array( __( 'Customer groups and user roles', 'dioprix-pricing-rules' ), false ),
				array( __( 'Purchase history: new, returning and loyal customers', 'dioprix-pricing-rules' ), false ),
				array( __( 'Sign-up discount with a sign-up popup for guests', 'dioprix-pricing-rules' ), false ),
			),
			__( 'Storefront', 'dioprix-pricing-rules' ) => array(
				array( __( 'Crossed-out prices in the catalog, on the product page and in the cart', 'dioprix-pricing-rules' ), true ),
				array( __( 'Standard promo badge', 'dioprix-pricing-rules' ), true ),
				array( __( 'Offer card on the product page', 'dioprix-pricing-rules' ), true ),
				array( __( 'Badge shapes and colors', 'dioprix-pricing-rules' ), false ),
				array( __( 'Coupon and discount-step blocks', 'dioprix-pricing-rules' ), false ),
				array( __( 'Countdown timer', 'dioprix-pricing-rules' ), false ),
				array( __( 'Progress to the gift in the cart', 'dioprix-pricing-rules' ), false ),
				array( __( 'Announcement bar', 'dioprix-pricing-rules' ), false ),
			),
			__( 'Management', 'dioprix-pricing-rules' ) => array(
				array( __( 'Rule order and stacking mode', 'dioprix-pricing-rules' ), true ),
				array( __( 'WooCommerce coupon compatibility', 'dioprix-pricing-rules' ), true ),
				array( __( 'Export and import', 'dioprix-pricing-rules' ), true ),
				array( __( 'Analytics: revenue, discounts, orders and top products', 'dioprix-pricing-rules' ), false ),
			),
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$check = '<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$reasons = array(
			array( 'dashicons-awards', __( 'Gifts that raise the order value', 'dioprix-pricing-rules' ), __( 'A free product from a cart amount, with a progress bar that shows customers how much is left.', 'dioprix-pricing-rules' ) ),
			array( 'dashicons-cart', __( '"Buy 2, get 1 free" in two clicks', 'dioprix-pricing-rules' ), __( 'Quantity offers and a discount on every second item, with clear coupon blocks on the product page.', 'dioprix-pricing-rules' ) ),
			array( 'dashicons-groups', __( 'Prices for wholesale and VIP customers', 'dioprix-pricing-rules' ), __( 'Limit any rule to user roles, to new customers or to customers who already bought from you.', 'dioprix-pricing-rules' ) ),
			array( 'dashicons-clock', __( 'Happy hours and weekend sales', 'dioprix-pricing-rules' ), __( 'Run rules on selected weekdays and hours, with a countdown on the product page.', 'dioprix-pricing-rules' ) ),
			array( 'dashicons-megaphone', __( 'Promotions everyone notices', 'dioprix-pricing-rules' ), __( 'An announcement bar built from active rules, more badge shapes and colors.', 'dioprix-pricing-rules' ) ),
			array( 'dashicons-chart-bar', __( 'Know which discounts work', 'dioprix-pricing-rules' ), __( 'Revenue with discounts, orders and the return on every rule, with a chart and top products.', 'dioprix-pricing-rules' ) ),
		);
		?>
		<div class="wrap dioprix-admin--modern dioprix-pro-page">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Free vs Pro', 'dioprix-pricing-rules' ); ?></h1>
			<section class="dioprix-pro-hero">
				<span class="dioprix-pro-hero__pill"><?php echo wp_kses( self::LOCK_ICON, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Dioprix Pro', 'dioprix-pricing-rules' ); ?></span>
				<h2><?php esc_html_e( 'More offers.', 'dioprix-pricing-rules' ); ?> <span><?php esc_html_e( 'More sales.', 'dioprix-pricing-rules' ); ?></span></h2>
				<p><?php esc_html_e( 'Everything you set up in the Free edition keeps working. Pro adds gifts, "Buy N, get M free", schedules, customer groups and more ways to show your offers.', 'dioprix-pricing-rules' ); ?></p>
			</section>

			<?php self::render_plans(); ?>

			<section class="dioprix-editor-card dioprix-compare">
				<div class="dioprix-compare__head"><h2><?php esc_html_e( 'Free vs Pro — full comparison', 'dioprix-pricing-rules' ); ?></h2><p><?php esc_html_e( 'See exactly what you unlock with Pro.', 'dioprix-pricing-rules' ); ?></p></div>
				<table class="dioprix-compare__table">
					<thead><tr><th><?php esc_html_e( 'Feature', 'dioprix-pricing-rules' ); ?></th><th><?php esc_html_e( 'Free', 'dioprix-pricing-rules' ); ?></th><th><?php esc_html_e( 'Pro', 'dioprix-pricing-rules' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( self::comparison() as $section => $rows ) : ?>
						<tr class="dioprix-compare__section"><th colspan="3"><?php echo esc_html( $section ); ?></th></tr>
						<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row[0] ); ?></td>
							<td><?php echo wp_kses( $row[1] ? '<span class="dioprix-compare__yes">' . $check . '</span>' : self::badge(), Dioprix_Kses::allowed() );?></td>
							<td><span class="dioprix-compare__yes"><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?></span></td>
						</tr>
						<?php endforeach; ?>
					<?php endforeach; ?>
					</tbody>
				</table>
			</section>

			<section class="dioprix-reasons">
				<h2><?php esc_html_e( 'Why store owners upgrade', 'dioprix-pricing-rules' ); ?></h2>
				<div class="dioprix-reasons__grid">
				<?php foreach ( $reasons as $reason ) : ?>
					<div class="dioprix-editor-card dioprix-reason"><span class="dashicons <?php echo esc_attr( $reason[0] ); ?>" aria-hidden="true"></span><h3><?php echo esc_html( $reason[1] ); ?></h3><p><?php echo esc_html( $reason[2] ); ?></p></div>
				<?php endforeach; ?>
				</div>
			</section>

			<section class="dioprix-pro-final">
				<div><span class="dioprix-pro-banner__eyebrow"><?php esc_html_e( 'Ready for more?', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Start selling more with Dioprix Pro', 'dioprix-pricing-rules' ); ?></h2><p><?php esc_html_e( 'Your rules and settings stay when you upgrade.', 'dioprix-pricing-rules' ); ?></p></div>
				<a class="button button-primary dioprix-pro-hero__cta" href="<?php echo esc_url( self::site_pricing_url( 'pro-page-bottom' ) ); ?>" target="_blank" rel="noopener"><?php echo wp_kses( self::LOCK_ICON, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Upgrade to Pro', 'dioprix-pricing-rules' ); ?></a>
			</section>
		</div>
		<?php
	}

	/** Features listed in the banner. */
	private static function banner_features() {
		return array(
			__( '"Buy N, get M" and every N-th item at a discount', 'dioprix-pricing-rules' ),
			__( 'Bonus products and gifts to choose, with a progress bar', 'dioprix-pricing-rules' ),
			__( 'Cart amount tiers and a minimum order amount', 'dioprix-pricing-rules' ),
			__( 'Discounts by tags, attributes, weekdays, time and customer groups', 'dioprix-pricing-rules' ),
			__( 'Announcement bar, countdown and more badge styles', 'dioprix-pricing-rules' ),
			__( 'Analytics: revenue, discounts, orders and top products', 'dioprix-pricing-rules' ),
		);
	}

	/**
	 * Banner about the Pro edition, shown on the plugin's own pages only.
	 *
	 * @param string $place    Where it is shown (used for the link and for closing): home, rules.
	 * @param bool   $closable A compact banner the user can close; the full one on Home stays.
	 */
	public static function banner( $place = 'home', $closable = false ) {
		if ( Dioprix_Extensions::pro_active() || ( $closable && get_user_option( self::DISMISS_META . '_' . $place ) ) ) return '';
		$features = self::banner_features();
		if ( $closable ) $features = array_slice( $features, 0, 3 );
		$html = '<section class="dioprix-pro-banner' . ( $closable ? ' dioprix-pro-banner--compact' : '' ) . '" aria-label="' . esc_attr__( 'Dioprix Pro', 'dioprix-pricing-rules' ) . '">';
		$html .= '<div class="dioprix-pro-banner__art" aria-hidden="true">' . self::GLYPH . '</div>';
		$html .= '<div class="dioprix-pro-banner__body"><span class="dioprix-pro-banner__eyebrow">' . esc_html__( 'Dioprix Pro', 'dioprix-pricing-rules' ) . '</span>';
		$html .= '<h2>' . esc_html__( 'More ways to sell with discounts', 'dioprix-pricing-rules' ) . '</h2>';
		$html .= '<ul>';
		foreach ( $features as $feature ) $html .= '<li>' . esc_html( $feature ) . '</li>';
		$html .= '</ul></div>';
		$html .= '<div class="dioprix-pro-banner__actions"><a class="button button-primary dioprix-pro-banner__cta" href="' . esc_url( self::url( 'banner-' . $place ) ) . '">' . esc_html__( 'Upgrade to Pro', 'dioprix-pricing-rules' ) . '</a>';
		$html .= '<small>' . esc_html__( 'Your rules and settings stay when you upgrade.', 'dioprix-pricing-rules' ) . '</small></div>';
		if ( $closable ) {
			$close_url = wp_nonce_url( admin_url( 'admin-post.php?action=dioprix_close_pro_banner&place=' . rawurlencode( $place ) ), 'dioprix_close_pro_banner' );
			$html .= '<a class="dioprix-pro-banner__close" href="' . esc_url( $close_url ) . '" aria-label="' . esc_attr__( 'Close', 'dioprix-pricing-rules' ) . '" title="' . esc_attr__( 'Close', 'dioprix-pricing-rules' ) . '">&times;</a>';
		}
		return $html . '</section>';
	}

	/** Closes the compact banner for the current user. */
	public static function close_banner() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		check_admin_referer( 'dioprix_close_pro_banner' );
		$place = isset( $_GET['place'] ) ? sanitize_key( wp_unslash( $_GET['place'] ) ) : 'rules';
		update_user_option( get_current_user_id(), self::DISMISS_META . '_' . $place, time() );
		if ( isset( $_GET['ajax'] ) ) wp_send_json_success();
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . Dioprix_Rules_Page::PAGE_SLUG ) );
		exit;
	}

	/** Other CiertoSoft plugins shown on Home and in Help. */
	private static function other_plugin_list() {
		return array(
			array( 'portuno', 'Portuno Shipping Rates', __( 'Shipping rates by zone and weight, with a free-shipping threshold.', 'dioprix-pricing-rules' ), 'https://ciertosoft.com/portuno-shipping-rates-woocommerce/' ),
			array( 'waldy-multisite-converter', 'Waldy Multisite Converter', __( 'A separate site for every language of your shop.', 'dioprix-pricing-rules' ), 'https://ciertosoft.com/waldy-multisite-converter-woocommerce/' ),
		);
	}

	private static function promo_image( $name ) {
		return DIOPRIX_URL . 'assets/admin/promo/' . $name . '.jpg?v=' . rawurlencode( DIOPRIX_VERSION );
	}

	/** "More plugins by CiertoSoft": compact cards linking to the CiertoSoft site. */
	public static function other_plugins() {
		$html = '<section class="dioprix-editor-card dioprix-more-plugins"><div class="dioprix-section-heading"><div><span class="dioprix-eyebrow">CiertoSoft</span><h2>' . esc_html__( 'More plugins for your store', 'dioprix-pricing-rules' ) . '</h2></div></div><div class="dioprix-more-plugins__grid">';
		foreach ( self::other_plugin_list() as $plugin ) {
			$url = add_query_arg( array( 'utm_source' => 'dioprix-pricing-rules', 'utm_medium' => 'more-plugins' ), $plugin[3] );
			$html .= '<a class="dioprix-more-plugin" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><img src="' . esc_url( self::promo_image( $plugin[0] ) ) . '" width="144" height="81" loading="lazy" alt=""><span class="dioprix-more-plugin__body"><strong>' . esc_html( $plugin[1] ) . '</strong><small>' . esc_html( $plugin[2] ) . '</small><em>' . esc_html__( 'Learn more', 'dioprix-pricing-rules' ) . ' →</em></span></a>';
		}
		return $html . '</div></section>';
	}
}
