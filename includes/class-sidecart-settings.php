<?php
/**
 * Options-API-only settings store (no custom tables until a feature
 * genuinely needs one). A single option holds every General/
 * Slots/Styling/Empty-State value the admin app's four tabs configure.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Settings {

	const OPTION_KEY = 'sidecart_settings';

	/**
	 * Option used before 2.0 (folder `side-cart`, prefix `sc_`). Copied once
	 * into OPTION_KEY and left in place, so a rollback to 1.x still finds it.
	 */
	const LEGACY_OPTION_KEY = 'sc_settings';

	/**
	 * Cart Items is the only reorderable "System Slot" — always rendered,
	 * can't be disabled, enforced here rather than only hidden client-side,
	 * so a malformed/tampered option can never turn off the drawer's actual
	 * cart functionality.
	 *
	 * Header and Checkout (which also carries the cart totals — see
	 * Sidecart_Drawer_Renderer::render_body()) are NOT in this list, or in `slots`
	 * at all: they're structurally fixed at the very top/bottom of the
	 * drawer, not configurable, so there's nothing for the admin Slots tab
	 * to show for them and nothing for a stored option to disable.
	 */
	const SYSTEM_SLOTS = array( 'items' );

	const OPTIONAL_SLOTS = array( 'ship', 'pd', 'coupon', 'cross_sell' );

	/**
	 * Optional slots that start OFF for a fresh install (or a settings blob
	 * saved before they existed) — every other OPTIONAL_SLOTS entry defaults
	 * to on (see sanitize_slots()). Cross Sell needs an admin-picked product
	 * source before it can show anything meaningful, so it stays quiet until
	 * deliberately configured.
	 */
	const OPTIONAL_SLOTS_DEFAULT_OFF = array( 'cross_sell' );

	/**
	 * Render order for a fresh install (or any stored slot the caller never
	 * mentioned at all — see sanitize_slots()) — deliberately its own list
	 * rather than array_merge( SYSTEM_SLOTS, OPTIONAL_SLOTS ), since that
	 * merge order (System first, then Optional in their declared order) isn't
	 * the same as the actual desired default drawer layout.
	 */
	const DEFAULT_SLOT_ORDER = array( 'pd', 'items', 'ship', 'cross_sell', 'coupon' );

	const CROSS_SELL_SOURCES = array( 'specific', 'category', 'tag' );

	const CROSS_SELL_ORDERS = array( 'default', 'price_asc', 'price_desc', 'random', 'manual' );

	const CROSS_SELL_LAYOUTS = array( 'list', 'slider', 'grid' );

	/**
	 * Hard ceiling for 'max_products': the drawer is narrow, and 4 already
	 * fills a Slider/Grid layout without pushing the checkout button
	 * off-screen.
	 */
	const CROSS_SELL_MAX_PRODUCTS = 4;

	const BADGE_MODES = array( 'count', 'total', 'both', 'none' );

	// 'theme_icon' (before 1.12.0) is migrated in sanitize().
	const TRIGGER_POSITIONS = array( 'floating_left', 'floating_right' );

	const STYLING_POSITIONS = array( 'left', 'right' );

	const IMAGE_SIZES = array( '56', '64', '80' );

	/**
	 * "Corner style" ('sharp' by default): a single sharp/rounded token
	 * shared by the product image, qty stepper, coupon input/submit and
	 * checkout button, rather than a separate radius slider per element.
	 */
	const CORNER_STYLES = array( 'sharp', 'rounded' );

	/**
	 * Trigger button icon choices — filenames under assets/images/icons/
	 * (without the .svg extension). Applied as a CSS mask (see drawer.css)
	 * rather than inlined, so the merchant's chosen accent color always
	 * shows through regardless of the source SVG's own hardcoded stroke/fill.
	 */
	const ICON_OPTIONS = array( 'cart-1', 'cart-2', 'cart-3', 'cart-4', 'cart-5' );

	/**
	 * Same as ICON_OPTIONS, plus 'none' — the Trigger icon itself can be
	 * turned off entirely (e.g. when the badge text alone is enough).
	 */
	const TRIGGER_ICON_OPTIONS = array( 'none', 'cart-1', 'cart-2', 'cart-3', 'cart-4', 'cart-5' );

	/**
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'general'     => array(
				'enable'                => true,
				'auto_open'             => true,
				'trigger'               => true,
				'badge_mode'            => 'both',
				'trigger_position'      => 'floating_right',
				// Ajaxifies the single-product-page "Add to cart" form
				// (WooCommerce only does this natively for shop/archive-loop
				// buttons) so adding a product opens/updates the drawer
				// instead of reloading the page. On by default since a
				// reloading page defeats the entire point of a cart drawer.
				'ajax_add_to_cart'      => true,
			),
			// Order mirrors DEFAULT_SLOT_ORDER — see sanitize_slots(), which
			// is what actually governs a fresh install's render order; this
			// array is kept in the same order purely for readability.
			'slots'       => array(
				array(
					'key'     => 'pd',
					'enabled' => true,
				),
				array(
					'key'     => 'items',
					'enabled' => true,
				),
				array(
					'key'     => 'ship',
					'enabled' => true,
				),
				array(
					'key'     => 'cross_sell',
					'enabled' => false,
				),
				array(
					'key'     => 'coupon',
					'enabled' => true,
				),
			),
			'styling'     => array(
				'position'            => 'right',
				'width'               => 420,
				'radius'              => 10,
				'accent'              => '#2F62A8',
				'image_size'          => '64',
				'corner_style'        => 'sharp',
				'animation'           => true,
				'icon'                => 'cart-4',
				// Empty-string sentinel, same pattern as empty_state below:
				// the translated default is resolved at render time (see
				// header.php/coupon.php), not baked into the stored option.
				'header_title'        => '',
				'coupon_label'        => '',
				'checkout_use_trigger_icon' => false,
				'checkout_show_total' => false,
				// A "Continue shopping" button under Checkout that closes the
				// drawer. Off by default, so existing drawers don't change;
				// '' text = the translated default, resolved in checkout.php.
				'continue_button'     => false,
				'continue_text'       => '',
			),
			// Defaults for the [side_cart_icon] shortcode and the "Side Cart
			// icon" block (Sidecart_Cart_Icon); each can override them.
			'cart_icon'   => array(
				// '' = the floating button's icon (styling.icon).
				'icon'            => '',
				'badge'           => 'count',
				'label'           => '',
				// The theme's own cart icon opens the drawer (Sidecart_Assets
				// THEME_CART_SELECTORS + links to the cart page + these).
				'theme_icon'      => false,
				'theme_selectors' => '',
				// Adds the icon to a menu: a registered location, '' = none,
				// Sidecart_Cart_Icon::NAVIGATION_BLOCK = next to a block theme's navigation.
				'menu_location'   => '',
			),
			'cross_sell'  => array(
				// Empty-string sentinel, same pattern as header_title/coupon_label
				// above: the translated default ("You may also like") is resolved
				// at render time, not baked into the stored option.
				'title'                => '',
				'description'          => '',
				'source'               => 'specific',
				// 'specific': ordered product IDs (order = display order unless
				// 'order' below picks an explicit sort). 'category'/'tag': term IDs.
				'source_ids'           => array(),
				'max_products'         => self::CROSS_SELL_MAX_PRODUCTS,
				'exclude_in_cart'      => true,
				'exclude_out_of_stock' => true,
				'order'                => 'default',
				'layout'               => 'slider',
				'card_image'           => true,
				'card_name'            => true,
				'card_price'           => true,
				'card_sale_price'      => true,
				'card_rating'          => false,
				'card_description'     => false,
				'card_add_to_cart'     => true,
			),
			'empty_state' => array(
				'title'       => '',
				'description' => '',
				'button_text' => '',
			),
		);
	}

	/**
	 * Merged, sanitized settings — always safe to read directly without the
	 * caller re-checking for missing keys or invalid stored values.
	 *
	 * @return array
	 */
	/**
	 * Carry the pre-2.0 settings over to the new option, once.
	 */
	public static function maybe_migrate() {
		if ( false !== get_option( self::OPTION_KEY, false ) ) {
			return;
		}

		$legacy = get_option( self::LEGACY_OPTION_KEY, false );

		if ( is_array( $legacy ) ) {
			add_option( self::OPTION_KEY, $legacy );
		}
	}

	public static function get_settings() {
		$stored = get_option( self::OPTION_KEY, array() );

		return self::sanitize( is_array( $stored ) ? $stored : array() );
	}

	/**
	 * @param array $input
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$defaults = self::get_defaults();

		// Before 1.12.0 "Use theme cart icon" was a trigger position that also
		// hid the floating button: it is now its own switch (cart_icon.theme_icon).
		if ( 'theme_icon' === ( $input['general']['trigger_position'] ?? '' ) ) {
			$input['general']['trigger_position'] = 'floating_right';
			$input['general']['trigger']          = false;

			if ( ! isset( $input['cart_icon']['theme_icon'] ) ) {
				$input['cart_icon']['theme_icon'] = true;
			}
		}

		return array(
			'general'     => self::sanitize_general( $input['general'] ?? array(), $defaults['general'] ),
			'slots'       => self::sanitize_slots( $input['slots'] ?? array() ),
			'styling'     => self::sanitize_styling( $input['styling'] ?? array(), $defaults['styling'] ),
			'cart_icon'   => self::sanitize_cart_icon( $input['cart_icon'] ?? array(), $defaults['cart_icon'] ),
			'cross_sell'  => self::sanitize_cross_sell( $input['cross_sell'] ?? array(), $defaults['cross_sell'] ),
			'empty_state' => self::sanitize_empty_state( $input['empty_state'] ?? array() ),
		);
	}

	/**
	 * @param mixed $input
	 * @param array $defaults
	 * @return array
	 */
	public static function sanitize_cart_icon( $input, $defaults ) {
		$input = (array) $input;

		$selectors = isset( $input['theme_selectors'] ) && is_scalar( $input['theme_selectors'] ) ? (string) $input['theme_selectors'] : '';

		return array(
			'icon'            => in_array( $input['icon'] ?? '', self::ICON_OPTIONS, true ) ? $input['icon'] : '',
			'badge'           => in_array( $input['badge'] ?? '', self::BADGE_MODES, true ) ? $input['badge'] : $defaults['badge'],
			'label'           => isset( $input['label'] ) && is_scalar( $input['label'] ) ? mb_substr( sanitize_text_field( (string) $input['label'] ), 0, 40 ) : '',
			'theme_icon'      => ! empty( $input['theme_icon'] ),
			// CSS selectors, one per line or comma-separated; no markup.
			'theme_selectors' => mb_substr( trim( wp_strip_all_tags( $selectors ) ), 0, 1000 ),
			'menu_location'   => isset( $input['menu_location'] ) && is_scalar( $input['menu_location'] ) ? sanitize_key( (string) $input['menu_location'] ) : '',
		);
	}

	private static function sanitize_general( $input, $defaults ) {
		$input = (array) $input;

		return array(
			'enable'                => ! empty( $input['enable'] ),
			'auto_open'             => ! empty( $input['auto_open'] ),
			'trigger'               => ! empty( $input['trigger'] ),
			'badge_mode'            => in_array( $input['badge_mode'] ?? '', self::BADGE_MODES, true )
				? $input['badge_mode']
				: $defaults['badge_mode'],
			'trigger_position'      => in_array( $input['trigger_position'] ?? '', self::TRIGGER_POSITIONS, true )
				? $input['trigger_position']
				: $defaults['trigger_position'],
			// array_key_exists (not ?? / !empty alone), same as 'animation'
			// in sanitize_styling() below — so settings saved before this
			// field existed still default to true on next read, rather than
			// silently becoming false just because the key is absent.
			'ajax_add_to_cart'      => array_key_exists( 'ajax_add_to_cart', $input ) ? ! empty( $input['ajax_add_to_cart'] ) : $defaults['ajax_add_to_cart'],
		);
	}

	/**
	 * Preserves the caller's order for recognized slots (this order IS the
	 * drawer's render order — see Sidecart_Drawer_Renderer), silently drops unknown
	 * slot keys, and appends any System or Optional slot the caller omitted
	 * entirely, so a slot can never disappear just because an older client
	 * sent a settings payload from before it existed. Every System slot is
	 * forced 'enabled' => true regardless of stored value.
	 *
	 * @param mixed $input
	 * @return array<int, array{key: string, enabled: bool}>
	 */
	private static function sanitize_slots( $input ) {
		$known = array_merge( self::SYSTEM_SLOTS, self::OPTIONAL_SLOTS );
		$seen  = array();
		$slots = array();

		foreach ( (array) $input as $row ) {
			$key = is_array( $row ) ? (string) ( $row['key'] ?? '' ) : '';

			if ( ! in_array( $key, $known, true ) || isset( $seen[ $key ] ) ) {
				continue;
			}

			$seen[ $key ] = true;
			$slots[]      = array(
				'key'     => $key,
				'enabled' => in_array( $key, self::SYSTEM_SLOTS, true ) ? true : ! empty( $row['enabled'] ),
			);
		}

		foreach ( self::DEFAULT_SLOT_ORDER as $key ) {
			if ( in_array( $key, $known, true ) && ! isset( $seen[ $key ] ) ) {
				$slots[] = array(
					'key'     => $key,
					'enabled' => ! in_array( $key, self::OPTIONAL_SLOTS_DEFAULT_OFF, true ),
				);
			}
		}

		return $slots;
	}

	private static function sanitize_styling( $input, $defaults ) {
		$input = (array) $input;

		$width  = isset( $input['width'] ) ? absint( $input['width'] ) : $defaults['width'];
		$radius = isset( $input['radius'] ) ? absint( $input['radius'] ) : $defaults['radius'];
		$accent = isset( $input['accent'] ) ? sanitize_hex_color( (string) $input['accent'] ) : '';

		return array(
			'position'   => in_array( $input['position'] ?? '', self::STYLING_POSITIONS, true )
				? $input['position']
				: $defaults['position'],
			'width'      => min( max( $width, 340 ), 520 ),
			'radius'     => min( max( $radius, 0 ), 20 ),
			'accent'     => $accent ? $accent : $defaults['accent'],
			'image_size' => in_array( (string) ( $input['image_size'] ?? '' ), self::IMAGE_SIZES, true )
				? (string) $input['image_size']
				: $defaults['image_size'],
			'corner_style' => in_array( (string) ( $input['corner_style'] ?? '' ), self::CORNER_STYLES, true )
				? (string) $input['corner_style']
				: $defaults['corner_style'],
			'animation'  => array_key_exists( 'animation', $input ) ? ! empty( $input['animation'] ) : $defaults['animation'],
			'icon'       => in_array( (string) ( $input['icon'] ?? '' ), self::TRIGGER_ICON_OPTIONS, true )
				? (string) $input['icon']
				: $defaults['icon'],
			'header_title'               => sanitize_text_field( (string) ( $input['header_title'] ?? '' ) ),
			'coupon_label'               => sanitize_text_field( (string) ( $input['coupon_label'] ?? '' ) ),
			'checkout_use_trigger_icon'  => ! empty( $input['checkout_use_trigger_icon'] ),
			'checkout_show_total'        => ! empty( $input['checkout_show_total'] ),
			'continue_button'            => ! empty( $input['continue_button'] ),
			'continue_text'              => sanitize_text_field( (string) ( $input['continue_text'] ?? '' ) ),
		);
	}

	private static function sanitize_cross_sell( $input, $defaults ) {
		$input = (array) $input;

		$source_ids = isset( $input['source_ids'] ) && is_array( $input['source_ids'] )
			? array_values( array_unique( array_map( 'absint', $input['source_ids'] ) ) )
			: array();

		$max_products = isset( $input['max_products'] ) ? absint( $input['max_products'] ) : $defaults['max_products'];

		return array(
			'title'                => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'description'          => sanitize_text_field( (string) ( $input['description'] ?? '' ) ),
			'source'               => in_array( $input['source'] ?? '', self::CROSS_SELL_SOURCES, true )
				? $input['source']
				: $defaults['source'],
			'source_ids'           => $source_ids,
			'max_products'         => min( max( $max_products, 1 ), self::CROSS_SELL_MAX_PRODUCTS ),
			'exclude_in_cart'      => array_key_exists( 'exclude_in_cart', $input ) ? ! empty( $input['exclude_in_cart'] ) : $defaults['exclude_in_cart'],
			'exclude_out_of_stock' => array_key_exists( 'exclude_out_of_stock', $input ) ? ! empty( $input['exclude_out_of_stock'] ) : $defaults['exclude_out_of_stock'],
			'order'                => in_array( $input['order'] ?? '', self::CROSS_SELL_ORDERS, true )
				? $input['order']
				: $defaults['order'],
			'layout'               => in_array( $input['layout'] ?? '', self::CROSS_SELL_LAYOUTS, true )
				? $input['layout']
				: $defaults['layout'],
			'card_image'           => array_key_exists( 'card_image', $input ) ? ! empty( $input['card_image'] ) : $defaults['card_image'],
			// Name, Price and Add to cart are structurally required (a card
			// with none of those isn't a usable product recommendation) —
			// always true regardless of stored/submitted value, same
			// enforcement pattern as SYSTEM_SLOTS above.
			'card_name'            => true,
			'card_price'           => true,
			'card_sale_price'      => array_key_exists( 'card_sale_price', $input ) ? ! empty( $input['card_sale_price'] ) : $defaults['card_sale_price'],
			'card_rating'          => array_key_exists( 'card_rating', $input ) ? ! empty( $input['card_rating'] ) : $defaults['card_rating'],
			'card_description'     => array_key_exists( 'card_description', $input ) ? ! empty( $input['card_description'] ) : $defaults['card_description'],
			'card_add_to_cart'     => true,
		);
	}

	private static function sanitize_empty_state( $input ) {
		$input = (array) $input;

		return array(
			'title'       => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'description' => sanitize_textarea_field( (string) ( $input['description'] ?? '' ) ),
			'button_text' => sanitize_text_field( (string) ( $input['button_text'] ?? '' ) ),
		);
	}
}
