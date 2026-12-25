<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Settings_Page {
	const TABS = array( 'general', 'execution', 'badges', 'offers', 'gifts', 'announcement', 'signup', 'storefront' );

	const PAGE_SLUG = 'dioprix-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 82 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_dioprix_save_settings', array( __CLASS__, 'save' ) );
	}

	public static function enqueue_assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		if ( self::PAGE_SLUG !== $page ) return;
		wp_enqueue_style( 'dioprix-admin-rules', DIOPRIX_URL . 'assets/admin/rules.css', array(), Dioprix_Bootstrap::asset_version( 'assets/admin/rules.css' ) );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'dioprix-product-offers', DIOPRIX_URL . 'assets/frontend/product-offers.css', array(), Dioprix_Bootstrap::asset_version( 'assets/frontend/product-offers.css' ) );
		wp_enqueue_script( 'dioprix-product-offers', DIOPRIX_URL . 'assets/frontend/product-offers.js', array(), Dioprix_Bootstrap::asset_version( 'assets/frontend/product-offers.js' ), true );
		wp_enqueue_script( 'dioprix-admin-settings', DIOPRIX_URL . 'assets/admin/settings.js', array( 'jquery', 'wp-color-picker' ), Dioprix_Bootstrap::asset_version( 'assets/admin/settings.js' ), true );
		// Locked badge shapes open the interactive demo on the CiertoSoft site in a new tab.
		wp_add_inline_script( 'dioprix-admin-settings', 'document.addEventListener("click",function(e){var t=e.target.closest&&e.target.closest(".dioprix-sticker-opt[data-learn]");if(t){e.preventDefault();window.open(t.getAttribute("data-learn"),"_blank","noopener");}});' );
	}

	public static function register_menu() {
		add_submenu_page(
			Dioprix_Admin_Shell::MENU_SLUG,
			__( 'Settings', 'dioprix-pricing-rules' ),
			__( 'Settings', 'dioprix-pricing-rules' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$enabled = 'yes' === get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' );
		$table_enabled = 'yes' === get_option( 'dlv_sdr_table_enabled_9a7c', 'no' );
		$coupon_policy = get_option( 'dlv_sdr_coupon_policy_9a7c', 'combine' );
		$calculation_mode = get_option( 'dlv_sdr_calculation_mode_9a7c', 'stack' );
		$rules_per_page = max( 5, min( 100, absint( get_option( 'dlv_sdr_rules_per_page_9a7c', 20 ) ) ) );
		$table_position = get_option( 'dlv_sdr_table_position_9a7c', 'before_cart' );
		$promo_badges_enabled = 'yes' === get_option( 'dlv_sdr_promo_badges_enabled_9a7c', 'yes' );
		$promo_badge_style = get_option( 'dlv_sdr_promo_badge_style_9a7c', 'inside-left' );
		if ( ! in_array( $promo_badge_style, array( 'edge-left', 'inside-left', 'inside-right' ), true ) ) $promo_badge_style = 'inside-left';
		$promo_badge_colors = Dioprix_Promo_Badges::colors();
		$section_labels = array(
			'product_rules' => __( 'Product Rules', 'dioprix-pricing-rules' ),
			'bonus_rules' => __( 'Bonus Rules', 'dioprix-pricing-rules' ),
			'tag_bonus_rules' => __( 'Discounts by tags', 'dioprix-pricing-rules' ),
			'attribute_rules' => __( 'Discounts by attributes', 'dioprix-pricing-rules' ),
			'cart_rules' => __( 'Cart Rules', 'dioprix-pricing-rules' ),
			'category_rules' => __( 'Category Rules', 'dioprix-pricing-rules' ),
		);
		$section_icons = array( 'product_rules' => 'dashicons-products', 'bonus_rules' => 'dashicons-awards', 'tag_bonus_rules' => 'dashicons-tag', 'attribute_rules' => 'dashicons-filter', 'cart_rules' => 'dashicons-cart', 'category_rules' => 'dashicons-category' );
		$pro = Dioprix_Upsell::badge();
		$default_sections = Dioprix_Rule_Store::execution_sections();
		$execution_order = (array) get_option( 'dlv_sdr_execution_order_9a7c', $default_sections );
		$execution_order = array_values( array_unique( array_merge( array_intersect( $execution_order, $default_sections ), $default_sections ) ) );
		$enabled_sections = Dioprix_Rule_Store::enabled_sections();
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		if ( ! in_array( $active_tab, self::TABS, true ) ) $active_tab = 'general';
		?>
		<div class="wrap dioprix-admin--modern dioprix-settings">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Settings', 'dioprix-pricing-rules' ); ?></h1>
			<section class="dioprix-hero dioprix-hero--editor"><div><span class="dioprix-eyebrow">Dioprix</span><h1><?php esc_html_e( 'Settings', 'dioprix-pricing-rules' ); ?></h1><p><?php esc_html_e( 'Control how discount rules interact with WooCommerce and appear in your store.', 'dioprix-pricing-rules' ); ?></p></div><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span></section>
			<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change. ?><div class="dioprix-toast-signal" data-message="<?php echo esc_attr__( 'Settings saved.', 'dioprix-pricing-rules' ); ?>" hidden></div><?php endif; ?>
			<form class="dioprix-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dioprix_save_settings">
				<?php wp_nonce_field( 'dioprix_save_settings', 'dioprix_settings_nonce' ); ?>
				<input type="hidden" name="active_tab" value="<?php echo esc_attr( $active_tab ); ?>" data-settings-active-tab>
				<nav class="dioprix-settings-nav" role="tablist" aria-label="<?php echo esc_attr__( 'Settings sections', 'dioprix-pricing-rules' ); ?>">
					<button type="button"<?php if ( 'general' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-general" data-settings-tab="general"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span><?php esc_html_e( 'General', 'dioprix-pricing-rules' ); ?></button>
					<button type="button"<?php if ( 'execution' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-execution" data-settings-tab="execution"><span class="dashicons dashicons-sort" aria-hidden="true"></span><?php esc_html_e( 'Rule order', 'dioprix-pricing-rules' ); ?></button>
					<button type="button"<?php if ( 'badges' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-badges" data-settings-tab="badges"><span class="dashicons dashicons-tag" aria-hidden="true"></span><?php esc_html_e( 'Promo badges', 'dioprix-pricing-rules' ); ?></button>
					<button type="button"<?php if ( 'offers' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-offers" data-settings-tab="offers"><span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span><?php esc_html_e( 'Product offers', 'dioprix-pricing-rules' ); ?></button>
					<button type="button"<?php if ( 'gifts' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-gifts" data-settings-tab="gifts"><span class="dashicons dashicons-awards" aria-hidden="true"></span><?php esc_html_e( 'Gifts', 'dioprix-pricing-rules' ); ?> <?php if ( ! has_action( 'dioprix_settings_panel_gifts' ) ) echo wp_kses( $pro, Dioprix_Kses::allowed() );?></button>
					<button type="button"<?php if ( 'announcement' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-announcement" data-settings-tab="announcement"><span class="dashicons dashicons-megaphone" aria-hidden="true"></span><?php esc_html_e( 'Announcement bar', 'dioprix-pricing-rules' ); ?> <?php if ( ! has_action( 'dioprix_settings_panel_announcement' ) ) echo wp_kses( $pro, Dioprix_Kses::allowed() );?></button>
					<button type="button"<?php if ( 'signup' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-signup" data-settings-tab="signup"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span><?php esc_html_e( 'Sign-up window', 'dioprix-pricing-rules' ); ?> <?php if ( ! has_action( 'dioprix_settings_panel_signup' ) ) echo wp_kses( $pro, Dioprix_Kses::allowed() );?></button>
					<button type="button"<?php if ( 'storefront' === $active_tab ) : ?> class="is-active" aria-selected="true"<?php else : ?> aria-selected="false" tabindex="-1"<?php endif; ?> role="tab" aria-controls="dioprix-settings-storefront" data-settings-tab="storefront"><span class="dashicons dashicons-store" aria-hidden="true"></span><?php esc_html_e( 'Storefront and compatibility', 'dioprix-pricing-rules' ); ?></button>
				</nav>

				<div id="dioprix-settings-general" class="dioprix-settings-panel<?php echo esc_attr( 'general' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="general"<?php echo 'general' === $active_tab ? '' : ' hidden'; ?>>
				<section class="dioprix-editor-card dioprix-general-settings">
					<div class="dioprix-section-heading"><div><span class="dioprix-eyebrow"><?php esc_html_e( 'General', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Rule behavior', 'dioprix-pricing-rules' ); ?></h2></div></div>
					<div class="dioprix-settings-fields">
						<label><span><?php esc_html_e( 'Calculation mode', 'dioprix-pricing-rules' ); ?></span><select name="calculation_mode"><option value="stack" <?php selected( $calculation_mode, 'stack' ); ?>><?php esc_html_e( 'Apply all matching rules in order', 'dioprix-pricing-rules' ); ?></option><option value="best" <?php selected( $calculation_mode, 'best' ); ?>><?php esc_html_e( 'Apply the best discount', 'dioprix-pricing-rules' ); ?></option><option value="first" <?php selected( $calculation_mode, 'first' ); ?>><?php esc_html_e( 'Apply the first matching rule', 'dioprix-pricing-rules' ); ?></option></select></label>
						<label><span><?php esc_html_e( 'Rules per page', 'dioprix-pricing-rules' ); ?></span><input type="number" name="rules_per_page" min="5" max="100" step="5" value="<?php echo esc_attr( $rules_per_page ); ?>"></label>
					</div>
				</section>
				<div class="dioprix-settings-grid">
					<section class="dioprix-editor-card dioprix-settings-card">
						<div class="dioprix-settings-card__icon"><span class="dashicons dashicons-admin-generic"></span></div><div class="dioprix-settings-card__content"><h2><?php esc_html_e( 'Calculation engine', 'dioprix-pricing-rules' ); ?></h2><p><?php esc_html_e( 'Apply enabled rules to product prices and qualifying carts.', 'dioprix-pricing-rules' ); ?></p></div>
						<label class="dioprix-switch"><input type="checkbox" name="engine_enabled" value="yes" <?php checked( $enabled ); ?>><span aria-hidden="true"></span></label>
					</section>
				</div>
				<?php if ( has_action( 'dioprix_settings_panel_general' ) ) : do_action( 'dioprix_settings_panel_general' ); else : ?>
				<?php echo wp_kses( Dioprix_Upsell::card( __( 'Automatic bonus products', 'dioprix-pricing-rules' ), __( 'Add eligible free products to the cart automatically.', 'dioprix-pricing-rules' ), 'dashicons-awards', 'settings-gifts' ), Dioprix_Kses::allowed() );?>
				<?php endif; ?>
				</div>

				<div id="dioprix-settings-execution" class="dioprix-settings-panel<?php echo esc_attr( 'execution' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="execution"<?php echo 'execution' === $active_tab ? '' : ' hidden'; ?>>
				<section class="dioprix-editor-card dioprix-execution-card">
					<div class="dioprix-section-heading"><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Processing', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Rule execution order', 'dioprix-pricing-rules' ); ?></h2><p><?php esc_html_e( 'Enable the rule sections you use and arrange the order in which they are evaluated.', 'dioprix-pricing-rules' ); ?></p></div></div>
					<div class="dioprix-execution-list">
					<?php foreach ( $execution_order as $section ) : ?>
						<div class="dioprix-execution-item">
							<input type="hidden" name="execution_order[]" value="<?php echo esc_attr( $section ); ?>">
							<span class="dioprix-execution-grip" draggable="true" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Drag to reorder', 'dioprix-pricing-rules' ); ?>"></span>
							<?php if ( isset( Dioprix_Rules_Page::TAB_ICONS[ $section ] ) ) : ?><span class="dioprix-execution-icon dioprix-execution-icon--svg" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><?php echo wp_kses( Dioprix_Rules_Page::TAB_ICONS[ $section ], Dioprix_Kses::allowed() );?></svg></span><?php else : ?><span class="dioprix-execution-icon dashicons <?php echo esc_attr( $section_icons[ $section ] ); ?>" aria-hidden="true"></span><?php endif; ?>
							<strong><?php echo esc_html( $section_labels[ $section ] ?? $section ); ?></strong>
							<label class="dioprix-switch dioprix-execution-switch"><input type="checkbox" name="enabled_sections[]" value="<?php echo esc_attr( $section ); ?>" aria-label="<?php echo esc_attr__( 'Active', 'dioprix-pricing-rules' ); ?>" <?php checked( in_array( $section, $enabled_sections, true ) ); ?>><span aria-hidden="true"></span></label>
						</div>
					<?php endforeach; ?>
					<?php foreach ( Dioprix_Extensions::pro_active() ? array() : array_diff( Dioprix_Upsell::PRO_SECTIONS, Dioprix_Extensions::sections() ) as $section ) : ?>
						<div class="dioprix-execution-item is-pro">
							<span class="dioprix-execution-grip" aria-hidden="true"></span>
							<span class="dioprix-execution-icon dioprix-execution-icon--svg" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><?php echo wp_kses( Dioprix_Rules_Page::TAB_ICONS[ $section ], Dioprix_Kses::allowed() );?></svg></span>
							<strong><?php echo esc_html( $section_labels[ $section ] ); ?> <?php echo wp_kses( $pro, Dioprix_Kses::allowed() );?></strong>
						</div>
					<?php endforeach; ?>
					</div>
				</section>
				</div>

				<div id="dioprix-settings-badges" class="dioprix-settings-panel<?php echo esc_attr( 'badges' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="badges"<?php echo 'badges' === $active_tab ? '' : ' hidden'; ?>>
				<section class="dioprix-editor-card dioprix-stickers" id="dioprix-stickers" data-shape="standard" style="--sb:<?php echo esc_attr( $promo_badge_colors['bg'] ); ?>;--sf:<?php echo esc_attr( $promo_badge_colors['fg'] ); ?>">
					<div class="dioprix-stickers__head"><span class="dioprix-split-card__icon dashicons dashicons-tag" aria-hidden="true"></span><h2><?php esc_html_e( 'Promo badges in catalog', 'dioprix-pricing-rules' ); ?></h2><?php self::help( __( 'Choose a badge position on product images. Badge text is configured inside each rule.', 'dioprix-pricing-rules' ) ); ?><label class="dioprix-switch dioprix-stickers__switch"><input type="checkbox" name="promo_badges_enabled" value="yes" aria-label="<?php echo esc_attr__( 'Promo badges in catalog', 'dioprix-pricing-rules' ); ?>" <?php checked( $promo_badges_enabled ); ?>><span aria-hidden="true"></span></label></div>
					<div class="dioprix-stickers__body">
						<fieldset class="dioprix-stickers__group"><legend><?php esc_html_e( 'Badge position', 'dioprix-pricing-rules' ); ?></legend>
						<div class="dioprix-stickers__options">
						<?php
						$badge_styles = array(
							'edge-left'    => __( 'At the image edge', 'dioprix-pricing-rules' ),
							'inside-left'  => __( 'Top left', 'dioprix-pricing-rules' ),
							'inside-right' => __( 'Top right', 'dioprix-pricing-rules' ),
						);
						foreach ( $badge_styles as $style => $style_label ) :
							?>
							<label class="dioprix-sticker-opt"><input type="radio" name="promo_badge_style" value="<?php echo esc_attr( $style ); ?>" <?php checked( $promo_badge_style, $style ); ?>><span class="dioprix-sticker-card dioprix-sticker-card--<?php echo esc_attr( $style ); ?>" aria-hidden="true"><span class="dioprix-sticker-card__img"><b class="dioprix-sticker">−20%</b></span><i></i><i></i></span><span class="dioprix-sticker-opt__label"><?php echo esc_html( $style_label ); ?></span></label>
						<?php endforeach; ?>
						</div></fieldset>
						<fieldset class="dioprix-stickers__group"><legend><?php esc_html_e( 'Badge shape', 'dioprix-pricing-rules' ); ?></legend>
						<div class="dioprix-stickers__options">
						<?php
						$badge_shapes = array(
							'standard' => __( 'Standard', 'dioprix-pricing-rules' ),
							'pill'     => __( 'Oval', 'dioprix-pricing-rules' ),
							'ribbon'   => __( 'Ribbon', 'dioprix-pricing-rules' ),
							'tag'      => __( 'Price tag', 'dioprix-pricing-rules' ),
							'circle'   => __( 'Circle', 'dioprix-pricing-rules' ),
						);
						foreach ( $badge_shapes as $shape => $shape_label ) :
							?>
							<label class="dioprix-sticker-opt<?php echo 'standard' === $shape ? '' : ' is-pro'; ?>"<?php if ( 'standard' !== $shape ) : ?> data-learn="<?php echo esc_url( Dioprix_Upsell::learn_url( 'demo', 'learn-badge-shapes' ) ); ?>" title="<?php esc_attr_e( 'Learn more', 'dioprix-pricing-rules' ); ?>"<?php endif; ?>><input type="radio" name="promo_badge_shape_preview" value="<?php echo esc_attr( $shape ); ?>" <?php echo 'standard' === $shape ? 'checked' : 'disabled'; ?>><span class="dioprix-shape-tile" aria-hidden="true"><b class="dioprix-sticker" data-shape="<?php echo esc_attr( $shape ); ?>">−20%</b></span><span class="dioprix-sticker-opt__label"><?php echo esc_html( $shape_label ); ?><?php if ( 'standard' !== $shape ) echo wp_kses( ' ' . $pro, Dioprix_Kses::allowed() );?></span></label>
						<?php endforeach; ?>
						</div></fieldset>
						<fieldset class="dioprix-stickers__group dioprix-stickers__colors is-pro"><legend><?php esc_html_e( 'Badge color', 'dioprix-pricing-rules' ); ?> <?php echo wp_kses( $pro, Dioprix_Kses::allowed() );?></legend>
							<p class="dioprix-pro-note"><?php esc_html_e( 'Your own background and text colors for the badges.', 'dioprix-pricing-rules' ); ?> <a href="<?php echo esc_url( Dioprix_Upsell::learn_url( 'demo', 'learn-badge-colors' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'dioprix-pricing-rules' ); ?></a></p>
						</fieldset>
					</div>
				</section>
				</div>
				<div id="dioprix-settings-offers" class="dioprix-settings-panel<?php echo esc_attr( 'offers' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="offers"<?php echo 'offers' === $active_tab ? '' : ' hidden'; ?>>
				<?php
				$offer_texts = Dioprix_Offer_Blocks::saved_texts();
				$offer_defaults = Dioprix_Offer_Blocks::default_texts();
				$offer_until_tokens = array( '{until}' => __( 'until Sunday', 'dioprix-pricing-rules' ), '{date}' => wp_date( _x( 'F j', 'announcement date format', 'dioprix-pricing-rules' ), strtotime( 'next sunday' ) ) );
				$offer_empty = __( 'Leave empty for the standard text in the site language.', 'dioprix-pricing-rules' );
				$offer_until_hint = $offer_empty . ' ' . __( 'Promotion end: {until} — "until Sunday" (or the date when it is further away), {date} — the end date.', 'dioprix-pricing-rules' );
				// Each text: label, preview selector, preview tokens, "?" hint.
				$offer_cards = array(
					'card'   => array(
						'letter' => 'A',
						'title'  => __( 'Card', 'dioprix-pricing-rules' ),
						'help'   => __( 'The usual block: an icon, a title, the offer and the end of the promotion. Used for cart rules and any offer without its own look.', 'dioprix-pricing-rules' ),
						'texts'  => array(
							'card_title' => array( __( 'Title', 'dioprix-pricing-rules' ), '.dioprix-offer__title', array(), $offer_empty ),
							'card_line'  => array( __( 'Offer text', 'dioprix-pricing-rules' ), '.dioprix-offer__line', array( '{offer}' => sprintf( /* translators: %1$d: items to buy, %2$d: free items. */ __( 'Buy %1$d, get %2$d free', 'dioprix-pricing-rules' ), 4, 1 ) ), $offer_empty . ' ' . __( 'Variable: {offer} — the offer of the rule, for example "Buy 4, get 1 free" or "Order from 70 € · 5% off". The offer itself is set inside each rule (the quantity and discount texts).', 'dioprix-pricing-rules' ) ),
							'card_until' => array( __( 'Promotion end', 'dioprix-pricing-rules' ), '.dioprix-offer__until', $offer_until_tokens, $offer_until_hint ),
						),
						'flags'  => array(
							'card_icon'  => array( __( 'Show the icon', 'dioprix-pricing-rules' ), '.dioprix-offer__tag' ),
							'card_title' => array( __( 'Show the title', 'dioprix-pricing-rules' ), '.dioprix-offer__title' ),
							'card_until' => array( __( 'Show when the promotion ends', 'dioprix-pricing-rules' ), '.dioprix-offer__until' ),
						),
					),
				);
				?>
				<?php foreach ( $offer_cards as $offer_kind => $offer_card ) : ?>
				<details class="dioprix-editor-card dioprix-collapse dioprix-offer-kind" id="dioprix-offer-kind-<?php echo esc_attr( $offer_kind ); ?>">
					<summary class="dioprix-collapse__summary"><span class="dioprix-offer-kind__letter" aria-hidden="true"><?php echo esc_html( $offer_card['letter'] ); ?></span><span class="dioprix-collapse__title"><?php echo esc_html( $offer_card['title'] ); ?></span><?php self::help( $offer_card['help'] ); ?><span class="dioprix-offer-kind__swatch" style="background:<?php echo esc_attr( Dioprix_Offer_Blocks::color( $offer_kind ) ); ?>" aria-hidden="true"></span><span class="dioprix-collapse__chevron dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary>
					<div class="dioprix-collapse__body dioprix-offer-kind__body">
						<div class="dioprix-gifts-card__texts">
							<?php foreach ( $offer_card['texts'] as $text_key => $text_field ) : ?>
								<div class="dioprix-field"><label class="dioprix-field-label" for="dlv_sdr_offer_text_<?php echo esc_attr( $text_key ); ?>"><?php echo esc_html( $text_field[0] ); ?></label><span class="dioprix-field-row"><input type="text" class="regular-text" id="dlv_sdr_offer_text_<?php echo esc_attr( $text_key ); ?>" name="offer_texts[<?php echo esc_attr( $text_key ); ?>]" value="<?php echo esc_attr( $offer_texts[ $text_key ] ); ?>" placeholder="<?php echo esc_attr( $offer_defaults[ $text_key ] ); ?>"<?php if ( $text_field[1] ) : ?> data-preview-text="#dioprix-offer-preview-<?php echo esc_attr( $offer_kind ); ?> <?php echo esc_attr( $text_field[1] ); ?>" data-preview-tokens="<?php echo esc_attr( wp_json_encode( $text_field[2] ) ); ?>"<?php endif; ?>><?php self::help( $text_field[3] ); ?></span></div>
							<?php endforeach; ?>
							<div class="dioprix-offer-kind__flags">
							<?php foreach ( $offer_card['flags'] as $flag_key => $flag_field ) : ?>
								<label class="dioprix-toggle-box"><span class="dioprix-switch"><input type="checkbox" name="offer_flags[<?php echo esc_attr( $flag_key ); ?>]" value="yes" <?php checked( Dioprix_Offer_Blocks::flag( $flag_key ) ); ?><?php if ( $flag_field[1] ) : ?> data-preview-toggle="#dioprix-offer-preview-<?php echo esc_attr( $offer_kind ); ?> <?php echo esc_attr( $flag_field[1] ); ?>"<?php endif; ?>><span aria-hidden="true"></span></span><span class="dioprix-toggle-box__text"><?php echo esc_html( $flag_field[0] ); ?></span></label>
							<?php endforeach; ?>
							</div>
						</div>
						<div class="dioprix-gifts-card__side">
							<div class="dioprix-color-field"><span class="dioprix-field-label"><?php esc_html_e( 'Color', 'dioprix-pricing-rules' ); ?></span><input type="text" class="dioprix-color-picker" name="offer_color[<?php echo esc_attr( $offer_kind ); ?>]" value="<?php echo esc_attr( Dioprix_Offer_Blocks::color( $offer_kind ) ); ?>" data-default-color="<?php echo esc_attr( Dioprix_Offer_Blocks::DEFAULT_COLORS[ $offer_kind ] ); ?>" data-preview-target="#dioprix-offer-preview-<?php echo esc_attr( $offer_kind ); ?> .dioprix-offer" data-preview-var="--o" data-preview-ink="--o-ink"></div>
							<div class="dioprix-offer-preview"><span class="dioprix-ab-preview__label"><?php esc_html_e( 'Preview', 'dioprix-pricing-rules' ); ?></span><div class="dioprix-offers" id="dioprix-offer-preview-<?php echo esc_attr( $offer_kind ); ?>" data-preview-qty="3" role="list"><?php echo wp_kses( Dioprix_Offer_Blocks::sample( $offer_kind ), Dioprix_Kses::allowed() );?></div></div>
						</div>
					</div>
				</details>
				<?php endforeach; ?>
				<?php
				$offer_pro = array(
					'B' => array( __( 'Coupon: "Buy N, get M free"', 'dioprix-pricing-rules' ), __( 'A big number on the left, the conditions and the saving on the right, and a button that sets the needed quantity.', 'dioprix-pricing-rules' ) ),
					'C' => array( __( 'Discount steps', 'dioprix-pricing-rules' ), __( 'For quantity discounts: all steps in a row, the current step is highlighted, the hint and the bar change when the customer changes the quantity. A click on a step sets that quantity.', 'dioprix-pricing-rules' ) ),
					'D' => array( __( 'Coupon: "Every second item at a discount"', 'dioprix-pricing-rules' ), __( 'For the "Second item discount" rules: the discount on the left, the conditions and the saving on the right, and a button that puts 2 items in the quantity.', 'dioprix-pricing-rules' ) ),
					'E' => array( __( 'Countdown timer', 'dioprix-pricing-rules' ), __( 'Counts down to the end of the promotion on the product page and disappears when it is over.', 'dioprix-pricing-rules' ) ),
				);
				foreach ( $offer_pro as $offer_letter => $offer_pro_card ) :
					?>
				<div class="dioprix-editor-card dioprix-offer-kind dioprix-offer-kind--pro"><div class="dioprix-collapse__summary"><span class="dioprix-offer-kind__letter" aria-hidden="true"><?php echo esc_html( $offer_letter ); ?></span><span class="dioprix-collapse__title"><?php echo esc_html( $offer_pro_card[0] ); ?> <?php echo wp_kses( $pro, Dioprix_Kses::allowed() );?></span><?php self::help( $offer_pro_card[1] ); ?><a class="dioprix-offer-kind__more" href="<?php echo esc_url( Dioprix_Upsell::learn_url( 'display', 'learn-display' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'dioprix-pricing-rules' ); ?></a></div></div>
				<?php endforeach; ?>
				</div>
				<div id="dioprix-settings-gifts" class="dioprix-settings-panel<?php echo esc_attr( 'gifts' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="gifts"<?php echo 'gifts' === $active_tab ? '' : ' hidden'; ?>>
				<?php if ( has_action( 'dioprix_settings_panel_gifts' ) ) : do_action( 'dioprix_settings_panel_gifts' ); else : ?>
				<?php echo wp_kses( Dioprix_Upsell::card( __( 'Progress to the gift in the cart', 'dioprix-pricing-rules' ), __( 'Free gifts for selected products or for the cart subtotal, with a progress bar above the cart: how much is left to the gift, and to the next, bigger gift.', 'dioprix-pricing-rules' ), 'dashicons-awards', 'settings-gifts' ), Dioprix_Kses::allowed() );?>
				<?php endif; ?>
				</div>
				<div id="dioprix-settings-announcement" class="dioprix-settings-panel<?php echo esc_attr( 'announcement' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="announcement"<?php echo 'announcement' === $active_tab ? '' : ' hidden'; ?>>
				<?php if ( has_action( 'dioprix_settings_panel_announcement' ) ) : do_action( 'dioprix_settings_panel_announcement' ); else : ?>
				<?php echo wp_kses( Dioprix_Upsell::card( __( 'Announcement bar', 'dioprix-pricing-rules' ), __( 'A strip above the site header, built automatically from the active promotions: text, discount, end date and link, in the language of the site.', 'dioprix-pricing-rules' ), 'dashicons-megaphone', 'settings-announcement' ), Dioprix_Kses::allowed() );?>
				<?php endif; ?>
				</div>
				<div id="dioprix-settings-signup" class="dioprix-settings-panel<?php echo esc_attr( 'signup' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="signup"<?php echo 'signup' === $active_tab ? '' : ' hidden'; ?>>
				<?php if ( has_action( 'dioprix_settings_panel_signup' ) ) : do_action( 'dioprix_settings_panel_signup' ); else : ?>
				<?php echo wp_kses( Dioprix_Upsell::card( __( 'Sign-up popup', 'dioprix-pricing-rules' ), __( 'Invite guests to create an account for a welcome discount: a popup with your offer, sign-up right in the window and an invitation in the announcement bar.', 'dioprix-pricing-rules' ), 'dashicons-admin-users', 'settings-signup' ), Dioprix_Kses::allowed() );?>
				<?php endif; ?>
				</div>
				<div id="dioprix-settings-storefront" class="dioprix-settings-panel<?php echo esc_attr( 'storefront' === $active_tab ? ' is-active' : '' ); ?>" role="tabpanel" data-settings-panel="storefront"<?php echo 'storefront' === $active_tab ? '' : ' hidden'; ?>>
				<div class="dioprix-pair-grid">
					<section class="dioprix-editor-card dioprix-pair-card">
						<div class="dioprix-pair-card__head"><span class="dioprix-split-card__icon dashicons dashicons-store" aria-hidden="true"></span><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Storefront', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Product offer table', 'dioprix-pricing-rules' ); ?></h2></div><label class="dioprix-switch dioprix-pair-card__switch"><input type="checkbox" name="table_enabled" value="yes" aria-label="<?php echo esc_attr__( 'Product offer table', 'dioprix-pricing-rules' ); ?>" <?php checked( $table_enabled ); ?>><span aria-hidden="true"></span></label></div>
						<p class="dioprix-pair-card__text"><?php esc_html_e( 'Show an offer card for every active product and category rule on its product pages. Quantity discounts have their own switch in the rule.', 'dioprix-pricing-rules' ); ?></p>
						<label class="dioprix-field" for="dlv_sdr_table_position"><span class="dioprix-field-label"><?php esc_html_e( 'Position on the product page', 'dioprix-pricing-rules' ); ?></span>
						<select id="dlv_sdr_table_position" name="table_position"><option value="before_price" <?php selected( $table_position, 'before_price' ); ?>><?php esc_html_e( 'Before the price', 'dioprix-pricing-rules' ); ?></option><option value="after_price" <?php selected( $table_position, 'after_price' ); ?>><?php esc_html_e( 'After the price', 'dioprix-pricing-rules' ); ?></option><option value="before_cart" <?php selected( $table_position, 'before_cart' ); ?>><?php esc_html_e( 'Before the Add to cart button', 'dioprix-pricing-rules' ); ?></option><option value="after_cart" <?php selected( $table_position, 'after_cart' ); ?>><?php esc_html_e( 'After the Add to cart button', 'dioprix-pricing-rules' ); ?></option></select></label>
					</section>
					<section class="dioprix-editor-card dioprix-pair-card">
						<div class="dioprix-pair-card__head"><span class="dioprix-split-card__icon dashicons dashicons-tag" aria-hidden="true"></span><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Compatibility', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'WooCommerce coupons', 'dioprix-pricing-rules' ); ?></h2></div></div>
						<p class="dioprix-pair-card__text"><?php esc_html_e( 'Choose whether WooCommerce coupons can be combined with automatic discount rules.', 'dioprix-pricing-rules' ); ?></p>
						<label class="dioprix-field" for="dlv_sdr_coupon_policy"><span class="dioprix-field-label"><?php esc_html_e( 'Coupon behavior', 'dioprix-pricing-rules' ); ?></span>
						<select id="dlv_sdr_coupon_policy" name="coupon_policy">
							<option value="combine" <?php selected( $coupon_policy, 'combine' ); ?>><?php esc_html_e( 'Combine coupons with discount rules', 'dioprix-pricing-rules' ); ?></option>
							<option value="disable_with_coupon" <?php selected( $coupon_policy, 'disable_with_coupon' ); ?>><?php esc_html_e( 'Disable discount rules when a coupon is applied', 'dioprix-pricing-rules' ); ?></option>
						</select></label>
					</section>
				</div>
				</div>
				<div class="dioprix-settings-actions"><div><strong><?php esc_html_e( 'Save your changes', 'dioprix-pricing-rules' ); ?></strong><span><?php esc_html_e( 'New settings take effect immediately in the storefront.', 'dioprix-pricing-rules' ); ?></span></div><button type="submit" name="submit" class="button button-primary dioprix-loading-button dioprix-settings-save"><?php esc_html_e( 'Save settings', 'dioprix-pricing-rules' ); ?></button></div>
			</form>
		</div>
		<?php
	}

	/** Help text hidden behind a "?" button, the same as in the rule editor. */
	private static function help( $text ) {
		static $index = 0;
		$index++;
		printf(
			'<span class="dioprix-help-holder"><button type="button" class="dioprix-help-button" aria-expanded="false" aria-controls="dioprix-settings-help-%1$d" aria-label="%2$s">?</button><span class="dioprix-help-popover" id="dioprix-settings-help-%1$d" role="tooltip">%3$s</span></span>',
			(int) $index,
			esc_attr__( 'Help', 'dioprix-pricing-rules' ),
			esc_html( $text )
		);
	}

	public static function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		check_admin_referer( 'dioprix_save_settings', 'dioprix_settings_nonce' );
		update_option( 'dlv_sdr_engine_enabled_9a7c', isset( $_POST['engine_enabled'] ) ? 'yes' : 'no', false );
		update_option( 'dlv_sdr_table_enabled_9a7c', isset( $_POST['table_enabled'] ) ? 'yes' : 'no', false );
		$valid_sections = Dioprix_Rule_Store::execution_sections();
		$execution_order = isset( $_POST['execution_order'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['execution_order'] ) ) : $valid_sections;
		$execution_order = array_values( array_unique( array_merge( array_intersect( $execution_order, $valid_sections ), $valid_sections ) ) );
		$enabled_sections = isset( $_POST['enabled_sections'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['enabled_sections'] ) ), $valid_sections ) ) : array();
		update_option( 'dlv_sdr_execution_order_9a7c', $execution_order, false );
		update_option( 'dlv_sdr_enabled_sections_9a7c', $enabled_sections, false );
		$calculation_mode = isset( $_POST['calculation_mode'] ) ? sanitize_key( wp_unslash( $_POST['calculation_mode'] ) ) : 'stack';
		update_option( 'dlv_sdr_calculation_mode_9a7c', in_array( $calculation_mode, array( 'stack', 'best', 'first' ), true ) ? $calculation_mode : 'stack', false );
		update_option( 'dlv_sdr_rules_per_page_9a7c', max( 5, min( 100, absint( $_POST['rules_per_page'] ?? 20 ) ) ), false );
		$table_position = isset( $_POST['table_position'] ) ? sanitize_key( wp_unslash( $_POST['table_position'] ) ) : 'before_cart';
		update_option( 'dlv_sdr_table_position_9a7c', in_array( $table_position, array( 'before_price', 'after_price', 'before_cart', 'after_cart' ), true ) ? $table_position : 'before_cart', false );
		$offer_colors = isset( $_POST['offer_color'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['offer_color'] ) ) : array();
		foreach ( Dioprix_Offer_Blocks::KINDS as $offer_kind ) {
			$offer_color = isset( $offer_colors[ $offer_kind ] ) ? sanitize_hex_color( $offer_colors[ $offer_kind ] ) : '';
			update_option( 'dlv_sdr_offer_' . $offer_kind . '_color_9a7c', $offer_color ? $offer_color : Dioprix_Offer_Blocks::DEFAULT_COLORS[ $offer_kind ], false );
		}
		// Only the texts and switches of the card are edited here; saved values of other blocks are kept.
		$offer_texts_input = isset( $_POST['offer_texts'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['offer_texts'] ) ) : array();
		$offer_texts = (array) get_option( 'dlv_sdr_offer_texts_9a7c', array() );
		foreach ( array_keys( Dioprix_Offer_Blocks::default_texts() ) as $text_key ) $offer_texts[ $text_key ] = isset( $offer_texts_input[ $text_key ] ) ? $offer_texts_input[ $text_key ] : '';
		update_option( 'dlv_sdr_offer_texts_9a7c', $offer_texts, false );
		$offer_flags_input = isset( $_POST['offer_flags'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['offer_flags'] ) ) : array();
		$offer_flags = (array) get_option( 'dlv_sdr_offer_flags_9a7c', array() );
		foreach ( array_keys( Dioprix_Offer_Blocks::FLAG_DEFAULTS ) as $flag_key ) $offer_flags[ $flag_key ] = isset( $offer_flags_input[ $flag_key ] ) ? 'yes' : 'no';
		update_option( 'dlv_sdr_offer_flags_9a7c', $offer_flags, false );
		update_option( 'dlv_sdr_promo_badges_enabled_9a7c', isset( $_POST['promo_badges_enabled'] ) ? 'yes' : 'no', false );
		$promo_style = sanitize_key( wp_unslash( $_POST['promo_badge_style'] ?? 'inside-left' ) );
		update_option( 'dlv_sdr_promo_badge_style_9a7c', in_array( $promo_style, array( 'edge-left', 'inside-left', 'inside-right' ), true ) ? $promo_style : 'inside-left', false );
		$coupon_policy = isset( $_POST['coupon_policy'] ) ? sanitize_key( wp_unslash( $_POST['coupon_policy'] ) ) : 'combine';
		update_option( 'dlv_sdr_coupon_policy_9a7c', in_array( $coupon_policy, array( 'combine', 'disable_with_coupon' ), true ) ? $coupon_policy : 'combine', false );
		$active_tab = isset( $_POST['active_tab'] ) ? sanitize_key( wp_unslash( $_POST['active_tab'] ) ) : 'general';
		if ( ! in_array( $active_tab, self::TABS, true ) ) $active_tab = 'general';
		/** Add-ons save their own settings fields here; they read and sanitize their own $_POST fields. */
		do_action( 'dioprix_settings_saved' );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&updated=1&tab=' . $active_tab ) );
		exit;
	}
}
