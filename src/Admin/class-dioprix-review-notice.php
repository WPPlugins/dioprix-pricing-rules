<?php
defined( 'ABSPATH' ) || exit;

/**
 * Request for a review on WordPress.org (CiertoSoft review banner specification, Free edition).
 *
 * - Switched on by the constant DIOPRIX_REVIEW_NOTICE (main plugin file, false until the plugin is approved on
 *   WordPress.org; it can be switched on for a test in wp-config.php).
 * - First shown right after the "moment of success" (the first order in status processing or completed in which a
 *   discount rule was applied), otherwise 3 days after the first activation of the plugin.
 * - Only on the plugin's own screens, only to administrators (manage_options), not while Pro is installed.
 * - "Leave a review" and "I already left a review": never again. "Remind me later" and the close button: hidden
 *   for 30 days, never again after the third time. Saved per user (user meta) through AJAX with a nonce.
 */
final class Dioprix_Review_Notice {
	/** Site-wide: first activation time and the moment of success. */
	const OPTION     = 'dlv_sdr_review_9a7c';
	/** Per user: the answer to the banner. */
	const USER_META  = 'dlv_sdr_review_9a7c';
	/** Order meta: a discount rule was applied when the order was placed. */
	const ORDER_META = '_dlv_sdr_discount_applied';
	const ACTION     = 'dioprix_review';
	const REVIEW_URL = 'https://wordpress.org/support/plugin/dioprix-pricing-rules/reviews/#new-post';
	const DELAY      = 3 * DAY_IN_SECONDS;
	const SNOOZE     = 30 * DAY_IN_SECONDS;
	const MAX_SNOOZE = 3;

	/** Plugin icon: two stickers, outline. */
	const ICON = '<svg viewBox="30 -8 390 344" aria-hidden="true" focusable="false"><defs><mask id="dioprix-review-mask" maskUnits="userSpaceOnUse" x="0" y="0" width="412" height="328"><rect x="0" y="0" width="412" height="328" fill="#fff"/><path d="M268.42 4.15 C267.55 4.32 266.76 4.70 265.92 4.95 C264.78 5.29 263.54 4.85 262.42 5.18 C257.59 6.63 252.62 8.41 248.42 11.35 C243.09 15.08 239.55 20.62 234.75 24.88 C230.84 28.36 227.25 32.36 223.75 36.25 C220.78 39.55 217.55 42.62 214.58 45.92 C210.24 50.75 205.27 54.92 200.92 59.75 C199.41 61.42 198.09 63.25 196.58 64.92 C191.19 70.91 184.98 76.08 179.58 82.08 C166.41 96.72 151.97 110.02 138.88 124.75 C136.30 127.65 133.32 130.57 130.42 133.15 C125.28 137.71 120.69 143.14 116.08 148.25 C111.45 153.40 106.20 157.95 101.58 163.08 C98.97 165.98 96.48 170.16 95.35 173.92 C95.14 174.63 95.16 175.38 94.95 176.08 C94.68 176.97 94.18 177.81 94.08 178.75 C93.34 186.18 94.32 194.52 98.68 200.75 C102.22 205.80 106.65 209.70 110.75 214.25 C111.88 215.51 112.78 216.99 113.92 218.25 C116.21 220.79 118.79 223.04 121.08 225.58 C125.32 230.29 129.34 235.21 133.58 239.92 C135.82 242.40 138.34 244.60 140.58 247.08 C141.56 248.17 142.27 249.49 143.25 250.58 C148.38 256.28 153.79 261.72 158.92 267.42 C159.85 268.45 160.49 269.72 161.42 270.75 C163.15 272.67 165.18 274.33 166.88 276.25 C170.73 280.58 174.71 284.78 178.58 289.08 C179.88 290.52 180.96 292.15 182.25 293.58 C184.75 296.37 187.58 298.80 190.08 301.58 C190.96 302.56 191.54 303.77 192.42 304.75 C194.39 306.94 196.61 308.89 198.58 311.08 C199.58 312.19 200.12 313.57 201.25 314.58 C203.32 316.45 205.96 317.92 208.25 319.52 C210.34 320.98 216.58 323.67 219.08 323.92 C220.15 324.02 221.18 323.87 222.25 324.08 C223.78 324.39 225.50 325.07 227.08 324.92 C229.39 324.69 231.60 324.15 233.92 323.92 C234.89 323.82 235.67 323.29 236.58 323.02 C242.68 321.19 248.01 317.85 252.75 313.58 C259.74 307.30 266.12 300.22 272.75 293.58 C278.85 287.48 285.40 281.69 291.12 275.25 C299.56 265.75 309.67 257.75 318.12 248.25 C320.21 245.90 322.76 243.94 324.85 241.58 C328.15 237.88 331.88 234.15 335.58 230.85 C338.99 227.82 341.84 224.15 345.25 221.12 C349.70 217.16 354.16 212.70 358.12 208.25 C362.18 203.68 367.05 199.82 371.12 195.25 C382.17 182.82 398.05 171.91 405.55 156.92 C406.55 154.93 407.15 152.69 407.78 150.58 C408.07 149.61 407.89 148.57 408.18 147.58 C408.44 146.74 408.83 145.98 408.92 145.08 C409.49 139.33 408.92 133.21 408.92 127.42 C408.92 114.81 408.92 102.19 408.92 89.58 C408.92 76.03 408.92 62.47 408.92 48.92 C408.92 42.86 409.51 35.86 408.92 29.92 C408.82 28.98 408.32 28.14 408.05 27.25 C407.84 26.54 408.03 25.79 407.82 25.08 C407.15 22.87 405.91 20.81 404.88 18.75 C401.38 11.75 393.43 7.37 386.25 5.22 C385.38 4.95 384.47 5.17 383.58 5.08 C382.37 4.96 381.31 4.21 380.08 4.08 C377.69 3.84 375.15 4.08 372.75 4.08 C367.47 4.08 362.19 4.08 356.92 4.08 C337.19 4.08 317.47 4.08 297.75 4.08 C290.86 4.08 283.97 4.08 277.08 4.08 C274.34 4.08 271.10 3.61 268.42 4.15Z " fill="#000"/></mask></defs><g mask="url(#dioprix-review-mask)"><path transform="translate(38 0)" d="M160.25 299.92 C159.82 297.77 145.78 283.56 143.25 280.75 C138.80 275.81 134.53 270.69 130.08 265.75 C124.80 259.88 119.20 254.29 113.92 248.42 C109.89 243.94 106.11 239.23 102.08 234.75 C100.11 232.55 97.89 230.61 95.92 228.42 C94.99 227.38 94.35 226.12 93.42 225.08 C91.97 223.48 90.36 222.02 88.92 220.42 C87.94 219.33 87.23 218.01 86.25 216.92 C84.06 214.49 81.60 212.35 79.42 209.92 C76.52 206.70 74.05 202.28 72.12 198.42 C69.44 193.06 69.32 183.25 69.92 177.25 C70.14 175.04 72.09 169.97 73.12 167.92 C77.54 159.07 84.50 153.73 90.85 146.58 C93.37 143.75 95.88 140.90 98.42 138.08 C102.08 134.01 106.26 130.48 109.92 126.42 C121.97 113.02 135.14 100.73 147.12 87.25 C150.46 83.49 154.51 80.35 157.85 76.58 C162.23 71.65 166.99 67.00 171.42 62.08 C175.67 57.35 180.64 53.32 184.85 48.58 C188.57 44.40 192.51 40.41 196.25 36.25 C199.20 32.97 213.35 20.16 214.25 17.58 C213.81 15.37 210.40 12.90 208.75 11.42 C205.69 8.67 201.23 7.36 197.42 6.22 C196.34 5.89 195.18 6.19 194.08 6.08 C186.70 5.34 178.98 5.34 171.58 6.08 C170.43 6.20 169.21 5.88 168.08 6.22 C163.79 7.50 159.95 9.10 155.92 11.12 C154.91 11.62 154.16 12.51 153.25 13.15 C145.84 18.34 139.87 26.01 133.88 32.75 C130.29 36.80 126.11 40.45 122.28 44.28 C114.00 52.56 105.69 60.96 97.88 69.75 C90.79 77.73 82.25 84.43 75.15 92.42 C72.14 95.80 68.60 98.73 65.58 102.08 C62.68 105.30 59.76 108.51 56.88 111.75 C51.37 117.96 44.83 123.22 39.25 129.42 C37.59 131.26 36.08 133.24 34.42 135.08 C29.28 140.79 23.38 145.71 18.25 151.42 C17.32 152.45 16.68 153.72 15.75 154.75 C14.76 155.85 13.50 156.87 12.65 158.08 C9.39 162.75 6.85 167.98 5.22 173.42 C4.99 174.18 5.18 174.98 4.95 175.75 C4.68 176.64 4.18 177.48 4.08 178.42 C3.84 180.81 4.08 183.35 4.08 185.75 C4.08 187.61 3.90 189.57 4.08 191.42 C4.18 192.40 4.67 193.32 4.95 194.25 C5.15 194.91 4.99 195.60 5.18 196.25 C5.79 198.26 6.34 200.53 7.28 202.42 C10.24 208.33 14.01 213.02 18.42 217.92 C19.45 219.07 20.21 220.43 21.25 221.58 C24.76 225.48 28.24 229.35 31.75 233.25 C32.48 234.06 32.86 235.11 33.58 235.92 C37.46 240.23 41.37 244.44 45.25 248.75 C46.03 249.61 46.47 250.72 47.25 251.58 C49.01 253.54 51.27 255.25 52.78 257.42 C55.04 260.64 57.96 263.17 60.58 266.08 C61.41 267.00 61.92 268.17 62.75 269.08 C67.46 274.32 72.37 279.35 77.08 284.58 C77.96 285.56 78.54 286.77 79.42 287.75 C83.72 292.53 88.12 297.14 92.42 301.92 C95.98 305.88 99.49 311.05 103.92 314.15 C108.18 317.13 112.82 319.21 117.75 320.68 C119.28 321.14 120.86 320.76 122.42 320.92 C136.65 322.34 146.23 315.45 155.42 305.25 C156.83 303.68 159.57 301.86 160.25 299.92Z " fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" vector-effect="non-scaling-stroke"/></g><path d="M268.42 4.15 C267.55 4.32 266.76 4.70 265.92 4.95 C264.78 5.29 263.54 4.85 262.42 5.18 C257.59 6.63 252.62 8.41 248.42 11.35 C243.09 15.08 239.55 20.62 234.75 24.88 C230.84 28.36 227.25 32.36 223.75 36.25 C220.78 39.55 217.55 42.62 214.58 45.92 C210.24 50.75 205.27 54.92 200.92 59.75 C199.41 61.42 198.09 63.25 196.58 64.92 C191.19 70.91 184.98 76.08 179.58 82.08 C166.41 96.72 151.97 110.02 138.88 124.75 C136.30 127.65 133.32 130.57 130.42 133.15 C125.28 137.71 120.69 143.14 116.08 148.25 C111.45 153.40 106.20 157.95 101.58 163.08 C98.97 165.98 96.48 170.16 95.35 173.92 C95.14 174.63 95.16 175.38 94.95 176.08 C94.68 176.97 94.18 177.81 94.08 178.75 C93.34 186.18 94.32 194.52 98.68 200.75 C102.22 205.80 106.65 209.70 110.75 214.25 C111.88 215.51 112.78 216.99 113.92 218.25 C116.21 220.79 118.79 223.04 121.08 225.58 C125.32 230.29 129.34 235.21 133.58 239.92 C135.82 242.40 138.34 244.60 140.58 247.08 C141.56 248.17 142.27 249.49 143.25 250.58 C148.38 256.28 153.79 261.72 158.92 267.42 C159.85 268.45 160.49 269.72 161.42 270.75 C163.15 272.67 165.18 274.33 166.88 276.25 C170.73 280.58 174.71 284.78 178.58 289.08 C179.88 290.52 180.96 292.15 182.25 293.58 C184.75 296.37 187.58 298.80 190.08 301.58 C190.96 302.56 191.54 303.77 192.42 304.75 C194.39 306.94 196.61 308.89 198.58 311.08 C199.58 312.19 200.12 313.57 201.25 314.58 C203.32 316.45 205.96 317.92 208.25 319.52 C210.34 320.98 216.58 323.67 219.08 323.92 C220.15 324.02 221.18 323.87 222.25 324.08 C223.78 324.39 225.50 325.07 227.08 324.92 C229.39 324.69 231.60 324.15 233.92 323.92 C234.89 323.82 235.67 323.29 236.58 323.02 C242.68 321.19 248.01 317.85 252.75 313.58 C259.74 307.30 266.12 300.22 272.75 293.58 C278.85 287.48 285.40 281.69 291.12 275.25 C299.56 265.75 309.67 257.75 318.12 248.25 C320.21 245.90 322.76 243.94 324.85 241.58 C328.15 237.88 331.88 234.15 335.58 230.85 C338.99 227.82 341.84 224.15 345.25 221.12 C349.70 217.16 354.16 212.70 358.12 208.25 C362.18 203.68 367.05 199.82 371.12 195.25 C382.17 182.82 398.05 171.91 405.55 156.92 C406.55 154.93 407.15 152.69 407.78 150.58 C408.07 149.61 407.89 148.57 408.18 147.58 C408.44 146.74 408.83 145.98 408.92 145.08 C409.49 139.33 408.92 133.21 408.92 127.42 C408.92 114.81 408.92 102.19 408.92 89.58 C408.92 76.03 408.92 62.47 408.92 48.92 C408.92 42.86 409.51 35.86 408.92 29.92 C408.82 28.98 408.32 28.14 408.05 27.25 C407.84 26.54 408.03 25.79 407.82 25.08 C407.15 22.87 405.91 20.81 404.88 18.75 C401.38 11.75 393.43 7.37 386.25 5.22 C385.38 4.95 384.47 5.17 383.58 5.08 C382.37 4.96 381.31 4.21 380.08 4.08 C377.69 3.84 375.15 4.08 372.75 4.08 C367.47 4.08 362.19 4.08 356.92 4.08 C337.19 4.08 317.47 4.08 297.75 4.08 C290.86 4.08 283.97 4.08 277.08 4.08 C274.34 4.08 271.10 3.61 268.42 4.15Z M261.08 218.20A26.48 26.48 0 1 0 314.03 218.20A26.48 26.48 0 1 0 261.08 218.20Z M183.56 137.77A26.39 26.39 0 1 0 236.35 137.77A26.39 26.39 0 1 0 183.56 137.77Z M295.08 110.35 C296.60 110.00 298.10 110.42 299.58 110.72 C308.24 112.45 314.02 122.14 309.88 130.42 C308.11 133.97 304.85 136.52 302.25 139.42 C301.37 140.40 300.80 141.60 299.92 142.58 C298.68 143.96 297.32 145.21 296.08 146.58 C292.90 150.12 290.09 154.05 286.92 157.58 C273.97 171.97 261.52 186.71 248.58 201.08 C247.80 201.95 247.36 203.06 246.58 203.92 C239.01 212.33 231.81 221.01 224.25 229.42 C223.47 230.28 223.03 231.39 222.25 232.25 C220.65 234.03 218.85 235.64 217.25 237.42 C215.35 239.53 213.99 242.17 211.58 243.85 C205.68 247.98 198.36 246.91 192.75 242.98 C191.68 242.23 191.21 241.12 190.48 240.08 C187.56 235.90 186.98 230.70 189.28 226.08 C191.18 222.30 194.44 219.20 197.25 216.08 C198.23 214.99 198.93 213.67 199.92 212.58 C201.20 211.15 202.63 209.85 203.92 208.42 C206.91 205.09 209.59 201.24 212.58 197.92 C216.25 193.85 219.92 189.82 223.58 185.75 C224.46 184.77 225.04 183.56 225.92 182.58 C227.57 180.74 229.42 179.09 231.08 177.25 C231.86 176.39 232.31 175.28 233.08 174.42 C235.19 172.07 237.15 169.58 239.25 167.25 C250.06 155.24 260.60 142.94 271.42 130.92 C272.40 129.83 273.10 128.51 274.08 127.42 C278.34 122.69 282.36 117.67 287.08 113.42 C289.25 111.47 292.38 110.98 295.08 110.35Z M325.17 63.42A25.67 25.67 0 1 0 376.50 63.42A25.67 25.67 0 1 0 325.17 63.42Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" vector-effect="non-scaling-stroke"/></svg>';

	/** Storefront and admin: notes the first activation and the moment of success. */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'remember_activation' ) );
		if ( ! self::site_state()['success'] ) {
			add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'mark_new_order' ), 20 );
			add_action( 'woocommerce_store_api_checkout_update_order_meta', array( __CLASS__, 'mark_new_store_api_order' ), 20 );
			add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'order_status_changed' ), 20, 4 );
		}
		if ( is_admin() ) {
			add_action( 'admin_notices', array( __CLASS__, 'render' ) );
			add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'ajax' ) );
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		}
	}

	/** Activation hook: the first activation time is kept when the plugin is activated again. */
	public static function activate() {
		$state = self::site_state();
		if ( empty( $state['activated'] ) ) {
			$state['activated'] = time();
			update_option( self::OPTION, $state, false );
		}
	}

	/** For sites where the plugin was activated before this code existed. */
	public static function remember_activation() {
		if ( empty( self::site_state()['activated'] ) ) {
			self::activate();
		}
	}

	private static function site_state() {
		$state = get_option( self::OPTION, array() );
		$state = is_array( $state ) ? $state : array();
		return wp_parse_args(
			$state,
			array(
				'activated' => 0,
				'success'   => 0,
			)
		);
	}

	private static function user_state( $user_id = 0 ) {
		$state = get_user_meta( $user_id ? $user_id : get_current_user_id(), self::USER_META, true );
		$state = is_array( $state ) ? $state : array();
		return wp_parse_args(
			$state,
			array(
				'done'    => false,
				'until'   => 0,
				'snoozed' => 0,
			)
		);
	}

	/** True when the cart that is being turned into an order has a price or a cart discount from a rule. */
	private static function cart_has_discount() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( isset( $item['dlv_sdr_original_price'], $item['dlv_sdr_adjusted_price'] ) && (float) $item['dlv_sdr_adjusted_price'] < (float) $item['dlv_sdr_original_price'] - 0.00001 ) {
				return true;
			}
		}
		return Dioprix_Discount_Engine::has_applied_discount();
	}

	/** Classic checkout: the order is saved after this hook. */
	public static function mark_new_order( $order ) {
		if ( $order instanceof WC_Order && self::cart_has_discount() ) {
			$order->update_meta_data( self::ORDER_META, 'yes' );
		}
	}

	/** Checkout block (Store API). */
	public static function mark_new_store_api_order( $order ) {
		if ( $order instanceof WC_Order && self::cart_has_discount() ) {
			$order->update_meta_data( self::ORDER_META, 'yes' );
			$order->save_meta_data();
		}
	}

	/** The moment of success is noted once; later orders are not checked. */
	public static function order_status_changed( $order_id, $from, $to, $order = null ) {
		if ( ! in_array( $to, array( 'processing', 'completed' ), true ) ) {
			return;
		}
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( ! $order || 'yes' !== $order->get_meta( self::ORDER_META ) ) {
			return;
		}
		$state = self::site_state();
		if ( empty( $state['success'] ) ) {
			$state['success'] = time();
			update_option( self::OPTION, $state, false );
		}
	}

	private static function is_plugin_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin screen parameter, no state change.
		return 0 === strpos( $page, 'dioprix-' );
	}

	private static function should_show() {
		if ( ! DIOPRIX_REVIEW_NOTICE || ! current_user_can( 'manage_options' ) || ! self::is_plugin_screen() || Dioprix_Extensions::pro_active() ) {
			return false;
		}
		$user = self::user_state();
		if ( $user['done'] || time() < (int) $user['until'] ) {
			return false;
		}
		$site = self::site_state();
		$due  = ! empty( $site['success'] ) || ( ! empty( $site['activated'] ) && time() >= (int) $site['activated'] + self::DELAY );
		return (bool) apply_filters( 'dioprix_show_review_notice', $due );
	}

	private static function save_choice( $choice ) {
		$user_id = get_current_user_id();
		$state   = self::user_state( $user_id );
		if ( 'later' === $choice ) {
			++$state['snoozed'];
			$state['until'] = time() + self::SNOOZE;
			$state['done']  = $state['snoozed'] >= self::MAX_SNOOZE;
		} elseif ( in_array( $choice, array( 'rate', 'done' ), true ) ) {
			$state['done'] = true;
		} else {
			return false;
		}
		update_user_meta( $user_id, self::USER_META, $state );
		return true;
	}

	/** Buttons with JavaScript. */
	public static function ajax() {
		check_ajax_referer( self::ACTION, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
		if ( ! self::save_choice( $choice ) ) {
			wp_send_json_error( null, 400 );
		}
		wp_send_json_success();
	}

	/** Buttons without JavaScript. */
	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'dioprix-pricing-rules' ) );
		}
		check_admin_referer( self::ACTION );
		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
		self::save_choice( $choice );
		if ( 'rate' === $choice ) {
			wp_redirect( self::REVIEW_URL ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Fixed address of the plugin's reviews on WordPress.org.
			exit;
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . Dioprix_Admin_Shell::MENU_SLUG ) );
		exit;
	}

	private static function action_url( $choice ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'choice' => $choice,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	private static function script() {
		$data = array(
			'url'   => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( self::ACTION ),
		);
		return 'window.dioprixReview=' . wp_json_encode( $data ) . ';(function(){var box=document.getElementById("dioprix-review");if(!box||!window.fetch)return;'
			. 'box.addEventListener("click",function(e){var a=e.target.closest("[data-choice]");if(!a)return;var c=a.getAttribute("data-choice");'
			. 'var body=new URLSearchParams({action:"' . self::ACTION . '",nonce:dioprixReview.nonce,choice:c});'
			. 'if("rate"!==c){e.preventDefault();}else{a.setAttribute("href",' . wp_json_encode( self::REVIEW_URL ) . ');}'
			. 'fetch(dioprixReview.url,{method:"POST",credentials:"same-origin",body:body});box.style.display="none";});})();';
	}

	public static function render() {
		if ( ! self::should_show() ) {
			return;
		}
		wp_add_inline_script( 'dioprix-admin-ui', self::script() );
		$art = '<svg viewBox="0 0 120 96" width="120" height="96" fill="none" aria-hidden="true" focusable="false">'
			. '<path d="M10 6h100a6 6 0 0 1 6 6v54a6 6 0 0 1-6 6H44L26 90V72H10a6 6 0 0 1-6-6V12a6 6 0 0 1 6-6Z" fill="#f7f2fa" stroke="#d9c8e4" stroke-width="2" stroke-linejoin="round"/>'
			. '<g fill="#f2b632">'
			. '<path d="m22 15 2.4 4.9 5.4.8-3.9 3.8.9 5.3-4.8-2.5-4.8 2.5.9-5.3-3.9-3.8 5.4-.8Z"/>'
			. '<path d="m38 15 2.4 4.9 5.4.8-3.9 3.8.9 5.3-4.8-2.5-4.8 2.5.9-5.3-3.9-3.8 5.4-.8Z"/>'
			. '<path d="m54 15 2.4 4.9 5.4.8-3.9 3.8.9 5.3-4.8-2.5-4.8 2.5.9-5.3-3.9-3.8 5.4-.8Z"/>'
			. '<path d="m70 15 2.4 4.9 5.4.8-3.9 3.8.9 5.3-4.8-2.5-4.8 2.5.9-5.3-3.9-3.8 5.4-.8Z"/>'
			. '<path d="m86 15 2.4 4.9 5.4.8-3.9 3.8.9 5.3-4.8-2.5-4.8 2.5.9-5.3-3.9-3.8 5.4-.8Z"/>'
			. '</g>'
			. '<path d="M16 42h44M16 54h38" stroke="#cdb8db" stroke-width="5" stroke-linecap="round"/>'
			. '<path d="M64 48l14-14a4 4 0 0 1 6 6L70 54l-8 2Z" fill="#764992"/>'
			. '<path d="M76 57c3-3 6 2 9-1s6 2 9-1" stroke="#764992" stroke-width="2" stroke-linecap="round"/>'
			. '</svg>';
		?>
		<div class="notice dioprix-review" id="dioprix-review">
			<a class="dioprix-review__close" data-choice="later" href="<?php echo esc_url( self::action_url( 'later' ) ); ?>" aria-label="<?php esc_attr_e( 'Hide this message', 'dioprix-pricing-rules' ); ?>"><span aria-hidden="true">&times;</span></a>
			<div class="dioprix-review__head">
				<span class="dioprix-review__brand"><span class="dioprix-review__glyph" aria-hidden="true"><?php echo wp_kses( self::ICON, Dioprix_Kses::allowed() );?></span>Dioprix</span>
				<span class="dioprix-review__tag"><?php esc_html_e( 'Your review', 'dioprix-pricing-rules' ); ?></span>
			</div>
			<div class="dioprix-review__body">
				<div class="dioprix-review__art"><?php echo wp_kses( $art, Dioprix_Kses::allowed() );?></div>
				<div class="dioprix-review__text">
					<h2><?php esc_html_e( 'Help Dioprix get even better!', 'dioprix-pricing-rules' ); ?></h2>
					<p><?php esc_html_e( 'We build Dioprix to make setting up discounts in WooCommerce simpler and more convenient. If the free edition has been useful to you, please share your experience on WordPress.org. It helps other users find the right solution, and helps us keep developing the plugin.', 'dioprix-pricing-rules' ); ?></p>
				</div>
			</div>
			<div class="dioprix-review__actions">
				<a class="dioprix-review__rate" data-choice="rate" href="<?php echo esc_url( self::action_url( 'rate' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', 'dioprix-pricing-rules' ); ?></a>
				<span class="dioprix-review__links">
					<a class="dioprix-review__done" data-choice="done" href="<?php echo esc_url( self::action_url( 'done' ) ); ?>"><?php esc_html_e( 'I already left a review', 'dioprix-pricing-rules' ); ?></a>
					<a class="dioprix-review__done" data-choice="later" href="<?php echo esc_url( self::action_url( 'later' ) ); ?>"><?php esc_html_e( 'Remind me later', 'dioprix-pricing-rules' ); ?></a>
				</span>
			</div>
		</div>
		<?php
	}
}
