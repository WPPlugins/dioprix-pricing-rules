<?php
defined( 'ABSPATH' ) || exit;

final class Dioprix_Tools_Page {
	/** Export file format, shared with Dioprix Pro. */
	const FORMAT = 'dioprix-pricing-rules/v1';

	const PAGE_SLUG = 'dioprix-tools';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 83 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_dioprix_export_rules', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_dioprix_import_rules', array( __CLASS__, 'import' ) );
	}

	public static function enqueue_assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		if ( self::PAGE_SLUG !== $page ) return;
		wp_enqueue_style( 'dioprix-admin-rules', DIOPRIX_URL . 'assets/admin/rules.css', array(), Dioprix_Bootstrap::asset_version( 'assets/admin/rules.css' ) );
	}

	public static function register_menu() {
		add_submenu_page( Dioprix_Admin_Shell::MENU_SLUG, __( 'Tools', 'dioprix-pricing-rules' ), __( 'Tools', 'dioprix-pricing-rules' ), 'manage_woocommerce', self::PAGE_SLUG, array( __CLASS__, 'render' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=dioprix_export_rules' ), 'dioprix_export_rules' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only redirect notices; the import action verifies its own nonce.
		$imported_count = isset( $_GET['imported'] ) ? absint( wp_unslash( $_GET['imported'] ) ) : null;
		$import_error = isset( $_GET['import_error'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap dioprix-admin--modern dioprix-tools">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Tools', 'dioprix-pricing-rules' ); ?></h1>
			<section class="dioprix-hero dioprix-hero--editor"><div><span class="dioprix-eyebrow">Dioprix</span><h1><?php esc_html_e( 'Tools', 'dioprix-pricing-rules' ); ?></h1><p><?php esc_html_e( 'Back up your discount rules or move them safely between stores.', 'dioprix-pricing-rules' ); ?></p></div><span class="dashicons dashicons-admin-tools" aria-hidden="true"></span></section>
			<?php if ( null !== $imported_count ) : ?><div class="notice notice-success is-dismissible"><p><?php /* translators: %d: number of rules imported in disabled state. */ echo esc_html( sprintf( __( '%d rules imported as disabled.', 'dioprix-pricing-rules' ), $imported_count ) ); ?></p></div><?php endif; ?>
			<?php if ( $import_error ) : ?><div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The rules file could not be imported. Check its format and try again.', 'dioprix-pricing-rules' ); ?></p></div><?php endif; ?>
			<?php
			$ico = function ( $inner ) { return '<span class="dioprix-tool-card__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">' . $inner . '</svg></span>'; };
			$tray = '<path d="M4.5 15.5v3a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-3"/>';
			?>
			<div class="dioprix-tools-grid dioprix-tools-grid--three">
				<section class="dioprix-editor-card dioprix-tool-card">
					<div class="dioprix-tool-card__head"><?php echo wp_kses( $ico( '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/>' . $tray ), Dioprix_Kses::allowed() );?><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Backup', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Export rules', 'dioprix-pricing-rules' ); ?></h2></div></div>
					<p><?php esc_html_e( 'All rules and conditions in one JSON file. It can also be imported into Pro.', 'dioprix-pricing-rules' ); ?></p>
					<div class="dioprix-tool-card__actions"><a class="button button-primary" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Download JSON', 'dioprix-pricing-rules' ); ?></a></div>
				</section>
				<section class="dioprix-editor-card dioprix-tool-card">
					<div class="dioprix-tool-card__head"><?php echo wp_kses( $ico( '<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/>' . $tray ), Dioprix_Kses::allowed() );?><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Restore', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Import rules', 'dioprix-pricing-rules' ); ?></h2></div></div>
					<p><?php esc_html_e( 'Rules are added disabled so you can review them.', 'dioprix-pricing-rules' ); ?></p>
					<form class="dioprix-tool-card__actions" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="dioprix_import_rules"><?php wp_nonce_field( 'dioprix_import_rules' ); ?>
						<label class="dioprix-file-pick"><input type="file" name="rules_file" accept="application/json,.json" required><span class="dioprix-file-pick__btn"><?php esc_html_e( 'Choose file', 'dioprix-pricing-rules' ); ?></span><span class="dioprix-file-pick__name" data-empty="<?php esc_attr_e( 'No file chosen', 'dioprix-pricing-rules' ); ?>"><?php esc_html_e( 'No file chosen', 'dioprix-pricing-rules' ); ?></span></label>
						<button type="submit" name="submit" class="button button-secondary dioprix-loading-button"><?php esc_html_e( 'Import JSON', 'dioprix-pricing-rules' ); ?></button>
					</form>
				</section>
				<?php if ( ! Dioprix_Extensions::pro_active() ) : ?>
				<section class="dioprix-editor-card dioprix-tool-card is-pro">
					<div class="dioprix-tool-card__head"><?php echo wp_kses( $ico( '<path d="M3.5 20.5h17"/><rect x="5" y="12.5" width="3.4" height="5.5" rx=".6"/><rect x="10.3" y="8.5" width="3.4" height="9.5" rx=".6"/><rect x="15.6" y="4.5" width="3.4" height="13.5" rx=".6"/>' ), Dioprix_Kses::allowed() );?><div><span class="dioprix-eyebrow"><?php esc_html_e( 'Statistics', 'dioprix-pricing-rules' ); ?></span><h2><?php esc_html_e( 'Analytics', 'dioprix-pricing-rules' ); ?> <?php echo wp_kses( Dioprix_Upsell::badge(), Dioprix_Kses::allowed() );?></h2></div></div>
					<p><?php esc_html_e( 'Revenue with discounts, orders and the return on every rule, with a chart and top products.', 'dioprix-pricing-rules' ); ?></p>
					<div class="dioprix-tool-card__actions"><a class="button" href="<?php echo esc_url( Dioprix_Upsell::learn_url( 'analytics', 'learn-analytics' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'dioprix-pricing-rules' ); ?></a></div>
				</section>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	public static function export() {
		self::authorize( 'dioprix_export_rules' );
		$rules = array();
		foreach ( Dioprix_Rule_Store::all() as $rule ) {
			$data = array( 'name' => $rule->post_title, 'enabled' => 'publish' === $rule->post_status, 'priority' => (int) $rule->menu_order );
			foreach ( Dioprix_Rule_Store::ALL_META_KEYS as $key ) $data[ $key ] = Dioprix_Rule_Store::meta( $rule->ID, $key, self::default_value( $key ) );
			$rules[] = $data;
		}
		$payload = array( 'format' => self::FORMAT, 'plugin_version' => DIOPRIX_VERSION, 'exported_at' => current_time( 'c' ), 'rules' => $rules );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="dioprix-pricing-rules-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	public static function import() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		check_admin_referer( 'dioprix_import_rules' );
		// The PHP upload metadata must be validated field by field, not unslashed as a whole.
		$upload = isset( $_FILES['rules_file'] ) && is_array( $_FILES['rules_file'] ) ? $_FILES['rules_file'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated immediately below.
		$file = array(
			'error' => isset( $upload['error'] ) ? absint( $upload['error'] ) : UPLOAD_ERR_NO_FILE,
			'size' => isset( $upload['size'] ) ? absint( $upload['size'] ) : 0,
			'tmp_name' => isset( $upload['tmp_name'] ) && is_string( $upload['tmp_name'] ) ? sanitize_text_field( $upload['tmp_name'] ) : '',
		); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary upload path checked by is_uploaded_file().
		if ( ! $file || ! isset( $file['error'], $file['size'], $file['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || (int) $file['size'] <= 0 || (int) $file['size'] > 2097152 ) self::redirect_error();
		$tmp_name = sanitize_text_field( $file['tmp_name'] );
		if ( ! is_uploaded_file( $tmp_name ) ) self::redirect_error();
		$payload = json_decode( file_get_contents( $tmp_name ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local uploaded file verified by is_uploaded_file().
		if ( ! is_array( $payload ) || self::FORMAT !== ( $payload['format'] ?? '' ) || ! isset( $payload['rules'] ) || ! is_array( $payload['rules'] ) ) self::redirect_error();
		$count = 0;
		foreach ( array_slice( $payload['rules'], 0, 1000 ) as $raw_rule ) {
			if ( ! is_array( $raw_rule ) ) continue;
			// Every field is kept, also those of the Pro edition; rules the Free edition cannot run stay inactive.
			$result = Dioprix_Rule_Store::save( 0, self::sanitize_rule( $raw_rule ), Dioprix_Rule_Store::ALL_META_KEYS );
			if ( ! is_wp_error( $result ) ) $count++;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&imported=' . $count ) );
		exit;
	}

	private static function sanitize_rule( $raw ) {
		$scope = sanitize_key( $raw['scope'] ?? 'cart' );
		$type = sanitize_key( $raw['discount_type'] ?? 'percentage' );
		$data = array(
			'name' => sanitize_text_field( $raw['name'] ?? __( 'Imported rule', 'dioprix-pricing-rules' ) ), 'enabled' => false, 'priority' => absint( $raw['priority'] ?? 10 ),
			'scope' => in_array( $scope, array( 'cart', 'products', 'categories', 'tags', 'attributes' ), true ) ? $scope : 'cart',
			'discount_type' => in_array( $type, array( 'percentage', 'quantity_tier', 'cart_amount_tier', 'fixed', 'fixed_price', 'bogo', 'second_item_discount', 'free_gift', 'minimum_order' ), true ) ? $type : 'percentage',
			'amount' => wc_format_decimal( $raw['amount'] ?? 0 ), 'cart_label' => sanitize_text_field( $raw['cart_label'] ?? '' ),
			'max_discount' => wc_format_decimal( $raw['max_discount'] ?? 0 ),
			'stop_processing' => ! empty( $raw['stop_processing'] ) ? '1' : '0', 'buy_quantity' => max( 1, absint( $raw['buy_quantity'] ?? 1 ) ), 'free_quantity' => max( 1, absint( $raw['free_quantity'] ?? 1 ) ),
		);
		foreach ( array( 'product_ids', 'category_ids', 'tag_ids', 'attribute_term_ids', 'excluded_product_ids', 'excluded_category_ids', 'gift_choices' ) as $key ) $data[ $key ] = array_values( array_filter( array_unique( array_map( 'absint', (array) ( $raw[ $key ] ?? array() ) ) ) ) );
		foreach ( array( 'min_quantity', 'max_quantity' ) as $key ) $data[ $key ] = absint( $raw[ $key ] ?? 0 );
		foreach ( array( 'min_subtotal', 'max_subtotal' ) as $key ) $data[ $key ] = wc_format_decimal( $raw[ $key ] ?? 0 );
		foreach ( array( 'start_date', 'end_date' ) as $key ) { $value = sanitize_text_field( $raw[ $key ] ?? '' ); $data[ $key ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : ''; }
		foreach ( array( 'start_time', 'end_time' ) as $key ) { $value = sanitize_text_field( $raw[ $key ] ?? '' ); $data[ $key ] = preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value ) ? $value : ''; }
		$data['weekdays'] = array_values( array_intersect( array_unique( array_map( 'absint', (array) ( $raw['weekdays'] ?? array() ) ) ), range( 1, 7 ) ) );
		$valid_roles = array_merge( array( 'guest', 'registered' ), array_keys( wp_roles()->roles ) );
		$data['user_roles'] = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $raw['user_roles'] ?? array() ) ), $valid_roles ) );
		$data['customer_history'] = in_array( $raw['customer_history'] ?? '', array( 'first', 'returning' ), true ) ? $raw['customer_history'] : '';
		$data['min_orders'] = 'first' === $data['customer_history'] ? 0 : absint( $raw['min_orders'] ?? 0 );
		$data['min_spent'] = 'first' === $data['customer_history'] ? 0 : max( 0, (float) wc_format_decimal( $raw['min_spent'] ?? 0 ) );
		$data['registered_within_days'] = absint( $raw['registered_within_days'] ?? 0 );
		$data['popup_enabled'] = ! empty( $raw['popup_enabled'] ) ? '1' : '0';
		$data['popup_title'] = sanitize_text_field( $raw['popup_title'] ?? '' );
		$data['popup_text'] = sanitize_text_field( $raw['popup_text'] ?? '' );
		$data['popup_delay'] = min( 120, absint( $raw['popup_delay'] ?? 5 ) );
		$data['popup_image'] = 0; // Media IDs differ between sites.
		$data['popup_logo'] = 0;
		$data['popup_button'] = sanitize_text_field( $raw['popup_button'] ?? '' );
		$data['popup_position'] = in_array( $raw['popup_position'] ?? '', array( 'corner', 'bottom' ), true ) ? $raw['popup_position'] : 'center';
		$data['bogo_percent'] = min( 100, max( 1, (float) ( $raw['bogo_percent'] ?? 100 ) ) );
		$data['bogo_pick'] = 'expensive' === ( $raw['bogo_pick'] ?? '' ) ? 'expensive' : 'cheapest';
		$data['bogo_limit'] = absint( $raw['bogo_limit'] ?? 0 );
		$data['second_item_nth'] = max( 2, min( 20, absint( $raw['second_item_nth'] ?? 2 ) ) );
		$data['second_item_mode'] = 'mix' === ( $raw['second_item_mode'] ?? '' ) ? 'mix' : 'line';
		$data['gift_percent'] = min( 100, max( 1, (float) ( $raw['gift_percent'] ?? 100 ) ) );
		$data['gift_every'] = absint( $raw['gift_every'] ?? 0 );
		$data['gift_max'] = absint( $raw['gift_max'] ?? 0 );
		$data['popup_snooze'] = in_array( (string) ( $raw['popup_snooze'] ?? '' ), array( 'visit', '1', '30', 'never' ), true ) ? (string) $raw['popup_snooze'] : '7';
		$data['popup_tab'] = in_array( $raw['popup_tab'] ?? '', array( 'right', 'off' ), true ) ? $raw['popup_tab'] : 'left';
		$data['popup_trigger'] = in_array( $raw['popup_trigger'] ?? '', array( 'scroll', 'exit' ), true ) ? $raw['popup_trigger'] : 'delay';
		$data['popup_form'] = isset( $raw['popup_form'] ) && '0' === (string) $raw['popup_form'] ? '0' : '1';
		$data['popup_color'] = isset( $raw['popup_color'] ) ? (string) sanitize_hex_color( (string) $raw['popup_color'] ) : '';
		$data['announce_guests'] = ! empty( $raw['announce_guests'] ) ? '1' : '0';
		$data['announce_guest_text'] = sanitize_text_field( $raw['announce_guest_text'] ?? '' );
		$data['gift_product_id'] = absint( $raw['gift_product_id'] ?? 0 );
		$data['gift_quantity'] = max( 1, absint( $raw['gift_quantity'] ?? 1 ) );
		$data['minimum_order_message'] = sanitize_text_field( $raw['minimum_order_message'] ?? '' );
		$data['announce_enabled'] = ! empty( $raw['announce_enabled'] ) ? '1' : '0';
		$data['announce_text'] = sanitize_text_field( $raw['announce_text'] ?? '' );
		$data['announce_link_text'] = sanitize_text_field( $raw['announce_link_text'] ?? '' );
		$data['announce_link_url'] = esc_url_raw( $raw['announce_link_url'] ?? '' );
		$data['countdown_enabled'] = ! empty( $raw['countdown_enabled'] ) ? '1' : '0';
		$data['min_order_color'] = isset( $raw['min_order_color'] ) ? (string) sanitize_hex_color( (string) $raw['min_order_color'] ) : '';
		$data['quantity_tiers'] = array();
		$data['cart_amount_tiers'] = array();
		$data['quantity_tier_product_page_enabled'] = ! empty( $raw['quantity_tier_product_page_enabled'] ) ? '1' : '0';
		$data['quantity_tier_left_text'] = sanitize_text_field( $raw['quantity_tier_left_text'] ?? '' );
		$data['quantity_tier_right_text'] = sanitize_text_field( $raw['quantity_tier_right_text'] ?? '' );
		foreach ( (array) ( $raw['quantity_tiers'] ?? array() ) as $tier ) {
			$quantity = absint( $tier['quantity'] ?? 0 );
			$discount = min( 100, max( 0, (float) ( $tier['discount'] ?? 0 ) ) );
			if ( $quantity && $discount ) $data['quantity_tiers'][] = array( 'quantity' => $quantity, 'discount' => $discount );
		}
		foreach ( (array) ( $raw['cart_amount_tiers'] ?? array() ) as $tier ) {
			$amount = max( 0, (float) ( $tier['amount'] ?? 0 ) );
			$discount = min( 100, max( 0, (float) ( $tier['discount'] ?? 0 ) ) );
			if ( $amount && $discount ) $data['cart_amount_tiers'][] = array( 'amount' => $amount, 'discount' => $discount );
		}
		if ( 'minimum_order' === $data['discount_type'] ) {
			$data['scope'] = 'cart';
			$data['amount'] = '0';
			$data['product_ids'] = $data['category_ids'] = $data['tag_ids'] = $data['attribute_term_ids'] = array();
			$data['excluded_product_ids'] = $data['excluded_category_ids'] = array();
		}
		return $data;
	}

	private static function default_value( $key ) {
		return in_array( $key, array( 'quantity_tiers', 'cart_amount_tiers', 'product_ids', 'category_ids', 'tag_ids', 'attribute_term_ids', 'excluded_product_ids', 'excluded_category_ids', 'weekdays', 'user_roles' ), true ) ? array() : '';
	}

	private static function authorize( $nonce_action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Permission denied.', 'dioprix-pricing-rules' ) );
		check_admin_referer( $nonce_action );
	}

	private static function redirect_error() {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&import_error=1' ) );
		exit;
	}
}
