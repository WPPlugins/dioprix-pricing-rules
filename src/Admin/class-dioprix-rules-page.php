<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Rules_Page {
	const PAGE_SLUG = 'dioprix-rules';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 81 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_dioprix_save_rule', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_dioprix_delete_rule', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_dioprix_duplicate_rule', array( __CLASS__, 'handle_duplicate' ) );
		add_action( 'admin_post_dioprix_toggle_rule', array( __CLASS__, 'handle_toggle' ) );
		add_action( 'wp_ajax_dioprix_reorder_rules', array( __CLASS__, 'handle_reorder' ) );
	}

	public static function enqueue_assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		if ( self::PAGE_SLUG !== $page ) return;
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'dioprix-rules-admin', DIOPRIX_URL . 'assets/admin/rules.js', array( 'jquery' ), Dioprix_Bootstrap::asset_version( 'assets/admin/rules.js' ), true );
		wp_localize_script( 'dioprix-rules-admin', 'dioprixRules', array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'dioprix_reorder_rules' ),
			'displayNoBlock'  => __( 'Not used for this rule type: the discount is visible by the crossed-out price.', 'dioprix-pricing-rules' ),
			'savedMessage' => __( 'Rule order saved.', 'dioprix-pricing-rules' ),
			'errorMessage' => __( 'Could not save rule order.', 'dioprix-pricing-rules' ),
			'proLabel'     => __( 'Pro', 'dioprix-pricing-rules' ),
			'proUrl'       => Dioprix_Upsell::learn_url( 'offer-types', 'learn-rule-types' ),
			'proTitle'     => __( 'Available in Dioprix Pro', 'dioprix-pricing-rules' ),
		) );
		wp_enqueue_style( 'dioprix-admin-rules', DIOPRIX_URL . 'assets/admin/rules.css', array(), Dioprix_Bootstrap::asset_version( 'assets/admin/rules.css' ) );
		wp_enqueue_script( 'dioprix-date-picker', DIOPRIX_URL . 'assets/admin/date-picker.js', array(), Dioprix_Bootstrap::asset_version( 'assets/admin/date-picker.js' ), true );
		wp_localize_script( 'dioprix-date-picker', 'dioprixPicker', array(
			'chooseDate' => __( 'Choose a date', 'dioprix-pricing-rules' ),
			'chooseTime' => __( 'Any time', 'dioprix-pricing-rules' ),
			'today'      => __( 'Today', 'dioprix-pricing-rules' ),
			'clear'      => __( 'Clear', 'dioprix-pricing-rules' ),
			'done'       => __( 'Done', 'dioprix-pricing-rules' ),
			'prev'       => __( 'Previous month', 'dioprix-pricing-rules' ),
			'next'       => __( 'Next month', 'dioprix-pricing-rules' ),
		) );
	}

	public static function register_menu() {
		add_submenu_page(
			Dioprix_Admin_Shell::MENU_SLUG,
			__( 'Rules', 'dioprix-pricing-rules' ),
			__( 'Rules', 'dioprix-pricing-rules' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	private static function page_url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
	}

	const TAB_ICONS = array(
		'product_rules' => '<path d="M20.5 7.8 12 3.2 3.5 7.8v8.4l8.5 4.6 8.5-4.6V7.8Z"/><path d="m3.5 7.8 8.5 4.6 8.5-4.6M12 12.4v8.4"/>',
		'bonus_rules' => '<rect x="3.5" y="8.5" width="17" height="4" rx="0.45"/><path d="M5 12.5v7.4a.6.6 0 0 0 .6.6h12.8a.6.6 0 0 0 .6-.6v-7.4M12 8.5v12"/><path d="M12 8.5C11 6 9.3 4.8 7.8 5.4c-1.2.5-1.1 2.4.4 2.8.8.3 2.3.3 3.8.3Zm0 0c1-2.5 2.7-3.7 4.2-3.1 1.2.5 1.1 2.4-.4 2.8-.8.3-2.3.3-3.8.3Z"/>',
		'tag_bonus_rules' => '<path transform=" matrix(-1 0 0 1 24 0)" d="M3.7 3H11.6Q12 3 12.3 3.3L20.7 11.7Q21 12 20.7 12.3L12.3 20.7Q12 21 11.7 20.7L3.3 12.3Q3 12 3 11.6V3.7Q3 3 3.7 3Z"/><circle cx="18.1" cy="5.9" r="1.2"/><path d="M9.6 10.6h6.2M9.2 13.8h6.2M11.9 8.6l-1 7.2M15.1 8.6l-1 7.2"/>',
		'attribute_rules' => '<path d="M3.5 6h10M18 6h2.5M3.5 12h4M12 12h8.5M3.5 18h12M20 18h.5"/><circle cx="15.8" cy="6" r="2"/><circle cx="9.8" cy="12" r="2"/><circle cx="17.8" cy="18" r="2"/>',
		'cart_rules' => '<path d="M3 4h2.2l2.2 10.6a.8.8 0 0 0 .8.7h9a.8.8 0 0 0 .8-.6L20.6 8H5.9"/><circle cx="9.5" cy="19.6" r="1.4"/><circle cx="16.8" cy="19.6" r="1.4"/>',
		'category_rules' => '<rect x="3" y="3" width="8" height="8" rx="0.6"/><rect x="13" y="3" width="8" height="8" rx="0.6"/><rect x="3" y="13" width="8" height="8" rx="0.6"/><circle cx="17" cy="17" r="4"/>',
	);

	private static function tabs() {
		return array(
			'product_rules' => __( 'Product Rules', 'dioprix-pricing-rules' ),
			'category_rules' => __( 'Category Rules', 'dioprix-pricing-rules' ),
			'bonus_rules' => __( 'Bonus Rules', 'dioprix-pricing-rules' ),
			'attribute_rules' => __( 'Discounts by attributes', 'dioprix-pricing-rules' ),
			'tag_bonus_rules' => __( 'Discounts by tags', 'dioprix-pricing-rules' ),
			'cart_rules' => __( 'Cart Rules', 'dioprix-pricing-rules' ),
		);
	}

	private static function current_tab() {
		$tab = isset( $_REQUEST['tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['tab'] ) ) : 'product_rules'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		if ( 'bogo_tag_rules' === $tab ) $tab = 'tag_bonus_rules';
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'product_rules';
	}

	private static function is_pro_tab( $tab ) {
		// A section of the Pro edition stays a locked tab until an add-on provides it.
		return in_array( $tab, Dioprix_Upsell::PRO_SECTIONS, true ) && ! in_array( $tab, Dioprix_Extensions::sections(), true );
	}

	private static function render_tabs( $active_tab ) {
		echo '<nav class="dioprix-navigation" aria-label="' . esc_attr__( 'Rule sections', 'dioprix-pricing-rules' ) . '">';
		foreach ( self::tabs() as $tab => $label ) {
			$icon = isset( self::TAB_ICONS[ $tab ] ) ? '<svg class="dioprix-navigation__ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . self::TAB_ICONS[ $tab ] . '</svg>' : '';
			// The icon markup is a fixed constant of this class.
			$classes = trim( ( $tab === $active_tab ? 'is-current' : '' ) . ( self::is_pro_tab( $tab ) ? ' is-pro' : '' ) );
			$badge = self::is_pro_tab( $tab ) ? Dioprix_Upsell::badge() : '';
			printf( '<a class="%1$s" href="%2$s">%3$s<span>%4$s</span>%5$s</a>', esc_attr( $classes ), esc_url( self::page_url( array( 'tab' => $tab ) ) ), wp_kses( $icon, Dioprix_Kses::allowed() ), esc_html( $label ), wp_kses( $badge, Dioprix_Kses::allowed() ) );
		}
		echo '</nav>';
	}

	private static function rule_matches_tab( $rule, $tab ) {
		return Dioprix_Rule_Store::section_for_rule( $rule->ID ) === $tab;
	}


	private static function scope_label( $scope ) {
		$labels = array( 'cart' => __( 'Cart', 'dioprix-pricing-rules' ), 'products' => __( 'Products', 'dioprix-pricing-rules' ), 'categories' => __( 'Categories', 'dioprix-pricing-rules' ), 'tags' => __( 'Product tags', 'dioprix-pricing-rules' ), 'attributes' => __( 'Product attributes', 'dioprix-pricing-rules' ) );
		return isset( $labels[ $scope ] ) ? $labels[ $scope ] : $scope;
	}

	/** Discount of the bonus items of a Pro rule ("Buy X, get Y" or bonus product), 100 = free. Used for its label only. */
	private static function bonus_percent( $rule_id ) {
		$key = 'free_gift' === Dioprix_Rule_Store::meta( $rule_id, 'discount_type', '' ) ? 'gift_percent' : 'bogo_percent';
		$value = (float) Dioprix_Rule_Store::meta( $rule_id, $key, 100 );
		return $value > 0 && $value < 100 ? $value : 100.0;
	}

	/** Every N-th item of a Pro "Every N-th item" rule. Used for its label only. */
	private static function nth( $rule_id ) {
		return max( 2, min( 20, absint( Dioprix_Rule_Store::meta( $rule_id, 'second_item_nth', 2 ) ) ) );
	}

	private static function discount_label( $rule_id ) {
		$type = Dioprix_Rule_Store::meta( $rule_id, 'discount_type', 'percentage' );
		if ( 'bogo' === $type && self::bonus_percent( $rule_id ) < 100 ) {
			/* translators: %1$d: quantity to buy, %2$d: bonus quantity, %3$s: discount percent. */
			return sprintf( __( 'Buy %1$d, get %2$d at −%3$s%%', 'dioprix-pricing-rules' ), max( 1, (int) Dioprix_Rule_Store::meta( $rule_id, 'buy_quantity', 1 ) ), max( 1, (int) Dioprix_Rule_Store::meta( $rule_id, 'free_quantity', 1 ) ), wc_format_localized_decimal( self::bonus_percent( $rule_id ) ) );
		}
		/* translators: %1$d: quantity to buy, %2$d: free quantity. */
		if ( 'bogo' === $type ) return sprintf( __( 'Buy %1$d, get %2$d free', 'dioprix-pricing-rules' ), max( 1, (int) Dioprix_Rule_Store::meta( $rule_id, 'buy_quantity', 1 ) ), max( 1, (int) Dioprix_Rule_Store::meta( $rule_id, 'free_quantity', 1 ) ) );
		/* translators: %1$d: every N-th item, %2$s: discount percent. */
		if ( 'second_item_discount' === $type && 2 !== self::nth( $rule_id ) ) return sprintf( __( 'Every %1$d-th item: %2$s%% off', 'dioprix-pricing-rules' ), self::nth( $rule_id ), wc_format_localized_decimal( Dioprix_Rule_Store::meta( $rule_id, 'amount', 0 ) ) );
		/* translators: %s are substituted with the corresponding discount or rule values. */
		if ( 'second_item_discount' === $type ) return sprintf( __( 'Every second item: %s%% off', 'dioprix-pricing-rules' ), wc_format_localized_decimal( Dioprix_Rule_Store::meta( $rule_id, 'amount', 0 ) ) );
		/* translators: %s: discount percent. */
		if ( 'free_gift' === $type && self::bonus_percent( $rule_id ) < 100 ) return sprintf( __( 'Bonus product −%s%%', 'dioprix-pricing-rules' ), wc_format_localized_decimal( self::bonus_percent( $rule_id ) ) );
		if ( 'free_gift' === $type ) return __( 'Bonus product', 'dioprix-pricing-rules' );
		/* translators: %s are substituted with the corresponding discount or rule values. */
		if ( 'minimum_order' === $type ) return sprintf( __( 'Minimum order: %s', 'dioprix-pricing-rules' ), wc_price( Dioprix_Rule_Store::meta( $rule_id, 'min_subtotal', 0 ) ) );
		if ( 'quantity_tier' === $type ) return __( 'Quantity discount', 'dioprix-pricing-rules' );
		if ( 'cart_amount_tier' === $type ) return __( 'Cart amount tiers', 'dioprix-pricing-rules' );
		$amount = Dioprix_Rule_Store::meta( $rule_id, 'amount', '0' );
		/* translators: %s are substituted with the corresponding discount or rule values. */
		if ( 'percentage' === $type ) return sprintf( __( '%s%% off', 'dioprix-pricing-rules' ), $amount );
		/* translators: %s are substituted with the corresponding discount or rule values. */
		if ( 'fixed_price' === $type ) return sprintf( __( 'Fixed price: %s', 'dioprix-pricing-rules' ), wc_price( $amount ) );
		/* translators: %s are substituted with the corresponding discount or rule values. */
		return sprintf( __( '%s off', 'dioprix-pricing-rules' ), wc_price( $amount ) );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'dioprix-pricing-rules' ) );
		}
		$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		if ( 'edit' === ( isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '' ) || $rule_id ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
			if ( self::is_pro_tab( self::current_tab() ) && ! $rule_id ) {
				self::render_pro_tab();
				return;
			}
			self::render_form( $rule_id );
			return;
		}
		if ( self::is_pro_tab( self::current_tab() ) ) {
			self::render_pro_tab();
			return;
		}
		self::render_list();
	}

	/** A rule section of the Pro edition: what it does and where to get it. */
	private static function render_pro_tab() {
		$tab = self::current_tab();
		$texts = array(
			'bonus_rules'     => array( 'dashicons-awards', __( 'Give a free product for selected items or when the cart reaches an amount. A progress bar in the cart shows how much is left to the gift.', 'dioprix-pricing-rules' ) ),
			'tag_bonus_rules' => array( 'dashicons-tag', __( 'Run discounts and "Buy N, get M free" offers for every product with the selected tags.', 'dioprix-pricing-rules' ) ),
			'attribute_rules' => array( 'dashicons-filter', __( 'Discount products and variations by attribute values, for example every red item or every size XL.', 'dioprix-pricing-rules' ) ),
		);
		?>
		<div class="wrap dioprix-admin dioprix-admin--modern">
			<h1 class="screen-reader-text"><?php echo esc_html( self::tabs()[ $tab ] ); ?></h1>
			<section class="dioprix-hero">
				<div><span class="dioprix-eyebrow">Dioprix</span><h1><?php echo esc_html( self::tabs()[ $tab ] ); ?></h1><p><?php esc_html_e( 'Create and manage WooCommerce pricing rules from one place.', 'dioprix-pricing-rules' ); ?></p></div>
			</section>
			<?php self::render_tabs( $tab ); ?>
			<?php echo wp_kses( Dioprix_Upsell::card( self::tabs()[ $tab ], $texts[ $tab ][1], $texts[ $tab ][0], $tab ), Dioprix_Kses::allowed() );?>
		</div>
		<?php
	}

	private static function render_list() {
		$tab = self::current_tab();
		$rules = array_values( array_filter( Dioprix_Rule_Store::all(), function ( $rule ) use ( $tab ) { return self::rule_matches_tab( $rule, $tab ); } ) );
		$rules_per_page = max( 5, min( 100, absint( get_option( 'dlv_sdr_rules_per_page_9a7c', 20 ) ) ) );
		$current_page = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		$total_rules = count( $rules );
		$total_pages = max( 1, (int) ceil( $total_rules / $rules_per_page ) );
		$current_page = min( $current_page, $total_pages );
		$rules = array_slice( $rules, ( $current_page - 1 ) * $rules_per_page, $rules_per_page );
		$toast_message = '';
		if ( isset( $_GET['updated'] ) ) $toast_message = __( 'Rule saved.', 'dioprix-pricing-rules' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		elseif ( isset( $_GET['deleted'] ) ) $toast_message = __( 'Rule deleted.', 'dioprix-pricing-rules' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		elseif ( isset( $_GET['duplicated'] ) ) $toast_message = __( 'Rule duplicated as disabled.', 'dioprix-pricing-rules' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		elseif ( isset( $_GET['toggled'] ) ) $toast_message = __( 'Rule status changed.', 'dioprix-pricing-rules' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		?>
		<div class="wrap dioprix-admin dioprix-admin--modern">
			<h1 class="screen-reader-text"><?php echo esc_html( self::tabs()[ $tab ] ); ?></h1>
			<section class="dioprix-hero">
				<div><span class="dioprix-eyebrow">Dioprix</span><h1><?php echo esc_html( self::tabs()[ $tab ] ); ?></h1><p><?php esc_html_e( 'Create and manage WooCommerce pricing rules from one place.', 'dioprix-pricing-rules' ); ?></p></div>
				<div class="dioprix-hero__side"><span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span><strong><?php echo esc_html( count( $rules ) ); ?></strong><span><?php esc_html_e( 'rules in this section', 'dioprix-pricing-rules' ); ?></span></div>
				<a class="button button-primary" href="<?php echo esc_url( self::page_url( array( 'view' => 'edit', 'tab' => $tab ) ) ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'Add rule', 'dioprix-pricing-rules' ); ?></a>
			</section>
			<?php self::render_tabs( $tab ); ?>
			<?php if ( $toast_message ) : ?><div class="dioprix-toast-signal" data-message="<?php echo esc_attr( $toast_message ); ?>" hidden></div><?php endif; ?>
			<section class="dioprix-directory">
				<div class="dioprix-section-heading"><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Rule directory', 'dioprix-pricing-rules' ); ?></span><h2><?php echo esc_html( self::tabs()[ $tab ] ); ?></h2></div></div>
			<table class="wp-list-table widefat fixed striped dioprix-table">
				<thead><tr><th><span class="screen-reader-text"><?php esc_html_e( 'Order', 'dioprix-pricing-rules' ); ?></span></th><th><?php esc_html_e( 'Name', 'dioprix-pricing-rules' ); ?></th><th><?php esc_html_e( 'Scope', 'dioprix-pricing-rules' ); ?></th><th><?php esc_html_e( 'Discount', 'dioprix-pricing-rules' ); ?></th><th><?php esc_html_e( 'Status', 'dioprix-pricing-rules' ); ?></th><th><?php esc_html_e( 'Actions', 'dioprix-pricing-rules' ); ?></th></tr></thead>
				<tbody class="dioprix-sortable-rules" data-tab="<?php echo esc_attr( $tab ); ?>">
				<?php if ( ! $rules ) : ?><tr><td colspan="6"><?php esc_html_e( 'No rules yet.', 'dioprix-pricing-rules' ); ?></td></tr><?php endif; ?>
				<?php foreach ( $rules as $rule ) :
					$edit_url = self::page_url( array( 'view' => 'edit', 'rule_id' => $rule->ID, 'tab' => $tab ) );
					$warnings = Dioprix_Rule_Validator::warnings( $rule->ID );
					/* translators: %d are substituted with the corresponding discount or rule values. */
					$warning_message = 1 === count( $warnings ) ? $warnings[0] : sprintf( _n( '%d configuration warning', '%d configuration warnings', count( $warnings ), 'dioprix-pricing-rules' ), count( $warnings ) );
					$delete_url = wp_nonce_url( admin_url( 'admin-post.php?action=dioprix_delete_rule&rule_id=' . $rule->ID . '&tab=' . $tab ), 'dioprix_delete_rule_' . $rule->ID );
					$duplicate_url = wp_nonce_url( admin_url( 'admin-post.php?action=dioprix_duplicate_rule&rule_id=' . $rule->ID . '&tab=' . $tab ), 'dioprix_duplicate_rule_' . $rule->ID );
					$toggle_url = wp_nonce_url( admin_url( 'admin-post.php?action=dioprix_toggle_rule&rule_id=' . $rule->ID . '&tab=' . $tab ), 'dioprix_toggle_rule_' . $rule->ID );
					?>
					<tr data-rule-id="<?php echo esc_attr( $rule->ID ); ?>">
						<td><button class="dioprix-rule-grip" type="button" draggable="true" title="<?php echo esc_attr__( 'Drag to reorder', 'dioprix-pricing-rules' ); ?>" aria-label="<?php echo esc_attr__( 'Drag to reorder', 'dioprix-pricing-rules' ); ?>"></button></td>
						<td><strong><a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $rule->post_title ); ?></a></strong><?php if ( ! Dioprix_Extensions::can_apply_rule( $rule->ID ) ) echo wp_kses( ' ' . Dioprix_Upsell::badge(), Dioprix_Kses::allowed() );?><?php if ( $warnings ) : ?><p class="description" style="color:#b32d2e"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <?php echo esc_html( $warning_message ); ?></p><?php endif; ?></td>
						<td><?php echo esc_html( self::scope_label( Dioprix_Rule_Store::meta( $rule->ID, 'scope', 'cart' ) ) ); ?></td>
						<td><span class="dioprix-type-cell"><span class="dioprix-type-ico" data-type="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule->ID, 'discount_type', 'percentage' ) ); ?>" aria-hidden="true"></span><span><?php echo wp_kses_post( self::discount_label( $rule->ID ) ); ?></span></span></td>
						<td><span class="dioprix-status <?php echo 'publish' === $rule->post_status ? 'is-active' : 'is-disabled'; ?>"><?php echo 'publish' === $rule->post_status ? esc_html__( 'Enabled', 'dioprix-pricing-rules' ) : esc_html__( 'Disabled', 'dioprix-pricing-rules' ); ?></span></td>
						<td><div class="dioprix-actions">
							<a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>" title="<?php echo esc_attr__( 'Edit', 'dioprix-pricing-rules' ); ?>" aria-label="<?php echo esc_attr__( 'Edit', 'dioprix-pricing-rules' ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Edit', 'dioprix-pricing-rules' ); ?></span></a>
							<a class="button button-small" href="<?php echo esc_url( $duplicate_url ); ?>" title="<?php echo esc_attr__( 'Duplicate', 'dioprix-pricing-rules' ); ?>" aria-label="<?php echo esc_attr__( 'Duplicate', 'dioprix-pricing-rules' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Duplicate', 'dioprix-pricing-rules' ); ?></span></a>
							<?php $toggle_label = 'publish' === $rule->post_status ? __( 'Disable', 'dioprix-pricing-rules' ) : __( 'Enable', 'dioprix-pricing-rules' ); ?>
							<a class="button button-small dioprix-toggle-action" href="<?php echo esc_url( $toggle_url ); ?>" title="<?php echo esc_attr( $toggle_label ); ?>" aria-label="<?php echo esc_attr( $toggle_label ); ?>"><span class="dashicons <?php echo 'publish' === $rule->post_status ? 'dashicons-controls-pause' : 'dashicons-controls-play'; ?>" aria-hidden="true"></span><span class="screen-reader-text"><?php echo esc_html( $toggle_label ); ?></span></a>
							<a class="button button-small dioprix-delete-action" href="<?php echo esc_url( $delete_url ); ?>" title="<?php echo esc_attr__( 'Delete', 'dioprix-pricing-rules' ); ?>" aria-label="<?php echo esc_attr__( 'Delete', 'dioprix-pricing-rules' ); ?>" data-confirm="<?php echo esc_attr__( 'Delete this rule?', 'dioprix-pricing-rules' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Delete', 'dioprix-pricing-rules' ); ?></span></a>
						</div></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $total_pages > 1 ) : ?><div class="dioprix-pagination"><?php echo wp_kses_post( paginate_links( array( 'base' => admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=' . $tab . '&paged=%#%' ), 'format' => '', 'current' => $current_page, 'total' => $total_pages, 'prev_text' => '&lsaquo;', 'next_text' => '&rsaquo;' ) ) ); ?></div><?php endif; ?>
			</section>
			<?php echo wp_kses( Dioprix_Upsell::banner( 'rules', true ), Dioprix_Kses::allowed() );?>
		</div>
		<?php
	}

	private static function render_form( $rule_id ) {
		$tab = self::current_tab();
		$rule = $rule_id ? Dioprix_Rule_Store::get( $rule_id ) : null;
		if ( $rule_id && ! $rule ) {
			wp_die( esc_html__( 'Rule not found.', 'dioprix-pricing-rules' ) );
		}
		if ( self::is_pro_tab( $tab ) ) $tab = 'product_rules';
		$name = $rule ? $rule->post_title : '';
		$selected_products = (array) Dioprix_Rule_Store::meta( $rule_id, 'product_ids', array() );
		$selected_categories = (array) Dioprix_Rule_Store::meta( $rule_id, 'category_ids', array() );
		$excluded_products = (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_product_ids', array() );
		$excluded_categories = (array) Dioprix_Rule_Store::meta( $rule_id, 'excluded_category_ids', array() );
		$quantity_tiers = self::normalize_quantity_tiers_meta( Dioprix_Rule_Store::meta( $rule_id, 'quantity_tiers', array() ) );
		if ( ! $quantity_tiers ) $quantity_tiers = array( array( 'quantity' => 3, 'discount' => 10 ) );
		$product_categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		if ( is_wp_error( $product_categories ) ) $product_categories = array();
		$is_cart = 'cart_rules' === $tab;
		$section_scopes = Dioprix_Extensions::section_scopes();
		$scope = $section_scopes[ $tab ] ?? 'products';
		$allowed_types = Dioprix_Extensions::rule_types( $scope );
		$current_type = Dioprix_Rule_Store::meta( $rule_id, 'discount_type', 'percentage' );
		if ( ! in_array( $current_type, $allowed_types, true ) ) $current_type = 'percentage';
		// Free types first, then the Pro types of this section as locked tiles.
		$type_options = $is_cart
			? array( 'percentage' => __( 'Percentage discount', 'dioprix-pricing-rules' ), 'fixed' => __( 'Fixed amount', 'dioprix-pricing-rules' ) )
			: array( 'percentage' => __( 'Percentage discount', 'dioprix-pricing-rules' ), 'quantity_tier' => __( 'Quantity discount', 'dioprix-pricing-rules' ), 'fixed' => __( 'Fixed amount', 'dioprix-pricing-rules' ), 'fixed_price' => __( 'Fixed item price', 'dioprix-pricing-rules' ) );
		$pro_type_options = $is_cart
			? array( 'cart_amount_tier' => __( 'Cart amount tiers', 'dioprix-pricing-rules' ), 'minimum_order' => __( 'Minimum order', 'dioprix-pricing-rules' ) )
			: array( 'bogo' => __( 'Buy X, get Y', 'dioprix-pricing-rules' ), 'second_item_discount' => __( 'Every N-th item with discount', 'dioprix-pricing-rules' ) );
		// Types provided by an add-on become ordinary choices; the rest of the Pro types stay locked (hidden while Pro is active).
		$type_options = (array) apply_filters( 'dioprix_rule_type_labels', $type_options + $pro_type_options, $scope );
		$pro_type_options = Dioprix_Extensions::pro_active() ? array() : array_diff_key( $pro_type_options, array_flip( $allowed_types ) );
		$type_options = array_intersect_key( $type_options, array_flip( $allowed_types ) );
		?>
		<div class="wrap dioprix-admin dioprix-admin--modern">
			<h1 class="screen-reader-text"><?php echo $rule ? esc_html__( 'Edit discount rule', 'dioprix-pricing-rules' ) : esc_html__( 'Add discount rule', 'dioprix-pricing-rules' ); ?></h1>
			<section class="dioprix-hero dioprix-hero--editor"><div><span class="dioprix-eyebrow">Dioprix</span><h1><?php echo $rule ? esc_html__( 'Edit discount rule', 'dioprix-pricing-rules' ) : esc_html__( 'Add discount rule', 'dioprix-pricing-rules' ); ?></h1><p><?php esc_html_e( 'Configure the discount, eligibility conditions, and schedule.', 'dioprix-pricing-rules' ); ?></p></div><span class="dashicons dashicons-edit-page" aria-hidden="true"></span></section>
			<?php self::render_tabs( $tab ); ?>
			<section class="dioprix-editor-card">
			<?php if ( $rule ) : $rule_warnings = Dioprix_Rule_Validator::warnings( $rule_id ); if ( $rule_warnings ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Rule diagnostics', 'dioprix-pricing-rules' ); ?></strong></p><ul style="list-style:disc;padding-left:20px"><?php foreach ( $rule_warnings as $warning ) : ?><li><?php echo esc_html( $warning ); ?></li><?php endforeach; ?></ul></div>
			<?php endif; endif; ?>
			<?php if ( 'yes' !== get_option( 'dlv_sdr_engine_enabled_9a7c', 'no' ) ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'The calculation engine is disabled.', 'dioprix-pricing-rules' ); ?></strong> <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Dioprix_Settings_Page::PAGE_SLUG ) ); ?>"><?php esc_html_e( 'Open settings', 'dioprix-pricing-rules' ); ?></a></p></div>
			<?php else : ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'The calculation engine is enabled. Active rules are applied to matching carts.', 'dioprix-pricing-rules' ); ?></p></div>
			<?php endif; ?>
			<form class="dioprix-rule-form" data-required-name="<?php echo esc_attr__( 'Rule name is required.', 'dioprix-pricing-rules' ); ?>" data-required-discount="<?php echo esc_attr__( 'Discount amount is required.', 'dioprix-pricing-rules' ); ?>" data-fixed-scope="true" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
				<input type="hidden" name="action" value="dioprix_save_rule">
				<input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule_id ); ?>">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
				<?php wp_nonce_field( 'dioprix_save_rule', 'dioprix_nonce' ); ?>
				<?php if ( $rule && ! in_array( Dioprix_Rule_Store::meta( $rule_id, 'discount_type', 'percentage' ), $allowed_types, true ) ) : ?>
				<div class="notice notice-warning inline"><p><?php /* translators: %s: rule type, for example "Buy X, get Y free". */ echo esc_html( sprintf( __( 'The rule type "%s" is part of the Pro edition. The rule stays saved as it is; if you save it here, it becomes a rule of the type chosen below.', 'dioprix-pricing-rules' ), wp_strip_all_tags( self::discount_label( $rule_id ) ) ) ); ?></p></div>
				<?php endif; ?>
				<?php if ( $rule && ! Dioprix_Extensions::pro_active() && Dioprix_Upsell::has_pro_conditions( $rule_id ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'This rule is limited by weekdays, time, customer groups or purchase history, which are part of the Pro edition. The Free edition does not apply it, so that it never reaches customers it was not meant for.', 'dioprix-pricing-rules' ); ?></p><p><label><input type="checkbox" name="clear_pro_conditions" value="1"> <?php esc_html_e( 'Remove these limits when saving and apply the rule to all customers', 'dioprix-pricing-rules' ); ?></label></p></div>
				<?php endif; ?>
				<section class="dioprix-rule-primary">
				<table class="form-table"><tbody>
				<tr><th><label for="dlv_sdr_name"><?php esc_html_e( 'Name', 'dioprix-pricing-rules' ); ?></label></th><td><input type="text" class="regular-text" id="dlv_sdr_name" name="name" required value="<?php echo esc_attr( $name ); ?>"></td></tr>
				<tr hidden><td colspan="2"><input id="dlv_sdr_scope" name="scope" type="hidden" value="<?php echo esc_attr( $scope ); ?>"></td></tr>
				<tr><th><label for="dlv_sdr_type"><?php esc_html_e( 'Rule type', 'dioprix-pricing-rules' ); ?></label></th><td><select id="dlv_sdr_type" name="discount_type"><?php foreach ( $type_options as $type_value => $type_label ) : ?><option value="<?php echo esc_attr( $type_value ); ?>" <?php selected( $current_type, $type_value ); ?>><?php echo esc_html( $type_label ); ?></option><?php endforeach; ?><?php foreach ( $pro_type_options as $type_value => $type_label ) : ?><option value="<?php echo esc_attr( $type_value ); ?>" disabled data-pro="1"><?php echo esc_html( $type_label ); ?></option><?php endforeach; ?></select></td></tr>
				<tr class="dioprix-row-amount"><th><label for="dlv_sdr_amount"><?php esc_html_e( 'Amount', 'dioprix-pricing-rules' ); ?></label></th><td><input id="dlv_sdr_amount" name="amount" type="number" min="0" step="0.01" required value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'amount', '10' ) ); ?>"></td></tr>
				<?php if ( ! $is_cart ) : ?>
				<tr class="dioprix-row-quantity-tiers"><th><?php esc_html_e( 'Quantity tiers', 'dioprix-pricing-rules' ); ?></th><td><div class="dioprix-tier-editor" id="dlv_sdr_tier_editor"><div class="dioprix-tier-editor__head"><span><?php esc_html_e( 'Quantity from', 'dioprix-pricing-rules' ); ?></span><span><?php esc_html_e( 'Discount percentage', 'dioprix-pricing-rules' ); ?></span><span></span></div><div class="dioprix-tier-editor__rows"><?php foreach ( $quantity_tiers as $tier ) : ?><div class="dioprix-tier-row"><input name="quantity_tier_quantity[]" type="number" min="1" step="1" value="<?php echo esc_attr( absint( $tier['quantity'] ?? 0 ) ); ?>" aria-label="<?php echo esc_attr__( 'Quantity from', 'dioprix-pricing-rules' ); ?>"><input name="quantity_tier_discount[]" type="number" min="0.01" max="100" step="0.01" value="<?php echo esc_attr( wc_format_localized_decimal( $tier['discount'] ?? 0 ) ); ?>" aria-label="<?php echo esc_attr__( 'Discount percentage', 'dioprix-pricing-rules' ); ?>"><button class="button dioprix-tier-remove" type="button" aria-label="<?php echo esc_attr__( 'Delete tier', 'dioprix-pricing-rules' ); ?>"><span class="dashicons dashicons-trash"></span></button></div><?php endforeach; ?></div><button class="button dioprix-tier-add" type="button"><span class="dioprix-tier-add__icon" aria-hidden="true">+</span><?php esc_html_e( 'Add tier', 'dioprix-pricing-rules' ); ?></button></div><p class="description"><?php esc_html_e( 'Only the highest reached tier is applied; percentages are not combined.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				<?php endif; ?>
				<?php if ( $is_cart ) : ?>
				<tr class="dioprix-row-max-discount"><th><label for="dlv_sdr_max_discount"><?php esc_html_e( 'Maximum discount', 'dioprix-pricing-rules' ); ?></label></th><td><input id="dlv_sdr_max_discount" name="max_discount" type="number" min="0" step="0.01" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'max_discount', '0' ) ); ?>"><p class="description"><?php esc_html_e( 'Use 0 for no limit.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				<?php endif; ?>
				<?php if ( 'products' === $scope ) : ?>
				<tr class="dioprix-row-products"><th><label for="dlv_sdr_products"><?php esc_html_e( 'Products', 'dioprix-pricing-rules' ); ?></label></th><td><select class="wc-product-search" multiple style="width:50%" id="dlv_sdr_products" name="product_ids[]" data-placeholder="<?php echo esc_attr__( 'Search for products…', 'dioprix-pricing-rules' ); ?>" data-action="woocommerce_json_search_products_and_variations"><?php foreach ( $selected_products as $product_id ) : $selected_product = wc_get_product( $product_id ); if ( $selected_product ) : ?><option value="<?php echo esc_attr( $product_id ); ?>" selected><?php echo esc_html( wp_strip_all_tags( $selected_product->get_formatted_name() ) ); ?></option><?php endif; endforeach; ?></select></td></tr>
				<?php elseif ( 'categories' === $scope ) : ?>
				<tr class="dioprix-row-categories"><th><label for="dlv_sdr_categories"><?php esc_html_e( 'Categories', 'dioprix-pricing-rules' ); ?></label></th><td><select class="wc-enhanced-select" multiple style="width:50%" id="dlv_sdr_categories" name="category_ids[]" data-placeholder="<?php echo esc_attr__( 'Select categories…', 'dioprix-pricing-rules' ); ?>"><?php foreach ( $product_categories as $category ) : ?><option value="<?php echo esc_attr( $category->term_id ); ?>" <?php echo in_array( $category->term_id, array_map( 'absint', $selected_categories ), true ) ? 'selected' : ''; ?>><?php echo esc_html( $category->name ); ?></option><?php endforeach; ?></select></td></tr>
				<?php endif; ?>
				<tr><th><label for="dlv_sdr_excluded_products"><?php esc_html_e( 'Exclude products', 'dioprix-pricing-rules' ); ?></label></th><td><select class="wc-product-search" multiple style="width:50%" id="dlv_sdr_excluded_products" name="excluded_product_ids[]" data-placeholder="<?php echo esc_attr__( 'Search for products to exclude…', 'dioprix-pricing-rules' ); ?>" data-action="woocommerce_json_search_products_and_variations"><?php foreach ( $excluded_products as $product_id ) : $excluded_product = wc_get_product( $product_id ); if ( $excluded_product ) : ?><option value="<?php echo esc_attr( $product_id ); ?>" selected><?php echo esc_html( wp_strip_all_tags( $excluded_product->get_formatted_name() ) ); ?></option><?php endif; endforeach; ?></select></td></tr>
				<tr><th><label for="dlv_sdr_excluded_categories"><?php esc_html_e( 'Exclude categories', 'dioprix-pricing-rules' ); ?></label></th><td><select class="wc-enhanced-select" multiple style="width:50%" id="dlv_sdr_excluded_categories" name="excluded_category_ids[]" data-placeholder="<?php echo esc_attr__( 'Select categories to exclude…', 'dioprix-pricing-rules' ); ?>"><?php foreach ( $product_categories as $category ) : ?><option value="<?php echo esc_attr( $category->term_id ); ?>" <?php echo in_array( $category->term_id, array_map( 'absint', $excluded_categories ), true ) ? 'selected' : ''; ?>><?php echo esc_html( $category->name ); ?></option><?php endforeach; ?></select></td></tr>
				<?php if ( ! $is_cart ) : ?>
				<tr class="dioprix-row-standard-condition"><th><?php esc_html_e( 'Quantity range', 'dioprix-pricing-rules' ); ?></th><td><label><?php esc_html_e( 'Minimum', 'dioprix-pricing-rules' ); ?> <input name="min_quantity" type="number" min="0" step="1" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'min_quantity', '0' ) ); ?>"></label>&nbsp;&nbsp;<label><?php esc_html_e( 'Maximum', 'dioprix-pricing-rules' ); ?> <input name="max_quantity" type="number" min="0" step="1" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'max_quantity', '0' ) ); ?>"></label><p class="description"><?php esc_html_e( 'Use 0 for no limit.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				<?php endif; ?>
				<tr class="dioprix-row-standard-condition"><th><?php esc_html_e( 'Subtotal range', 'dioprix-pricing-rules' ); ?></th><td><label><?php esc_html_e( 'Minimum', 'dioprix-pricing-rules' ); ?> <input name="min_subtotal" type="number" min="0" step="0.01" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'min_subtotal', '0' ) ); ?>"></label>&nbsp;&nbsp;<label><?php esc_html_e( 'Maximum', 'dioprix-pricing-rules' ); ?> <input name="max_subtotal" type="number" min="0" step="0.01" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'max_subtotal', '0' ) ); ?>"></label><p class="description"><?php esc_html_e( 'Use 0 for no limit.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				<?php do_action( 'dioprix_rule_form_fields', $rule_id, $scope ); ?>
				</tbody></table>
				<?php if ( ! $is_cart ) : ?>
				<table class="form-table dioprix-tier-label-table"><tbody>
				<tr class="dioprix-row-quantity-tiers"><th><?php esc_html_e( 'Product page', 'dioprix-pricing-rules' ); ?></th><td><label class="dioprix-inline-check"><input name="quantity_tier_product_page_enabled" type="checkbox" value="1" <?php checked( Dioprix_Rule_Store::meta( $rule_id, 'quantity_tier_product_page_enabled', '1' ), '1' ); ?>> <?php esc_html_e( 'Show offers on the product page', 'dioprix-pricing-rules' ); ?></label></td></tr>
				<tr class="dioprix-row-quantity-tiers"><th><label for="dlv_sdr_quantity_tier_left_text"><?php esc_html_e( 'Quantity text', 'dioprix-pricing-rules' ); ?></label></th><td><input type="text" class="regular-text" id="dlv_sdr_quantity_tier_left_text" name="quantity_tier_left_text" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'quantity_tier_left_text' ) ); ?>" placeholder="<?php echo esc_attr__( 'Buy {quantity} units', 'dioprix-pricing-rules' ); ?>"><p class="description"><?php esc_html_e( 'For example: Buy {quantity} packages.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				<tr class="dioprix-row-quantity-tiers"><th><label for="dlv_sdr_quantity_tier_right_text"><?php esc_html_e( 'Discount text', 'dioprix-pricing-rules' ); ?></label></th><td><input type="text" class="regular-text" id="dlv_sdr_quantity_tier_right_text" name="quantity_tier_right_text" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'quantity_tier_right_text' ) ); ?>" placeholder="<?php echo esc_attr__( '{discount}% off', 'dioprix-pricing-rules' ); ?>"><p class="description"><?php esc_html_e( 'For example: Save {discount}%.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				</tbody></table>
				<?php endif; ?>
				</section>
				<?php
				// "Display on the site": every way this rule is shown. The badge and block switches mirror the fields of their own sections below.
				$display_cards = array();
				if ( ! $is_cart ) {
					$display_cards['badge'] = array(
						'title'  => __( 'Promo badge', 'dioprix-pricing-rules' ),
						'text'   => __( 'A label on the product image in the catalog and on the product page.', 'dioprix-pricing-rules' ),
						'proxy'  => 'promo_badge_enabled',
						'target' => '.dioprix-promo-badge-settings',
						'types'  => 'percentage,fixed,fixed_price,quantity_tier',
					);
					$display_cards['block'] = array(
						'title'  => __( 'Offer block', 'dioprix-pricing-rules' ),
						'text'   => __( 'A card with the discount steps under the product description.', 'dioprix-pricing-rules' ),
						'proxy'  => 'quantity_tier_product_page_enabled',
						'target' => '',
						'types'  => 'quantity_tier',
					);
				}
				$display_cards['bar'] = array(
					'title' => __( 'Announcement bar', 'dioprix-pricing-rules' ),
					'text'  => __( 'A line at the top of the site while the promotion is active.', 'dioprix-pricing-rules' ),
					'pro'   => true,
				);
				if ( ! $is_cart ) {
					$display_cards['timer'] = array(
						'title' => __( 'Countdown', 'dioprix-pricing-rules' ),
						'text'  => __( 'Time left until the end date, on the product page.', 'dioprix-pricing-rules' ),
						'pro'   => true,
					);
				}
				$display_cards = (array) apply_filters( 'dioprix_rule_display_cards', $display_cards, $rule_id, $scope );
				if ( Dioprix_Extensions::pro_active() ) $display_cards = array_filter( $display_cards, function ( $card ) { return empty( $card['pro'] ); } );
				?>
				<details class="dioprix-bonus-extra dioprix-display-panel">
					<summary><span class="dashicons dashicons-visibility" aria-hidden="true"></span><span><strong><?php esc_html_e( 'Display on the site', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Where customers see this rule. Colors and texts of the blocks are set in Settings → Product offers.', 'dioprix-pricing-rules' ); ?></small></span></summary>
					<div class="dioprix-display-panel__cards">
					<?php foreach ( $display_cards as $card_key => $card ) : ?>
						<div class="dioprix-display-card<?php echo empty( $card['pro'] ) ? '' : ' is-pro'; ?>" data-card="<?php echo esc_attr( $card_key ); ?>" data-types="<?php echo esc_attr( $card['types'] ?? '' ); ?>">
							<div class="dioprix-display-card__preview dioprix-display-card__preview--<?php echo esc_attr( $card_key ); ?>" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
							<div class="dioprix-display-card__body"><strong><?php echo esc_html( $card['title'] ); ?><?php if ( ! empty( $card['pro'] ) ) echo wp_kses( ' ' . Dioprix_Upsell::badge(), Dioprix_Kses::allowed() );?></strong><small><?php echo esc_html( $card['text'] ); ?></small><em class="dioprix-display-card__note" hidden></em></div>
							<div class="dioprix-display-card__actions">
								<?php if ( ! empty( $card['pro'] ) ) : ?>
								<a class="button dioprix-display-card__edit" href="<?php echo esc_url( Dioprix_Upsell::learn_url( 'display', 'learn-display' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'dioprix-pricing-rules' ); ?></a>
								<?php else : ?>
								<label class="dioprix-switch"><input type="checkbox" data-proxy="<?php echo esc_attr( $card['proxy'] ); ?>" aria-label="<?php echo esc_attr( $card['title'] ); ?>"><span aria-hidden="true"></span></label>
								<button type="button" class="button dioprix-display-card__edit" data-target="<?php echo esc_attr( $card['target'] ); ?>"><?php esc_html_e( 'Set up', 'dioprix-pricing-rules' ); ?></button>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
					</div>
				</details>
				<?php if ( ! $is_cart ) : ?>
				<details class="dioprix-bonus-extra dioprix-promo-badge-settings"><summary><span class="dashicons dashicons-tag" aria-hidden="true"></span><span><strong><?php esc_html_e( 'Promo badge in catalog', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Show a compact promotion marker on product images in shop and category grids.', 'dioprix-pricing-rules' ); ?></small></span></summary><div class="dioprix-bonus-extra__body"><table class="form-table"><tbody>
				<tr><th><?php esc_html_e( 'Promo badge', 'dioprix-pricing-rules' ); ?></th><td><label class="dioprix-inline-check"><input name="promo_badge_enabled" type="checkbox" value="1" <?php checked( Dioprix_Rule_Store::meta( $rule_id, 'promo_badge_enabled', '0' ), '1' ); ?>> <?php esc_html_e( 'Show this rule in product catalogs', 'dioprix-pricing-rules' ); ?></label></td></tr>
				<tr><th><label for="dlv_sdr_promo_badge_text"><?php esc_html_e( 'Badge text', 'dioprix-pricing-rules' ); ?></label></th><td><input type="text" class="regular-text" id="dlv_sdr_promo_badge_text" name="promo_badge_text" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'promo_badge_text' ) ); ?>" placeholder="<?php echo esc_attr__( 'Automatic text', 'dioprix-pricing-rules' ); ?>"><p class="description"><?php esc_html_e( 'Optional. Variables: {discount}, {max_discount}. Leave empty for automatic text.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				</tbody></table></div></details>
				<?php endif; ?>
				<details class="dioprix-bonus-extra"><summary><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span><span><strong><?php esc_html_e( 'Schedule and audience', 'dioprix-pricing-rules' ); ?></strong><small><?php esc_html_e( 'Optionally limit this rule by dates.', 'dioprix-pricing-rules' ); ?></small></span></summary><div class="dioprix-bonus-extra__body"><table class="form-table"><tbody>
				<tr><th><?php esc_html_e( 'Active dates', 'dioprix-pricing-rules' ); ?></th><td><label><?php esc_html_e( 'From', 'dioprix-pricing-rules' ); ?> <input name="start_date" type="date" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'start_date' ) ); ?>"></label>&nbsp;&nbsp;<label><?php esc_html_e( 'Until', 'dioprix-pricing-rules' ); ?> <input name="end_date" type="date" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'end_date' ) ); ?>"></label></td></tr>
				<?php
				if ( has_action( 'dioprix_rule_form_conditions' ) ) :
					do_action( 'dioprix_rule_form_conditions', $rule_id, $scope );
				elseif ( ! Dioprix_Extensions::pro_active() ) :
				echo wp_kses( Dioprix_Upsell::row( __( 'Active weekdays', 'dioprix-pricing-rules' ), __( 'Run the rule only on selected days, for example every weekend.', 'dioprix-pricing-rules' ) ), Dioprix_Kses::allowed() );
				echo wp_kses( Dioprix_Upsell::row( __( 'Active time', 'dioprix-pricing-rules' ), __( 'Run the rule only at selected hours, for example a happy hour from 18:00 to 20:00.', 'dioprix-pricing-rules' ) ), Dioprix_Kses::allowed() );
				echo wp_kses( Dioprix_Upsell::row( __( 'Customers', 'dioprix-pricing-rules' ), __( 'Limit the rule to guests, registered customers or user roles, for example wholesale customers.', 'dioprix-pricing-rules' ) ), Dioprix_Kses::allowed() );
				echo wp_kses( Dioprix_Upsell::row( __( 'Purchase history', 'dioprix-pricing-rules' ), __( 'Only for the first order, for returning customers or after a number of orders or amount spent.', 'dioprix-pricing-rules' ) ), Dioprix_Kses::allowed() );
				endif;
				?>
				<tr><th><label for="dlv_sdr_label"><?php esc_html_e( 'Cart label', 'dioprix-pricing-rules' ); ?></label></th><td><input type="text" class="regular-text" id="dlv_sdr_label" name="cart_label" value="<?php echo esc_attr( Dioprix_Rule_Store::meta( $rule_id, 'cart_label' ) ); ?>"><p class="description"><?php esc_html_e( 'Optional. The rule name is used when empty.', 'dioprix-pricing-rules' ); ?></p></td></tr>
				</tbody></table></div></details><section class="dioprix-rule-primary dioprix-rule-primary--continuation"><table class="form-table"><tbody>
				<tr><th><?php esc_html_e( 'Rule combination', 'dioprix-pricing-rules' ); ?></th><td><label><input name="stop_processing" type="checkbox" value="1" <?php checked( Dioprix_Rule_Store::meta( $rule_id, 'stop_processing', '0' ), '1' ); ?>> <?php esc_html_e( 'Stop after this rule is applied', 'dioprix-pricing-rules' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Status', 'dioprix-pricing-rules' ); ?></th><td><label><input name="enabled" type="checkbox" value="1" <?php checked( ! $rule || 'publish' === $rule->post_status ); ?>> <?php esc_html_e( 'Enabled', 'dioprix-pricing-rules' ); ?></label></td></tr>
				</tbody></table>
				</section>
				<div class="dioprix-form-actions"><button type="submit" name="submit" class="button button-primary dioprix-loading-button"><?php esc_html_e( 'Save rule', 'dioprix-pricing-rules' ); ?></button><a class="button" href="<?php echo esc_url( self::page_url( array( 'tab' => $tab ) ) ); ?>"><?php esc_html_e( 'Cancel', 'dioprix-pricing-rules' ); ?></a></div>
			</form>
			</section>
		</div>
		<?php
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		check_admin_referer( 'dioprix_save_rule', 'dioprix_nonce' );
		$rule_id = isset( $_POST['rule_id'] ) ? absint( $_POST['rule_id'] ) : 0;
		$existing_rule = $rule_id ? Dioprix_Rule_Store::get( $rule_id ) : null;
		if ( $rule_id && ! $existing_rule ) wp_die( esc_html__( 'Rule not found.', 'dioprix-pricing-rules' ) );
		$form_tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		$fixed_scopes = Dioprix_Extensions::section_scopes();
		$scope = in_array( $form_tab, Dioprix_Extensions::sections(), true ) && isset( $fixed_scopes[ $form_tab ] ) ? $fixed_scopes[ $form_tab ] : 'products';
		$type  = isset( $_POST['discount_type'] ) ? sanitize_key( wp_unslash( $_POST['discount_type'] ) ) : 'percentage';
		if ( ! in_array( $type, Dioprix_Extensions::rule_types( $scope ), true ) ) $type = 'percentage';
		$is_cart = 'cart' === $scope;
		$data = array(
			'name'          => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'enabled'       => isset( $_POST['enabled'] ),
			'scope'         => $scope,
			'discount_type' => $type,
			'amount'        => 'quantity_tier' === $type ? '0' : ( isset( $_POST['amount'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['amount'] ) ) ) : '0' ),
			'max_discount'  => $is_cart && isset( $_POST['max_discount'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['max_discount'] ) ) ) : '0',
			'quantity_tiers' => 'quantity_tier' === $type ? self::sanitize_quantity_tiers( ( isset( $_POST['quantity_tier_quantity'] ) ? map_deep( wp_unslash( $_POST['quantity_tier_quantity'] ), 'sanitize_text_field' ) : array() ), ( isset( $_POST['quantity_tier_discount'] ) ? map_deep( wp_unslash( $_POST['quantity_tier_discount'] ), 'sanitize_text_field' ) : array() ) ) : array(),
			'quantity_tier_product_page_enabled' => isset( $_POST['quantity_tier_product_page_enabled'] ) ? '1' : '0',
			'quantity_tier_left_text' => isset( $_POST['quantity_tier_left_text'] ) ? sanitize_text_field( wp_unslash( $_POST['quantity_tier_left_text'] ) ) : '',
			'quantity_tier_right_text' => isset( $_POST['quantity_tier_right_text'] ) ? sanitize_text_field( wp_unslash( $_POST['quantity_tier_right_text'] ) ) : '',
			'priority'      => $existing_rule ? (int) $existing_rule->menu_order : self::next_rule_order(),
			'product_ids'   => 'products' === $scope && isset( $_POST['product_ids'] ) ? self::sanitize_ids( map_deep( wp_unslash( $_POST['product_ids'] ), 'sanitize_text_field' ) ) : array(),
			'category_ids'  => 'categories' === $scope && isset( $_POST['category_ids'] ) ? self::sanitize_ids( map_deep( wp_unslash( $_POST['category_ids'] ), 'sanitize_text_field' ) ) : array(),
			'excluded_product_ids' => isset( $_POST['excluded_product_ids'] ) ? self::sanitize_ids( map_deep( wp_unslash( $_POST['excluded_product_ids'] ), 'sanitize_text_field' ) ) : array(),
			'excluded_category_ids' => isset( $_POST['excluded_category_ids'] ) ? self::sanitize_ids( map_deep( wp_unslash( $_POST['excluded_category_ids'] ), 'sanitize_text_field' ) ) : array(),
			'min_quantity'  => ! $is_cart && 'quantity_tier' !== $type && isset( $_POST['min_quantity'] ) ? absint( $_POST['min_quantity'] ) : 0,
			'max_quantity'  => ! $is_cart && 'quantity_tier' !== $type && isset( $_POST['max_quantity'] ) ? absint( $_POST['max_quantity'] ) : 0,
			'min_subtotal'  => 'quantity_tier' !== $type && isset( $_POST['min_subtotal'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['min_subtotal'] ) ) ) : '0',
			'max_subtotal'  => 'quantity_tier' !== $type && isset( $_POST['max_subtotal'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['max_subtotal'] ) ) ) : '0',
			'start_date'    => ( isset( $_POST['start_date'] ) ? self::sanitize_date( sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) ) : '' ),
			'end_date'      => ( isset( $_POST['end_date'] ) ? self::sanitize_date( sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) ) : '' ),
			'cart_label'    => isset( $_POST['cart_label'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_label'] ) ) : '',
			'stop_processing' => isset( $_POST['stop_processing'] ) ? '1' : '0',
			'promo_badge_enabled' => ! $is_cart && isset( $_POST['promo_badge_enabled'] ) ? '1' : '0',
			'promo_badge_text' => isset( $_POST['promo_badge_text'] ) ? sanitize_text_field( wp_unslash( $_POST['promo_badge_text'] ) ) : '',
		);
		if ( '' === $data['name'] ) wp_die( esc_html__( 'Rule name is required.', 'dioprix-pricing-rules' ) );
		if ( 'quantity_tier' === $data['discount_type'] && ! $data['quantity_tiers'] ) wp_die( esc_html__( 'Add at least one quantity tier.', 'dioprix-pricing-rules' ) );
		/** Add-ons add the values of their own fields; they read and sanitize their own $_POST fields. */
		$data = (array) apply_filters( 'dioprix_rule_save_data', $data, $rule_id, $scope );
		$keys = Dioprix_Extensions::meta_keys();
		if ( isset( $_POST['clear_pro_conditions'] ) ) {
			$data['weekdays'] = array();
			$data['start_time'] = '';
			$data['end_time'] = '';
			$data['user_roles'] = array();
			$data['customer_history'] = '';
			$data['min_orders'] = 0;
			$data['min_spent'] = 0;
			$data['registered_within_days'] = 0;
			$keys = array_merge( $keys, array( 'weekdays', 'start_time', 'end_time', 'user_roles', 'customer_history', 'min_orders', 'min_spent', 'registered_within_days' ) );
		}
		$result = Dioprix_Rule_Store::save( $rule_id, $data, $keys );
		if ( is_wp_error( $result ) ) wp_die( esc_html( $result->get_error_message() ) );
		do_action( 'dioprix_rule_saved', (int) $result, $data );
		wp_safe_redirect( self::page_url( array( 'updated' => '1', 'tab' => Dioprix_Rule_Store::section_for_rule( (int) $result ) ) ) );
		exit;
	}

	private static function sanitize_ids( $value ) {
		$values = is_array( $value ) ? $value : preg_split( '/\s*,\s*/', (string) $value );
		return array_values( array_filter( array_unique( array_map( 'absint', $values ) ) ) );
	}

	private static function sanitize_quantity_tiers( $quantities, $discounts ) {
		$quantities = (array) wp_unslash( $quantities );
		$discounts = (array) wp_unslash( $discounts );
		$tiers = array();
		foreach ( $quantities as $index => $quantity_value ) {
			$quantity = absint( $quantity_value );
			$discount = isset( $discounts[ $index ] ) ? (float) wc_format_decimal( $discounts[ $index ] ) : 0;
			if ( $quantity < 1 || $discount <= 0 ) continue;
			$tiers[ $quantity ] = array( 'quantity' => $quantity, 'discount' => min( 100, $discount ) );
		}
		ksort( $tiers, SORT_NUMERIC );
		return array_values( $tiers );
	}

	private static function normalize_quantity_tiers_meta( $tiers ) {
		$normalized = array();
		foreach ( (array) $tiers as $tier ) {
			if ( is_object( $tier ) ) $tier = (array) $tier;
			if ( is_array( $tier ) ) $normalized[] = $tier;
		}
		return $normalized;
	}

	private static function next_rule_order() {
		$highest_order = 0;
		foreach ( Dioprix_Rule_Store::all() as $rule ) {
			$highest_order = max( $highest_order, (int) $rule->menu_order );
		}
		return $highest_order + 10;
	}

	private static function sanitize_date( $value ) {
		$value = sanitize_text_field( $value );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0;
		check_admin_referer( 'dioprix_delete_rule_' . $rule_id );
		Dioprix_Rule_Store::delete( $rule_id );
		wp_safe_redirect( self::page_url( array( 'deleted' => '1', 'tab' => self::current_tab() ) ) );
		exit;
	}

	public static function handle_duplicate() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0;
		check_admin_referer( 'dioprix_duplicate_rule_' . $rule_id );
		$rule = Dioprix_Rule_Store::get( $rule_id );
		if ( ! $rule ) wp_die( esc_html__( 'Rule not found.', 'dioprix-pricing-rules' ) );
		/* translators: %s are substituted with the corresponding discount or rule values. */
		$new_id = wp_insert_post( array( 'post_type' => Dioprix_Rule_Store::POST_TYPE, 'post_status' => 'draft', 'post_title' => sprintf( __( '%s (copy)', 'dioprix-pricing-rules' ), $rule->post_title ), 'menu_order' => self::next_rule_order() ), true );
		if ( is_wp_error( $new_id ) ) wp_die( esc_html( $new_id->get_error_message() ) );
		foreach ( get_post_meta( $rule_id ) as $meta_key => $values ) {
			if ( 0 !== strpos( $meta_key, '_dlv_sdr_' ) || ! isset( $values[0] ) ) continue;
			update_post_meta( $new_id, $meta_key, maybe_unserialize( $values[0] ) );
		}
		wp_safe_redirect( self::page_url( array( 'duplicated' => '1', 'tab' => self::current_tab() ) ) );
		exit;
	}

	public static function handle_toggle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0;
		check_admin_referer( 'dioprix_toggle_rule_' . $rule_id );
		$rule = Dioprix_Rule_Store::get( $rule_id );
		if ( ! $rule ) wp_die( esc_html__( 'Rule not found.', 'dioprix-pricing-rules' ) );
		$status = 'publish' === $rule->post_status ? 'draft' : 'publish';
		wp_update_post( array( 'ID' => $rule_id, 'post_status' => $status ) );
		// The rules list switches the status in place (no page reload, the page does not jump).
		if ( isset( $_GET['ajax'] ) ) {
			wp_send_json_success( array(
				'enabled' => 'publish' === $status,
				'label'   => 'publish' === $status ? __( 'Enabled', 'dioprix-pricing-rules' ) : __( 'Disabled', 'dioprix-pricing-rules' ),
				'action'  => 'publish' === $status ? __( 'Disable', 'dioprix-pricing-rules' ) : __( 'Enable', 'dioprix-pricing-rules' ),
				'message' => __( 'Rule status changed.', 'dioprix-pricing-rules' ),
			) );
		}
		wp_safe_redirect( self::page_url( array( 'toggled' => '1', 'tab' => self::current_tab() ) ) );
		exit;
	}

	public static function handle_reorder() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dioprix-pricing-rules' ) ), 403 );
		}
		check_ajax_referer( 'dioprix_reorder_rules', 'nonce' );

		$tab = self::current_tab();
		$submitted_ids = ( isset( $_POST['rule_ids'] ) ? self::sanitize_ids( map_deep( wp_unslash( $_POST['rule_ids'] ), 'sanitize_text_field' ) ) : array() );
		if ( ! $submitted_ids ) {
			wp_send_json_error( array( 'message' => __( 'Could not save rule order.', 'dioprix-pricing-rules' ) ), 400 );
		}

		$section_rules = array_values( array_filter( Dioprix_Rule_Store::all(), function ( $rule ) use ( $tab ) {
			return self::rule_matches_tab( $rule, $tab );
		} ) );
		$section_ids = array_map( function ( $rule ) { return (int) $rule->ID; }, $section_rules );
		if ( array_diff( $submitted_ids, $section_ids ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not save rule order.', 'dioprix-pricing-rules' ) ), 400 );
		}

		$submitted_lookup = array_fill_keys( $submitted_ids, true );
		$replacement_index = 0;
		foreach ( $section_ids as $index => $section_id ) {
			if ( isset( $submitted_lookup[ $section_id ] ) ) {
				$section_ids[ $index ] = $submitted_ids[ $replacement_index++ ];
			}
		}

		foreach ( $section_ids as $index => $section_id ) {
			$result = wp_update_post( array( 'ID' => $section_id, 'menu_order' => ( $index + 1 ) * 10 ), true );
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => __( 'Could not save rule order.', 'dioprix-pricing-rules' ) ), 500 );
			}
		}

		wp_send_json_success( array( 'message' => __( 'Rule order saved.', 'dioprix-pricing-rules' ) ) );
	}
}
