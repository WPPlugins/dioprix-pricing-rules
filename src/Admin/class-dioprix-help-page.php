<?php
defined( 'ABSPATH' ) || exit;

/**
 * Help and documentation: short built-in guides, support channels and links to the CiertoSoft site.
 * Everything on the page is local; nothing is loaded from other sites.
 */
final class Dioprix_Help_Page {
	const PAGE_SLUG = 'dioprix-help';

	/** Links to the CiertoSoft site and to WordPress.org. */
	const LINKS = array(
		'docs'      => 'https://ciertosoft.com/docs/',
		'blog'      => 'https://ciertosoft.com/blog/',
		'changelog' => 'https://ciertosoft.com/changelog/',
		'contact'   => 'https://ciertosoft.com/contact-us/',
		'feature'   => 'https://ciertosoft.com/contact-us/',
		'bug'       => 'https://ciertosoft.com/contact-us/',
		'forum'     => 'https://wordpress.org/support/plugin/dioprix-pricing-rules/',
		'review'    => 'https://wordpress.org/support/plugin/dioprix-pricing-rules/reviews/#new-post',
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 84 );
	}

	public static function register_menu() {
		add_submenu_page( Dioprix_Admin_Shell::MENU_SLUG, __( 'Help & Docs', 'dioprix-pricing-rules' ), __( 'Help & Docs', 'dioprix-pricing-rules' ), 'manage_woocommerce', self::PAGE_SLUG, array( __CLASS__, 'render' ) );
	}

	public static function link( $key ) {
		return add_query_arg( array( 'utm_source' => 'free-plugin', 'utm_medium' => 'help' ), self::LINKS[ $key ] );
	}

	private static function admin( $page, $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . $page ) );
	}

	/** Built-in guides: icon, title, steps (plain text), optional link inside the plugin. */
	private static function guides() {
		$rules = Dioprix_Rules_Page::PAGE_SLUG;
		$settings = Dioprix_Settings_Page::PAGE_SLUG;
		return array(
			array(
				'dashicons-flag',
				__( 'Getting started', 'dioprix-pricing-rules' ),
				array(
					__( 'Open Settings → General and switch on the calculation engine. Until then rules are saved but not applied.', 'dioprix-pricing-rules' ),
					__( 'Open Rules, choose a section (Product Rules, Category Rules or Cart Rules) and click "Add rule".', 'dioprix-pricing-rules' ),
					__( 'Enter a name, choose the rule type, the discount and the products or categories, then save.', 'dioprix-pricing-rules' ),
					__( 'Open a product in your store: the old price is crossed out and the new price is shown in the catalog, on the product page and in the cart.', 'dioprix-pricing-rules' ),
				),
				array( __( 'Open settings', 'dioprix-pricing-rules' ), self::admin( $settings, array( 'tab' => 'general' ) ) ),
			),
			array(
				'dashicons-products',
				__( 'Discounts on products and categories', 'dioprix-pricing-rules' ),
				array(
					__( 'Percentage discount: the price is lowered by the percent, for example 10% off.', 'dioprix-pricing-rules' ),
					__( 'Fixed amount: the same amount is taken off every item, for example €5 off each.', 'dioprix-pricing-rules' ),
					__( 'Fixed item price: every matching item costs the amount you enter, for example €19.90.', 'dioprix-pricing-rules' ),
					__( 'In Product Rules you pick products or single variations; in Category Rules the rule covers every product of the chosen categories.', 'dioprix-pricing-rules' ),
					__( 'Use "Exclude products" and "Exclude categories" to leave single items out of a rule.', 'dioprix-pricing-rules' ),
				),
				array( __( 'Create a product rule', 'dioprix-pricing-rules' ), self::admin( $rules, array( 'view' => 'edit', 'tab' => 'product_rules' ) ) ),
			),
			array(
				'dashicons-chart-bar',
				__( 'Quantity discounts', 'dioprix-pricing-rules' ),
				array(
					__( 'Choose the rule type "Quantity discount" and add steps, for example 3 pcs −10%, 5 pcs −15%.', 'dioprix-pricing-rules' ),
					__( 'Only the highest step the customer reaches is applied; the percentages are not added up.', 'dioprix-pricing-rules' ),
					__( 'The quantity is counted per rule: all matching items in the cart together.', 'dioprix-pricing-rules' ),
					__( 'With "Show offers on the product page" switched on, the steps appear in an offer card under the price.', 'dioprix-pricing-rules' ),
				),
				null,
			),
			array(
				'dashicons-cart',
				__( 'Cart discounts', 'dioprix-pricing-rules' ),
				array(
					__( 'In Cart Rules choose a percentage or a fixed amount off the whole cart.', 'dioprix-pricing-rules' ),
					__( 'Set "Subtotal range → Minimum" to give the discount only from a cart amount, for example 10% off from €150.', 'dioprix-pricing-rules' ),
					__( '"Maximum discount" limits a percentage cart discount, for example to at most €30.', 'dioprix-pricing-rules' ),
					__( 'The cart label is the name of the discount line in the cart; the rule name is used when it is empty.', 'dioprix-pricing-rules' ),
				),
				array( __( 'Create a cart rule', 'dioprix-pricing-rules' ), self::admin( $rules, array( 'view' => 'edit', 'tab' => 'cart_rules' ) ) ),
			),
			array(
				'dashicons-calendar-alt',
				__( 'Conditions and dates', 'dioprix-pricing-rules' ),
				array(
					__( 'Quantity range and subtotal range: the rule works only while the matching items are within these limits. 0 means no limit.', 'dioprix-pricing-rules' ),
					__( 'Active dates: the rule starts and stops by itself on these days (store timezone).', 'dioprix-pricing-rules' ),
					__( 'A switched-off rule is kept with all its settings; switch it on again in the rules list.', 'dioprix-pricing-rules' ),
				),
				null,
			),
			array(
				'dashicons-tag',
				__( 'Promo badges and offer cards', 'dioprix-pricing-rules' ),
				array(
					__( 'In a rule open "Promo badge in catalog" and switch on "Show this rule in product catalogs". Leave the text empty for an automatic one, such as −10%.', 'dioprix-pricing-rules' ),
					__( 'The badge position is chosen in Settings → Promo badges.', 'dioprix-pricing-rules' ),
					__( 'The look of the offer card (texts, color, icon, end date) is set in Settings → Product offers.', 'dioprix-pricing-rules' ),
					__( 'To show a card for every product and category rule, switch on the product offer table in Settings → Storefront and compatibility.', 'dioprix-pricing-rules' ),
				),
				array( __( 'Open product offers', 'dioprix-pricing-rules' ), self::admin( $settings, array( 'tab' => 'offers' ) ) ),
			),
			array(
				'dashicons-sort',
				__( 'Several rules at once and coupons', 'dioprix-pricing-rules' ),
				array(
					__( 'Settings → General → Calculation mode: apply all matching rules in order, only the best discount or only the first matching rule.', 'dioprix-pricing-rules' ),
					__( 'The order is set by dragging: sections in Settings → Rule order, rules inside a section in the rules list.', 'dioprix-pricing-rules' ),
					__( '"Stop after this rule is applied" in a rule skips the rules after it.', 'dioprix-pricing-rules' ),
					__( 'Settings → Storefront and compatibility decides whether WooCommerce coupons are combined with the rules or switch them off.', 'dioprix-pricing-rules' ),
				),
				null,
			),
			array(
				'dashicons-database-export',
				__( 'Export, import and moving to Pro', 'dioprix-pricing-rules' ),
				array(
					__( 'Tools → Export rules downloads all rules as a JSON file.', 'dioprix-pricing-rules' ),
					__( 'Tools → Import rules adds the rules of a file; imported rules are disabled so you can check them first.', 'dioprix-pricing-rules' ),
					__( 'When you move to Pro, your rules and settings stay as they are.', 'dioprix-pricing-rules' ),
					__( 'A rule marked "Pro" in the list uses features of the Pro edition and is not applied in the Free edition.', 'dioprix-pricing-rules' ),
				),
				array( __( 'Open tools', 'dioprix-pricing-rules' ), self::admin( Dioprix_Tools_Page::PAGE_SLUG ) ),
			),
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$guides = self::guides();
		$pro_features = array(
			__( '"Buy N, get M" and every N-th item at a discount', 'dioprix-pricing-rules' ),
			__( 'Bonus products and gifts to choose, with a progress bar', 'dioprix-pricing-rules' ),
			__( 'Cart amount tiers and a minimum order amount', 'dioprix-pricing-rules' ),
			__( 'Discounts by tags, attributes, weekdays, time and customer groups', 'dioprix-pricing-rules' ),
			__( 'Announcement bar, countdown and more badge styles', 'dioprix-pricing-rules' ),
			__( 'Analytics: revenue, discounts, orders and top products', 'dioprix-pricing-rules' ),
		);
		$quick = array(
			array( 'dashicons-book', __( 'Documentation', 'dioprix-pricing-rules' ), self::link( 'docs' ) ),
			array( 'dashicons-welcome-write-blog', __( 'Blog', 'dioprix-pricing-rules' ), self::link( 'blog' ) ),
			array( 'dashicons-update', __( 'Changelog', 'dioprix-pricing-rules' ), self::link( 'changelog' ) ),
			array( 'dashicons-lightbulb', __( 'Request a feature', 'dioprix-pricing-rules' ), self::link( 'feature' ) ),
			array( 'dashicons-warning', __( 'Report a bug', 'dioprix-pricing-rules' ), self::link( 'bug' ) ),
		);
		// WordPress.org links appear once the plugin is approved there, together with the review banner.
		if ( DIOPRIX_REVIEW_NOTICE ) {
			$quick[] = array( 'dashicons-star-filled', __( 'Rate the plugin on WordPress.org', 'dioprix-pricing-rules' ), self::LINKS['review'] );
		}
		$check = '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		?>
		<div class="wrap dioprix-admin--modern dioprix-help">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Help & Docs', 'dioprix-pricing-rules' ); ?></h1>
			<section class="dioprix-help-hero">
				<div>
					<span class="dioprix-help-hero__eyebrow"><?php esc_html_e( 'Help center', 'dioprix-pricing-rules' ); ?></span>
					<h2><?php esc_html_e( 'How can we', 'dioprix-pricing-rules' ); ?> <span><?php esc_html_e( 'help you?', 'dioprix-pricing-rules' ); ?></span></h2>
					<p><?php esc_html_e( 'Short guides for every part of the plugin, and where to ask when something is not clear.', 'dioprix-pricing-rules' ); ?></p>
				</div>
				<div class="dioprix-help-hero__links">
					<a class="button button-primary" href="<?php echo esc_url( self::link( 'docs' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-book" aria-hidden="true"></span><?php esc_html_e( 'Full documentation', 'dioprix-pricing-rules' ); ?></a>
					<a class="button" href="#dioprix-help-support"><span class="dashicons dashicons-sos" aria-hidden="true"></span><?php esc_html_e( 'Contact support', 'dioprix-pricing-rules' ); ?></a>
				</div>
			</section>

			<div class="dioprix-help-grid">
				<div class="dioprix-help-main">
					<?php foreach ( $guides as $index => $guide ) : ?>
					<details class="dioprix-editor-card dioprix-help-guide"<?php echo esc_attr( 0 === $index ? ' open' : '' ); ?>>
						<summary><span class="dioprix-help-guide__icon dashicons <?php echo esc_attr( $guide[0] ); ?>" aria-hidden="true"></span><span class="dioprix-help-guide__title"><?php echo esc_html( $guide[1] ); ?></span><span class="dioprix-help-guide__count"><?php echo esc_html( number_format_i18n( count( $guide[2] ) ) ); ?></span><span class="dioprix-collapse__chevron dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary>
						<div class="dioprix-help-guide__body">
							<ol><?php foreach ( $guide[2] as $step ) : ?><li><?php echo esc_html( $step ); ?></li><?php endforeach; ?></ol>
							<?php if ( $guide[3] ) : ?><a class="button" href="<?php echo esc_url( $guide[3][1] ); ?>"><?php echo esc_html( $guide[3][0] ); ?> →</a><?php endif; ?>
						</div>
					</details>
					<?php endforeach; ?>

					<section class="dioprix-editor-card dioprix-help-support" id="dioprix-help-support">
						<div class="dioprix-help-support__intro">
							<span class="dioprix-help-hero__eyebrow"><?php esc_html_e( 'Need help?', 'dioprix-pricing-rules' ); ?></span>
							<h2><?php esc_html_e( 'Contact our support team', 'dioprix-pricing-rules' ); ?></h2>
							<p><?php esc_html_e( 'Tell us your WordPress, WooCommerce and plugin version and what you expected to happen; a screenshot helps a lot.', 'dioprix-pricing-rules' ); ?></p>
						</div>
						<div class="dioprix-help-support__channels">
							<a class="dioprix-help-channel" href="<?php echo esc_url( self::link( 'contact' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><span><strong><?php esc_html_e( 'Write to us', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Contact form on ciertosoft.com', 'dioprix-pricing-rules' ); ?></small></span></a>
							<?php if ( DIOPRIX_REVIEW_NOTICE ) : ?>
								<a class="dioprix-help-channel" href="<?php echo esc_url( self::LINKS['forum'] ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-wordpress" aria-hidden="true"></span><span><strong><?php esc_html_e( 'WordPress.org forum', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Community support and bug reports', 'dioprix-pricing-rules' ); ?></small></span></a>
							<?php endif; ?>
						</div>
					</section>
					<?php echo wp_kses( Dioprix_Upsell::other_plugins(), Dioprix_Kses::allowed() );?>
				</div>

				<aside class="dioprix-help-side">
					<?php if ( ! Dioprix_Extensions::pro_active() ) : ?>
					<section class="dioprix-help-pro">
						<h2><?php esc_html_e( 'Unlock', 'dioprix-pricing-rules' ); ?> <span><?php esc_html_e( 'Dioprix Pro', 'dioprix-pricing-rules' ); ?></span></h2>
						<p><?php esc_html_e( 'More discount types, schedules, customer groups and ways to show your offers.', 'dioprix-pricing-rules' ); ?></p>
						<ul><?php foreach ( $pro_features as $feature ) : ?><li><?php echo wp_kses( $check, Dioprix_Kses::allowed() );?><?php echo esc_html( $feature ); ?></li><?php endforeach; ?></ul>
						<a class="button button-primary dioprix-pro-hero__cta" href="<?php echo esc_url( Dioprix_Upsell::url( 'help-side' ) ); ?>"><?php echo wp_kses( Dioprix_Upsell::LOCK_ICON, Dioprix_Kses::allowed() );?><?php esc_html_e( 'Upgrade to Pro', 'dioprix-pricing-rules' ); ?></a>
					</section>
					<?php endif; ?>
					<section class="dioprix-editor-card dioprix-help-quick">
						<h2><?php esc_html_e( 'Quick links', 'dioprix-pricing-rules' ); ?></h2>
						<ul><?php foreach ( $quick as $item ) : ?><li><a href="<?php echo esc_url( $item[2] ); ?>" target="_blank" rel="noopener"><span class="dashicons <?php echo esc_attr( $item[0] ); ?>" aria-hidden="true"></span><?php echo esc_html( $item[1] ); ?></a></li><?php endforeach; ?></ul>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}
}
