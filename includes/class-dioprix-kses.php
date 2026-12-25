<?php
defined( 'ABSPATH' ) || exit;

/**
 * Allowed HTML for markup that the plugin builds itself (cards, banners, icons) and prints with wp_kses().
 * Post HTML plus inline SVG icons and the few form controls used in the admin screens.
 */
final class Dioprix_Kses {
	private static $allowed = null;

	public static function allowed() {
		if ( null !== self::$allowed ) {
			return self::$allowed;
		}
		$common = array(
			'class'       => true,
			'id'          => true,
			'style'       => true,
			'aria-hidden' => true,
			'aria-label'  => true,
			'role'        => true,
			'focusable'   => true,
			'tabindex'    => true,
			'title'       => true,
			'data-*'      => true,
		);
		$paint  = array(
			'fill'              => true,
			'stroke'            => true,
			'stroke-width'      => true,
			'stroke-linecap'    => true,
			'stroke-linejoin'   => true,
			'stroke-dasharray'  => true,
			'vector-effect'     => true,
			'transform'         => true,
			'opacity'           => true,
			'fill-rule'         => true,
			'clip-rule'         => true,
			'mask'              => true,
		);
		$svg    = array(
			'svg'      => array_merge( $common, $paint, array( 'xmlns' => true, 'viewbox' => true, 'width' => true, 'height' => true ) ),
			'g'        => array_merge( $common, $paint ),
			'path'     => array_merge( $common, $paint, array( 'd' => true ) ),
			'circle'   => array_merge( $common, $paint, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
			'ellipse'  => array_merge( $common, $paint, array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ) ),
			'rect'     => array_merge( $common, $paint, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ) ),
			'line'     => array_merge( $common, $paint, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
			'polyline' => array_merge( $common, $paint, array( 'points' => true ) ),
			'polygon'  => array_merge( $common, $paint, array( 'points' => true ) ),
			'defs'     => array(),
			'mask'     => array( 'id' => true, 'maskunits' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true ),
		);
		$form   = array(
			'form'     => array_merge( $common, array( 'method' => true, 'action' => true, 'enctype' => true ) ),
			'input'    => array_merge( $common, array( 'type' => true, 'name' => true, 'value' => true, 'checked' => true, 'disabled' => true, 'min' => true, 'max' => true, 'step' => true, 'accept' => true, 'placeholder' => true ) ),
			'button'   => array_merge( $common, array( 'type' => true, 'name' => true, 'value' => true, 'disabled' => true, 'aria-expanded' => true, 'aria-controls' => true, 'aria-selected' => true ) ),
			'select'   => array_merge( $common, array( 'name' => true, 'disabled' => true ) ),
			'option'   => array( 'value' => true, 'selected' => true, 'disabled' => true ),
			'label'    => array_merge( $common, array( 'for' => true ) ),
		);
		$post   = wp_kses_allowed_html( 'post' );
		foreach ( array( 'a', 'span', 'div', 'section', 'img', 'td', 'th', 'li', 'ul', 'strong', 'b', 'small' ) as $tag ) {
			$post[ $tag ] = array_merge( isset( $post[ $tag ] ) ? $post[ $tag ] : array(), $common, array( 'target' => true, 'rel' => true, 'href' => true, 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true, 'draggable' => true, 'colspan' => true ) );
		}
		self::$allowed = array_merge( $post, $svg, $form );
		return self::$allowed;
	}
}
