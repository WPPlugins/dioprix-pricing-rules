<?php
defined( 'ABSPATH' ) || exit;

/**
 * The offer card (A) on the product page. Its color, texts and switches come from Settings → Product offers;
 * corners follow the theme. The other looks (coupon, discount steps, countdown) are part of the Pro edition.
 */
final class Dioprix_Offer_Blocks {
	const KINDS = array( 'card' );
	const DEFAULT_COLORS = array( 'card' => '#12943b' );
	const FLAG_DEFAULTS = array(
		'card_icon'  => 'yes',
		'card_title' => 'yes',
		'card_until' => 'yes',
	);

	/** Which part of a block each switch hides (class names), used by the settings preview. */
	const FLAG_PARTS = array(
		'icon'  => array( 'dioprix-offer__tag' ),
		'title' => array( 'dioprix-offer__title' ),
		'until' => array( 'dioprix-offer__until' ),
	);

	public static function color( $kind ) {
		$saved = sanitize_hex_color( (string) get_option( 'dlv_sdr_offer_' . $kind . '_color_9a7c', '' ) );
		return $saved ? $saved : self::DEFAULT_COLORS[ $kind ];
	}

	/** Dark text on light colors, white text on dark ones. */
	public static function ink( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		if ( 6 !== strlen( $hex ) ) return '#ffffff';
		$channels = array();
		foreach ( array( 0, 2, 4 ) as $offset ) {
			$value = hexdec( substr( $hex, $offset, 2 ) ) / 255;
			$channels[] = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
		}
		$luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
		return $luminance > 0.45 ? '#1f2328' : '#ffffff';
	}

	public static function style_attr( $kind ) {
		$color = self::color( $kind );
		return '--o:' . $color . ';--o-ink:' . self::ink( $color );
	}

	/** The settings preview builds every part and hides the switched-off ones, so the switches can show them again. */
	private static $show_all = false;

	public static function flag( $key, $raw = false ) {
		if ( self::$show_all && ! $raw ) return true;
		$flags = (array) get_option( 'dlv_sdr_offer_flags_9a7c', array() );
		$value = isset( $flags[ $key ] ) ? $flags[ $key ] : ( self::FLAG_DEFAULTS[ $key ] ?? 'no' );
		return 'yes' === $value;
	}

	public static function default_texts() {
		return array(
			'card_title' => __( 'Special offer!', 'dioprix-pricing-rules' ),
			'card_line'  => '{offer}',
			'card_until' => '{until}',
		);
	}

	public static function saved_texts() {
		$saved = (array) get_option( 'dlv_sdr_offer_texts_9a7c', array() );
		$texts = array();
		foreach ( array_keys( self::default_texts() ) as $key ) $texts[ $key ] = isset( $saved[ $key ] ) ? trim( (string) $saved[ $key ] ) : '';
		return $texts;
	}

	public static function text( $key ) {
		$saved = self::saved_texts();
		if ( isset( $saved[ $key ] ) && '' !== $saved[ $key ] ) return $saved[ $key ];
		$defaults = self::default_texts();
		return $defaults[ $key ] ?? '';
	}

	/** Escapes a text template and puts already safe HTML values into its {tokens}. */
	private static function fill( $template, $tokens ) {
		return strtr( esc_html( $template ), $tokens );
	}

	private static function until_html( $until, $class ) {
		if ( '' === $until ) return '';
		return '<span class="' . esc_attr( $class ) . '">' . esc_html( $until ) . '</span>';
	}

	/** End date (Y-m-d) of the rule's promotion, or ''. */
	public static function until_for_rule( $rule_id ) {
		return (string) Dioprix_Rule_Store::meta( $rule_id, 'end_date' );
	}

	/** "October 19" in the site language. */
	public static function date_text( $date ) {
		$moment = date_create_immutable( $date . ' 12:00:00', wp_timezone() );
		/* translators: Date format for announcement dates, see https://www.php.net/manual/datetime.format.php */
		return $moment ? wp_date( _x( 'F j', 'announcement date format', 'dioprix-pricing-rules' ), $moment->getTimestamp() ) : '';
	}

	/** "until Sunday" within the coming week, "until October 19" further away, "today only" on the last day. */
	public static function until_text( $end_date, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$today = date_create_immutable( wp_date( 'Y-m-d', $now ), wp_timezone() );
		$end = date_create_immutable( $end_date, wp_timezone() );
		if ( ! $today || ! $end ) return '';
		$days = (int) $today->diff( $end )->format( '%r%a' );
		if ( $days < 0 ) return '';
		if ( 0 === $days ) return __( 'today only', 'dioprix-pricing-rules' );
		if ( $days <= 6 ) {
			$weekdays = array(
				1 => __( 'until Monday', 'dioprix-pricing-rules' ),
				2 => __( 'until Tuesday', 'dioprix-pricing-rules' ),
				3 => __( 'until Wednesday', 'dioprix-pricing-rules' ),
				4 => __( 'until Thursday', 'dioprix-pricing-rules' ),
				5 => __( 'until Friday', 'dioprix-pricing-rules' ),
				6 => __( 'until Saturday', 'dioprix-pricing-rules' ),
				7 => __( 'until Sunday', 'dioprix-pricing-rules' ),
			);
			return $weekdays[ (int) $end->format( 'N' ) ];
		}
		/* translators: %s: end date of the promotion. */
		return sprintf( __( 'until %s', 'dioprix-pricing-rules' ), self::date_text( $end_date ) );
	}

	/**
	 * Deadline label of a block from its text template: {until} — "until Sunday", {date} — "October 18".
	 * Empty when the switch is off, the rule has no end date or the template is cleared to nothing.
	 */
	public static function until_label( $kind, $end_date, $sample = false ) {
		if ( ! self::flag( $kind . '_until' ) ) return '';
		if ( $sample ) {
			$until = __( 'until Sunday', 'dioprix-pricing-rules' );
			$date = wp_date( _x( 'F j', 'announcement date format', 'dioprix-pricing-rules' ), strtotime( 'next sunday' ) );
		} else {
			if ( ! $end_date ) return '';
			$until = (string) self::until_text( $end_date );
			$date = (string) self::date_text( $end_date );
		}
		return trim( strtr( self::text( $kind . '_until' ), array( '{until}' => $until, '{date}' => $date ) ) );
	}

	private static function tag_icon() {
		return '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M3.7 12.1 12.1 3.7a2.4 2.4 0 0 1 1.7-.7H19a2 2 0 0 1 2 2v5.2a2.4 2.4 0 0 1-.7 1.7l-8.4 8.4a2.05 2.05 0 0 1-2.9 0l-5.3-5.3a2.05 2.05 0 0 1 0-2.9Z"/><circle cx="17" cy="7" r="1.15"/><text x="12.15" y="13.15" text-anchor="middle" dominant-baseline="middle" class="dioprix-offer__percent">%</text></svg>';
	}

	/**
	 * A — card. $lines are HTML strings (already escaped).
	 */
	public static function card( $lines, $until = '', $title = null ) {
		$title = null === $title ? self::text( 'card_title' ) : $title;
		$html = '<div class="dioprix-offer dioprix-offer--card' . ( self::flag( 'card_icon' ) ? '' : ' dioprix-offer--no-icon' ) . '" role="listitem" style="' . esc_attr( self::style_attr( 'card' ) ) . '">';
		if ( self::flag( 'card_icon' ) ) $html .= '<span class="dioprix-offer__tag" aria-hidden="true">' . self::tag_icon() . '</span>';
		$html .= '<span class="dioprix-offer__body">';
		if ( self::flag( 'card_title' ) ) $html .= '<strong class="dioprix-offer__title">' . esc_html( $title ) . '</strong>';
		// {offer} is the rule's own text ("Buy 3 units · 10% off"); the template may add words around it.
		foreach ( $lines as $line ) $html .= '<span class="dioprix-offer__line">' . self::fill( self::text( 'card_line' ), array( '{offer}' => $line ) ) . '</span>';
		$html .= '</span>' . self::until_html( $until, 'dioprix-offer__until' ) . '</div>';
		return $html;
	}

	/** Sample card for the settings preview. */
	public static function sample( $kind = 'card' ) {
		self::$show_all = true;
		$until = self::until_label( 'card', '', true );
		/* translators: 1: number of units, 2: discount in percent. */
		$html = self::card( array( esc_html( sprintf( __( 'Buy %1$d units · %2$s%% off', 'dioprix-pricing-rules' ), 3, wc_format_localized_decimal( 10 ) ) ) ), $until );
		self::$show_all = false;
		foreach ( self::FLAG_PARTS as $part => $classes ) {
			$key = 'card_' . $part;
			if ( ! isset( self::FLAG_DEFAULTS[ $key ] ) || self::flag( $key, true ) ) continue;
			foreach ( $classes as $class ) $html = str_replace( 'class="' . $class . '"', 'class="' . $class . '" hidden', $html );
		}
		return $html;
	}
}
