<?php
/**
 * The drawer's small UI icons as inline SVG — close, chevrons, minus, plus.
 * Text glyphs (×, ‹, −, +, ✕) looked different in every font and sat off
 * centre; these draw the same everywhere and take the text colour
 * (currentColor). Sized per place in drawer.css (`.sc-icon`); drawer.js gets
 * the same markup through `sidecartDrawer.icons` for the buttons it builds.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Icons {

	/**
	 * Path data on a 24 × 24 grid, drawn with a 2px round stroke.
	 */
	const PATHS = array(
		'close'         => 'M6 6l12 12M18 6L6 18',
		'minus'         => 'M5 12h14',
		'plus'          => 'M12 5v14M5 12h14',
		'chevron-left'  => 'M15 5l-7 7 7 7',
		'chevron-right' => 'M9 5l7 7-7 7',
	);

	/**
	 * @param string $name One of PATHS' keys.
	 * @return string SVG markup, hidden from screen readers (the button carries the label).
	 */
	public static function svg( $name ) {
		if ( ! isset( self::PATHS[ $name ] ) ) {
			return '';
		}

		return sprintf(
			'<svg class="sc-icon sc-icon--%1$s" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="%2$s"/></svg>',
			esc_attr( $name ),
			esc_attr( self::PATHS[ $name ] )
		);
	}

	/**
	 * @return array<string,string> Every icon, for drawer.js.
	 */
	public static function all() {
		$icons = array();

		foreach ( array_keys( self::PATHS ) as $name ) {
			$icons[ $name ] = self::svg( $name );
		}

		return $icons;
	}
}
