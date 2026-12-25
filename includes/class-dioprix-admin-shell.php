<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Admin_Shell {
	const MENU_SLUG = 'dioprix-pricing-rules';

	/** Outline icons of the Home counters, in the same style as the rule icons. */
	const KPI_ICONS = array(
		'rules'    => '<path d="M9.5 6.5h10.5M9.5 12h10.5M9.5 17.5h10.5"/><circle cx="5" cy="6.5" r="1.2"/><circle cx="5" cy="12" r="1.2"/><circle cx="5" cy="17.5" r="1.2"/>',
		'active'   => '<circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.8 2.8 5.3-5.6"/>',
		'announce' => '<path d="M3.5 10v4a1 1 0 0 0 1 1h2.5l6.5 4.5v-15L7 9H4.5a1 1 0 0 0-1 1Z"/><path d="M16.8 9.2a4 4 0 0 1 0 5.6M19.3 6.8a7.3 7.3 0 0 1 0 10.4M7.5 15.2 9 20"/>',
		'saved'    => '<path d="M3.5 20.5h17"/><rect x="5" y="12.5" width="3.4" height="5.5" rx=".6"/><rect x="10.3" y="8.5" width="3.4" height="9.5" rx=".6"/><rect x="15.6" y="4.5" width="3.4" height="13.5" rx=".6"/>',
	);

	private static function svg( $inner ) {
		return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
	}

	/** Outline replacements for the WordPress dashicons used on the plugin screens. */
	const ICONS = array(
		'admin-generic' => '<circle cx="12" cy="12" r="3"/><path d="M12 2.8v2.4M12 18.8v2.4M2.8 12h2.4M18.8 12h2.4M5.5 5.5l1.7 1.7M16.8 16.8l1.7 1.7M5.5 18.5l1.7-1.7M16.8 7.2l1.7-1.7"/><circle cx="12" cy="12" r="6.6"/>',
		'admin-settings' => '<path d="M3.5 6h10M18 6h2.5M3.5 12h4M12 12h8.5M3.5 18h12M20 18h.5"/><circle cx="15.8" cy="6" r="2"/><circle cx="9.8" cy="12" r="2"/><circle cx="17.8" cy="18" r="2"/>',
		'sort' => '<path d="M7.5 4v16M4 16.5 7.5 20l3.5-3.5M16.5 20V4M13 7.5 16.5 4 20 7.5"/>',
		'tag' => '<path d="M3.5 12.3 11.7 4.1a2 2 0 0 1 1.4-.6H19a1.5 1.5 0 0 1 1.5 1.5v5.9a2 2 0 0 1-.6 1.4l-8.2 8.2a1.8 1.8 0 0 1-2.5 0l-5.7-5.7a1.8 1.8 0 0 1 0-2.5Z"/><circle cx="16.3" cy="7.7" r="1.3"/>',
		'tickets-alt' => '<path d="M3 9.5V7.8A1.8 1.8 0 0 1 4.8 6h14.4A1.8 1.8 0 0 1 21 7.8v1.7a2.5 2.5 0 0 0 0 5v1.7a1.8 1.8 0 0 1-1.8 1.8H4.8A1.8 1.8 0 0 1 3 16.2v-1.7a2.5 2.5 0 0 0 0-5Z"/><path d="M15 6.5v1.6M15 10.9v2.2M15 15.9v1.6"/>',
		'awards' => '<rect x="3.5" y="8.5" width="17" height="4" rx="0.45"/><path d="M5 12.5v7.4a.6.6 0 0 0 .6.6h12.8a.6.6 0 0 0 .6-.6v-7.4M12 8.5v12"/><path d="M12 8.5C11 6 9.3 4.8 7.8 5.4c-1.2.5-1.1 2.4.4 2.8.8.3 2.3.3 3.8.3Zm0 0c1-2.5 2.7-3.7 4.2-3.1 1.2.5 1.1 2.4-.4 2.8-.8.3-2.3.3-3.8.3Z"/>',
		'megaphone' => '<path d="M3.5 10v4a1 1 0 0 0 1 1h2.5l6.5 4.5v-15L7 9H4.5a1 1 0 0 0-1 1Z"/><path d="M16.8 9.2a4 4 0 0 1 0 5.6M19.3 6.8a7.3 7.3 0 0 1 0 10.4M7.5 15.2 9 20"/>',
		'store' => '<path d="M4.5 10.5V19a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1v-8.5"/><path d="M3 9.2 4.6 4h14.8L21 9.2a2.3 2.3 0 0 1-4.5.8 2.3 2.3 0 0 1-4.5 0 2.3 2.3 0 0 1-4.5 0A2.3 2.3 0 0 1 3 9.2Z"/><path d="M9.8 20v-5h4.4v5"/>',
		'calendar-alt' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M8 3v4M16 3v4M8 13h.01M12 13h.01M16 13h.01M8 16.5h.01M12 16.5h.01"/>',
		'visibility' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
		'edit' => '<path d="M4 20h4L19 9a2.1 2.1 0 0 0-3-3L5 17v3Z"/><path d="m14.5 7.5 3 3"/>',
		'admin-page' => '<rect x="8" y="8" width="12" height="12" rx="1.5"/><path d="M16 8V5.5A1.5 1.5 0 0 0 14.5 4h-9A1.5 1.5 0 0 0 4 5.5v9A1.5 1.5 0 0 0 5.5 16H8"/>',
		'controls-pause' => '<path d="M9 6v12M15 6v12"/>',
		'controls-play' => '<path d="M8 5.5v13l10.5-6.5Z"/>',
		'trash' => '<path d="M4.5 7h15M10 11v6M14 11v6M6 7l1 12a1.5 1.5 0 0 0 1.5 1.4h7A1.5 1.5 0 0 0 17 19l1-12M9.5 7V4.5h5V7"/>',
		'warning' => '<path d="M12 3.5 2.8 19.5h18.4L12 3.5Z"/><path d="M12 10v4.5M12 17.4v.1"/>',
		'edit-page' => '<path d="M13.5 4H6.5A1.5 1.5 0 0 0 5 5.5v13A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V11"/><path d="M10 14h3l7.5-7.5a2.1 2.1 0 0 0-3-3L10 11v3Z"/>',
		'chart-area' => '<path d="M3.5 20.5h17"/><path d="M4.5 16.5 9 11l4 3 6.5-8"/><circle cx="19.5" cy="6" r="1.3"/>',
		'admin-tools' => '<rect x="3" y="8" width="18" height="11.5" rx="1.5"/><path d="M9 8V6a1.5 1.5 0 0 1 1.5-1.5h3A1.5 1.5 0 0 1 15 6v2M3 13.2h18M10.5 12v2.4M13.5 12v2.4"/>',
		'download' => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4.5 15.5v3a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-3"/>',
		'upload' => '<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4.5 15.5v3a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-3"/>',
		'chart-bar' => '<path d="M3.5 20.5h17"/><rect x="5" y="12.5" width="3.4" height="5.5" rx=".6"/><rect x="10.3" y="8.5" width="3.4" height="9.5" rx=".6"/><rect x="15.6" y="4.5" width="3.4" height="13.5" rx=".6"/>',
		'plus-alt2' => '<path d="M12 5v14M5 12h14"/>',
		'arrow-down-alt2' => '<path d="m6 9 6 6 6-6"/>',
		'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v4.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6H10"/>',
		'products' => '<path d="M20.5 7.8 12 3.2 3.5 7.8v8.4l8.5 4.6 8.5-4.6V7.8Z"/><path d="m3.5 7.8 8.5 4.6 8.5-4.6M12 12.4v8.4"/>',
		'cart' => '<path d="M3 4h2.2l2.2 10.6a.8.8 0 0 0 .8.7h9a.8.8 0 0 0 .8-.6L20.6 8H5.9"/><circle cx="9.5" cy="19.6" r="1.4"/><circle cx="16.8" cy="19.6" r="1.4"/>',
		'category' => '<rect x="3" y="3" width="8" height="8" rx="0.6"/><rect x="13" y="3" width="8" height="8" rx="0.6"/><rect x="3" y="13" width="8" height="8" rx="0.6"/><circle cx="17" cy="17" r="4"/>',
		'list-view' => '<path d="M9.5 6.5h10.5M9.5 12h10.5M9.5 17.5h10.5"/><circle cx="5" cy="6.5" r="1.2"/><circle cx="5" cy="12" r="1.2"/><circle cx="5" cy="17.5" r="1.2"/>',
		'yes-alt' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.8 2.8 5.3-5.6"/>',
		'admin-users' => '<circle cx="9.5" cy="8" r="3.5"/><path d="M3 20c.6-3.5 3.2-5.5 6.5-5.5 1.6 0 3 .4 4.1 1.2M18 13v6M15 16h6"/>',
		'filter' => '<path d="M4 5h16l-6.2 7.5V19l-3.6-1.8v-4.7L4 5Z"/>',
	);

	/**
	 * CSS that draws the outline icons in place of the WordPress dashicons on the plugin screens. Each icon is an SVG
	 * mask painted in the current text color, so the markup stays as it is (no output buffering).
	 */
	private static function icon_css() {
		$css = '';
		$names = array();
		foreach ( self::ICONS as $name => $inner ) {
			$fill  = 'controls-play' === $name ? 'black' : 'none';
			$svg   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="' . $fill . '" stroke="black" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
			$css  .= '#wpbody-content .dashicons.dashicons-' . $name . '{--dioprix-ico:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}';
			$names[] = '#wpbody-content .dashicons.dashicons-' . $name;
		}
		// Same box as the dashicon it replaces.
		$css .= implode( ',', $names ) . '{display:inline-flex;align-items:center;justify-content:center}';
		$css .= implode( ',', array_map( static function ( $sel ) { return $sel . '::before'; }, $names ) ) . '{content:""!important;flex:none;width:1em;height:1em;background-color:currentColor;-webkit-mask:var(--dioprix-ico) center/contain no-repeat;mask:var(--dioprix-ico) center/contain no-repeat}';
		return $css;
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 80 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'woocommerce_notice' ) );
	}

	public static function register_menu() {
		add_menu_page(
			__( 'Dioprix', 'dioprix-pricing-rules' ),
			__( 'Dioprix', 'dioprix-pricing-rules' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'none',
			56
		);
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Home', 'dioprix-pricing-rules' ),
			__( 'Home', 'dioprix-pricing-rules' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function enqueue_assets( $hook_suffix ) {
		// Colored tag icon in the left admin menu on every admin screen (WordPress would turn a menu SVG gray).
		wp_register_style( 'dioprix-menu-icon', false, array(), DIOPRIX_VERSION );
		wp_enqueue_style( 'dioprix-menu-icon' );
		wp_add_inline_style( 'dioprix-menu-icon', '#adminmenu .toplevel_page_' . self::MENU_SLUG . ' div.wp-menu-image{background:url("' . esc_url( DIOPRIX_URL . 'assets/admin/menu-icon.svg?v=' . Dioprix_Bootstrap::asset_version( 'assets/admin/menu-icon.svg' ) ) . '") center/24px 24px no-repeat}#adminmenu .toplevel_page_' . self::MENU_SLUG . ' div.wp-menu-image:before{content:none}' );
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook_suffix && 0 !== strpos( $page, 'dioprix-' ) ) {
			return;
		}
		wp_enqueue_style( 'dioprix-admin-rules', DIOPRIX_URL . 'assets/admin/rules.css', array(), Dioprix_Bootstrap::asset_version( 'assets/admin/rules.css' ) );
		wp_enqueue_script( 'dioprix-admin-ui', DIOPRIX_URL . 'assets/admin/admin-ui.js', array(), Dioprix_Bootstrap::asset_version( 'assets/admin/admin-ui.js' ), true );
		// WordPress 7.0+ cross-fades admin pages (View Transitions). On the plugin screens this produced ghost
		// images of the previous page and flickering menu items, so the effect is switched off here.
		wp_add_inline_style( 'dioprix-admin-rules', '@view-transition{navigation:none}#adminmenu>.menu-top{view-transition-name:none!important}' );
		add_action( 'admin_print_styles', array( __CLASS__, 'disable_view_transitions' ), 1 );
		wp_add_inline_style( 'dioprix-admin-rules', self::icon_css() );
	}

	public static function disable_view_transitions() {
		wp_dequeue_style( 'wp-view-transitions-admin' );
	}

	public static function woocommerce_notice() {
		if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Dioprix is installed, but WooCommerce is not active. The discount modules remain disabled.', 'dioprix-pricing-rules' ) . '</p></div>';
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'dioprix-pricing-rules' ) );
		}
		$woocommerce_active = class_exists( 'WooCommerce' );
		$engine_enabled     = 'yes' === get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' );
		$table_enabled      = 'yes' === get_option( 'dlv_sdr_table_enabled_9a7c', 'no' );
		$rules              = Dioprix_Rule_Store::all();
		$active_rules       = array_filter( $rules, function ( $rule ) { return 'publish' === $rule->post_status; } );
		$rules_url          = admin_url( 'admin.php?page=' . Dioprix_Rules_Page::PAGE_SLUG . '&tab=product_rules' );
		?>
		<div class="wrap dioprix-admin--modern dioprix-home">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Dioprix', 'dioprix-pricing-rules' ); ?></h1>
			<section class="dioprix-hero dioprix-home-hero">
				<div class="dioprix-home-hero__content"><img class="dioprix-home-hero__logo" src="<?php echo esc_url( DIOPRIX_URL . 'assets/admin/dioprix-logo.svg?v=' . Dioprix_Bootstrap::asset_version( 'assets/admin/dioprix-logo.svg' ) ); ?>" width="1632" height="804" alt="Dioprix Pricing Rules" /><div class="dioprix-home-hero__copy"><h1><?php esc_html_e( 'Discount control center', 'dioprix-pricing-rules' ); ?></h1><p><?php esc_html_e( 'Manage product offers, cart discounts and category campaigns from one place.', 'dioprix-pricing-rules' ); ?></p></div></div>
				<a class="button button-primary" href="<?php echo esc_url( $rules_url ); ?>"><?php echo wp_kses( self::svg( '<path d="M12 5v14M5 12h14"/>' ), Dioprix_Kses::allowed() );?><?php esc_html_e( 'Create rule', 'dioprix-pricing-rules' ); ?></a>
			</section>

			<?php

			$kpis = array(
				array( 'blue', 'rules', __( 'Total rules', 'dioprix-pricing-rules' ), __( 'in all rule sections', 'dioprix-pricing-rules' ), (string) count( $rules ), admin_url( 'admin.php?page=' . Dioprix_Rules_Page::PAGE_SLUG ) ),
				array( 'green', 'active', __( 'Active rules', 'dioprix-pricing-rules' ), __( 'enabled and applied in the store', 'dioprix-pricing-rules' ), (string) count( $active_rules ), admin_url( 'admin.php?page=' . Dioprix_Rules_Page::PAGE_SLUG ) ),
			);
			?>
			<div class="dioprix-kpis">
				<?php foreach ( $kpis as $kpi ) : ?>
				<a class="dioprix-kpi dioprix-kpi--<?php echo esc_attr( $kpi[0] ); ?>" href="<?php echo esc_url( $kpi[5] ); ?>">
					<span class="dioprix-kpi__icon dioprix-kpi__icon--svg" aria-hidden="true"><?php echo wp_kses( self::svg( self::KPI_ICONS[ $kpi[1] ] ?? '' ), Dioprix_Kses::allowed() );?></span>
					<span class="dioprix-kpi__text"><span class="dioprix-kpi__title"><?php echo esc_html( $kpi[2] ); ?></span><span class="dioprix-kpi__sub"><?php echo esc_html( $kpi[3] ); ?></span></span>
					<strong class="dioprix-kpi__value"><?php echo esc_html( $kpi[4] ); ?></strong>
				</a>
				<?php endforeach; ?>
			</div>

			<div class="dioprix-home-grid">
				<section class="dioprix-editor-card dioprix-quick-start">
					<div class="dioprix-section-heading"><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Quick start', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Choose a rule type', 'dioprix-pricing-rules' ); ?></h2></div></div>
					<div class="dioprix-rule-links">
						<a href="<?php echo esc_url( $rules_url ); ?>"><span class="dioprix-rule-links__ico"><?php echo wp_kses( self::svg( Dioprix_Rules_Page::TAB_ICONS['product_rules'] ), Dioprix_Kses::allowed() );?></span><strong><?php esc_html_e( 'Product Rules', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Discount on selected products or variations.', 'dioprix-pricing-rules' ); ?></small></a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Dioprix_Rules_Page::PAGE_SLUG . '&tab=cart_rules' ) ); ?>"><span class="dioprix-rule-links__ico"><?php echo wp_kses( self::svg( Dioprix_Rules_Page::TAB_ICONS['cart_rules'] ), Dioprix_Kses::allowed() );?></span><strong><?php esc_html_e( 'Cart Rules', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Discounts for the whole cart.', 'dioprix-pricing-rules' ); ?></small></a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Dioprix_Rules_Page::PAGE_SLUG . '&tab=category_rules' ) ); ?>"><span class="dioprix-rule-links__ico"><?php echo wp_kses( self::svg( Dioprix_Rules_Page::TAB_ICONS['category_rules'] ), Dioprix_Kses::allowed() );?></span><strong><?php esc_html_e( 'Category Rules', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Promotions for product categories.', 'dioprix-pricing-rules' ); ?></small></a>
						<?php if ( ! Dioprix_Extensions::pro_active() ) : ?>
						<a class="is-pro" href="<?php echo esc_url( Dioprix_Upsell::page_url() ); ?>"><span class="dioprix-rule-links__ico"><?php echo wp_kses( self::svg( '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9L12 3.5Z"/>' ), Dioprix_Kses::allowed() );?></span><strong><?php esc_html_e( 'Pro edition', 'dioprix-pricing-rules' ); ?> <?php echo wp_kses( Dioprix_Upsell::badge(), Dioprix_Kses::allowed() );?></strong><small><?php esc_html_e( 'Gifts, "Buy N, get M", schedules and analytics.', 'dioprix-pricing-rules' ); ?></small></a>
						<?php endif; ?>
					</div>
				</section>
				<aside class="dioprix-editor-card dioprix-system-card">
					<span class="dioprix-eyebrow"><?php esc_html_e( 'System status', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Plugin health', 'dioprix-pricing-rules' ); ?></h2>
					<ul>
						<li><span><?php esc_html_e( 'WooCommerce', 'dioprix-pricing-rules' ); ?></span><strong class="<?php echo $woocommerce_active ? 'is-good' : 'is-off'; ?>"><?php echo $woocommerce_active ? esc_html__( 'Active', 'dioprix-pricing-rules' ) : esc_html__( 'Not active', 'dioprix-pricing-rules' ); ?></strong></li>
						<li><span><?php esc_html_e( 'Calculation engine', 'dioprix-pricing-rules' ); ?></span><strong class="<?php echo $engine_enabled ? 'is-good' : 'is-off'; ?>"><?php echo $engine_enabled ? esc_html__( 'Enabled', 'dioprix-pricing-rules' ) : esc_html__( 'Disabled', 'dioprix-pricing-rules' ); ?></strong></li>
						<li><span><?php esc_html_e( 'Plugin version', 'dioprix-pricing-rules' ); ?></span><strong><?php echo esc_html( DIOPRIX_VERSION ); ?> Free</strong></li>
					</ul>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Dioprix_Settings_Page::PAGE_SLUG ) ); ?>"><?php esc_html_e( 'Open settings', 'dioprix-pricing-rules' ); ?></a>
				</aside>
			</div>
			<?php if ( ! Dioprix_Extensions::pro_active() ) : ?>
			<section class="dioprix-editor-card dioprix-recipes is-pro">
				<div class="dioprix-section-heading"><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Ready-made scenarios', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Popular promotions in one click', 'dioprix-pricing-rules' ); ?></h2></div></div>
				<div class="dioprix-recipe">
					<span class="dioprix-recipe__ico" aria-hidden="true"><?php echo wp_kses( self::svg( '<circle cx="9.5" cy="8" r="3.5"/><path d="M3 20c.6-3.5 3.2-5.5 6.5-5.5 1.6 0 3 .4 4.1 1.2M18 13v6M15 16h6"/>' ), Dioprix_Kses::allowed() );?></span>
					<div class="dioprix-recipe__text">
						<strong><?php esc_html_e( 'Sign-up discount', 'dioprix-pricing-rules' ); ?> <?php echo wp_kses( Dioprix_Upsell::badge(), Dioprix_Kses::allowed() );?></strong>
						<span><?php esc_html_e( 'A discount on the first order for customers with an account. Guests see a sign-up popup and an invitation in the announcement bar.', 'dioprix-pricing-rules' ); ?></span>
						<ul class="dioprix-recipe__steps">
							<li><?php esc_html_e( 'Customers: registered', 'dioprix-pricing-rules' ); ?></li>
							<li><?php esc_html_e( 'Purchase history: first order only', 'dioprix-pricing-rules' ); ?></li>
							<li><?php esc_html_e( 'Sign-up popup for guests', 'dioprix-pricing-rules' ); ?></li>
							<li><?php esc_html_e( 'Optional: valid N days after sign-up', 'dioprix-pricing-rules' ); ?></li>
						</ul>
					</div>
					<a class="button" href="<?php echo esc_url( Dioprix_Upsell::learn_url( 'signup', 'learn-signup' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'dioprix-pricing-rules' ); ?></a>
				</div>
			</section>
			<?php endif; ?>
			<?php do_action( 'dioprix_home_after' ); ?>
			<?php echo wp_kses( Dioprix_Upsell::other_plugins(), Dioprix_Kses::allowed() );?>
		</div>
		<?php
	}
}
