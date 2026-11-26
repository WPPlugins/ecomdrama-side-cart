<?php
/**
 * Registers shared/admin assets: tokens.css holds the EcomDrama design
 * tokens; the admin's React components come from the shared EcomDrama UI
 * library (src/ecom-drama-ui/ in the released plugin), bundled at build
 * time.
 *
 * Front-end drawer assets (assets/js/drawer.js, assets/css/drawer.css) are
 * enqueued separately — see enqueue_frontend_assets() below.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Assets {

	/**
	 * Cart icons of popular themes, page builders and WooCommerce's Mini-Cart
	 * block. Checked on Storefront, Astra, Kadence, Blocksy and Twenty
	 * Twenty-Five (Mini-Cart block); the others are their documented markup.
	 */
	const THEME_CART_SELECTORS = array(
		'.cart-contents',                     // Storefront and classic themes.
		'.ast-site-header-cart .cart-container', // Astra.
		'.ast-site-header-cart .ast-cart-menu-wrap',
		'.header-cart-button',                // Kadence.
		'.ct-header-cart .ct-cart-item',      // Blocksy.
		'.wc-block-mini-cart__button',        // WooCommerce Mini-Cart block.
		'.elementor-menu-cart__toggle_button', // Elementor Pro.
		'.et-cart-info',                      // Divi.
		'.header-cart-link',                  // Flatsome.
		'.wcmenucart',                        // OceanWP.
	);

	/**
	 * @param array $cart_icon Settings cart_icon.
	 * @return string[]
	 */
	public static function theme_cart_selectors( array $cart_icon ) {
		$own = array_filter( array_map( 'trim', preg_split( '/[\n,]+/', (string) $cart_icon['theme_selectors'] ) ) );

		/**
		 * Filters the elements that open the drawer when "The theme's cart
		 * icon opens the drawer" is on.
		 *
		 * @param string[] $selectors CSS selectors.
		 */
		return array_values( array_unique( (array) apply_filters( 'sidecart_trigger_selectors', array_merge( self::THEME_CART_SELECTORS, $own ) ) ) );
	}

	/**
	 * `sc-opens-theme-cart` while the theme's cart icon opens the drawer:
	 * drawer.css hides the themes' own hover mini-carts then.
	 *
	 * @param string[] $classes
	 * @return string[]
	 */
	public function body_class( $classes ) {
		$settings = Sidecart_Settings::get_settings();

		if ( $settings['general']['enable'] && $settings['cart_icon']['theme_icon'] && ! self::is_excluded_frontend_page() ) {
			$classes[] = 'sc-opens-theme-cart';
		}

		return $classes;
	}

	public function __construct() {
		add_filter( 'body_class', array( $this, 'body_class' ) );
		// Priority 20, not the default 10: maybe_enqueue_star_rating_style()
		// below enqueues WooCommerce's own already-registered 'woocommerce-general'
		// handle, which only exists once WC_Frontend_Scripts::load_scripts() has
		// run on this same hook — both plugins register at the default priority,
		// so which one actually runs first depends on plugin load order, not
		// anything guaranteed. Running strictly after removes that race.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 20 );
	}

	/**
	 * Only load the drawer's own script/styles when the master toggle is on
	 * and we're not already on the Cart/Checkout page, to keep JS footprint
	 * minimal — a shopper already on the Cart
	 * page has no use for a drawer duplicating what's on screen, and a
	 * floating "reopen the cart" button on Checkout itself is a distraction
	 * from actually finishing the purchase.
	 */
	public function enqueue_frontend_assets() {
		$settings = Sidecart_Settings::get_settings();

		if ( ! $settings['general']['enable'] ) {
			return;
		}

		if ( self::is_excluded_frontend_page() ) {
			return;
		}

		// Minified copies (assets/{css,js}/drawer.min.*) are built by
		// `npm run build` (see package.json's minify:frontend script) — the
		// unminified source is only served when SCRIPT_DEBUG is on, same
		// convention WordPress core itself uses.
		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_enqueue_style( 'sc-drawer', SIDECART_PLUGIN_URL . "assets/css/drawer{$suffix}.css", array(), SIDECART_VERSION );

		$this->maybe_enqueue_pd_frontend_styles( $settings );
		$this->maybe_enqueue_star_rating_style( $settings );

		// Depends on jQuery for exactly one thing: WooCommerce's own
		// 'added_to_cart' / 'removed_from_cart' events are fired via jQuery's
		// trigger() (add-to-cart.js), which only invokes jQuery-registered
		// handlers — a native addEventListener() never sees them. Every other
		// interaction in drawer.js (clicks, fetch calls, DOM updates) is
		// plain vanilla JS; jQuery itself is already loaded on any page with
		// WooCommerce add-to-cart buttons, so this isn't a new asset.
		wp_enqueue_script( 'sc-drawer', SIDECART_PLUGIN_URL . "assets/js/drawer{$suffix}.js", array( 'jquery' ), SIDECART_VERSION, true );

		$styling = $settings['styling'];

		// Merchant-configurable width/radius/accent as CSS custom properties,
		// so assets/css/drawer.css stays free of hardcoded values.
		//
		// --sc-corner-radius is a separate token from --sc-radius above:
		// --sc-radius is the numeric 0-20px slider for the drawer panel's own
		// outer corners, while --sc-corner-radius is the sharp/rounded
		// "Corner style" choice applied to the product image, qty stepper,
		// coupon input/submit and checkout button.
		$corner_radius_scale = array(
			'sharp'   => '0px',
			'rounded' => '6px',
		);
		$style_css = sprintf(
			':root{--sc-width:%dpx;--sc-radius:%dpx;--sc-accent:%s;--sc-corner-radius:%s;}',
			$styling['width'],
			$styling['radius'],
			sanitize_hex_color( $styling['accent'] ),
			$corner_radius_scale[ $styling['corner_style'] ] ?? $corner_radius_scale['sharp']
		);
		wp_add_inline_style( 'sc-drawer', $style_css );

		wp_localize_script(
			'sc-drawer',
			'sidecartDrawer',
			array(
				'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
				'nonce'            => wp_create_nonce( Sidecart_Cart_Ajax::NONCE_ACTION ),
				'settings'         => $settings['general'],
				'styling'          => $styling,
				'cartUrl'          => wc_get_cart_url(),
				'checkoutUrl'      => wc_get_checkout_url(),
				// WooCommerce's own AJAX endpoints — used to (a) ajaxify the
				// single-product-page "Add to cart" form (which WooCommerce
				// itself only submits as a full page reload by default) and
				// (b) self-refresh fragments in response to a generic
				// 'wc_fragment_refresh' signal from another plugin (e.g. Smart
				// Cross Sell's bundle block), which carries no fragments data
				// of its own — see drawer.js.
				'wcAddToCartUrl'   => WC_AJAX::get_endpoint( 'add_to_cart' ),
				'wcRefreshUrl'     => WC_AJAX::get_endpoint( 'get_refreshed_fragments' ),
				// "The theme's cart icon opens the drawer" (settings cart_icon):
				// the known icons (THEME_CART_SELECTORS), the merchant's own
				// selectors, and — in drawer.js — any link to the cart page.
				'themeIcon'        => (bool) $settings['cart_icon']['theme_icon'],
				'triggerSelectors' => self::theme_cart_selectors( $settings['cart_icon'] ),
				// Cross Sell card "Add to cart" button text — kept in PHP
				// (rather than hardcoded in drawer.js) so the transient
				// "Adding…" state and the restored label after a failed
				// request always match the server-rendered button exactly,
				// in every language.
				// SVG for the buttons drawer.js builds (Sidecart_Icons).
				'icons'            => Sidecart_Icons::all(),
				'i18n'             => array(
					'addToCart'          => __( 'Add to cart', 'ecomdrama-side-cart' ),
					'addingToCart'       => __( 'Adding…', 'ecomdrama-side-cart' ),
					'confirm'            => __( 'Confirm & add', 'ecomdrama-side-cart' ),
					'cancel'             => __( 'Cancel', 'ecomdrama-side-cart' ),
					'decreaseQuantity'   => __( 'Decrease quantity', 'ecomdrama-side-cart' ),
					'increaseQuantity'   => __( 'Increase quantity', 'ecomdrama-side-cart' ),
					'loadingOptions'     => __( 'Loading options…', 'ecomdrama-side-cart' ),
					'variationLoadError' => __( 'Could not load product options. Please try again.', 'ecomdrama-side-cart' ),
					'quantity'           => __( 'Quantity', 'ecomdrama-side-cart' ),
					'addVariationError'  => __( 'This option could not be added to your cart.', 'ecomdrama-side-cart' ),
				),
			)
		);
	}

	/**
	 * Pages the drawer never appears on — shared by enqueue_frontend_assets()
	 * above (skip loading CSS/JS) and Sidecart_Trigger_Renderer::render() (skip
	 * outputting the drawer/trigger markup itself), so the two can never
	 * disagree and leave unstyled, non-functional markup sitting in the page
	 * (which is exactly what happened before Checkout was added here: the
	 * markup rendered unconditionally while only Cart's assets were excluded).
	 *
	 * @return bool
	 */
	public static function is_excluded_frontend_page() {
		return ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() );
	}

	/**
	 * Progressive Discount only enqueues its own frontend.css on the Cart/
	 * Checkout page, but Side Cart's drawer renders its progress markup (see
	 * templates/slots/progressive-discount.php) on every other front-end
	 * page too. Without this, that markup would
	 * render completely unstyled anywhere except Cart/Checkout. wp_enqueue_style()
	 * dedupes by handle, so this is a harmless no-op on pages where PD's own
	 * enqueue already ran.
	 *
	 * @param array $settings
	 */
	private function maybe_enqueue_pd_frontend_styles( array $settings ) {
		if ( ! class_exists( 'PD_Plugin' ) || ! defined( 'PD_PLUGIN_URL' ) || ! defined( 'PD_VERSION' ) ) {
			return;
		}

		$pd_slot = current(
			array_filter( $settings['slots'], static fn( $slot ) => 'pd' === $slot['key'] )
		);

		if ( ! $pd_slot || empty( $pd_slot['enabled'] ) ) {
			return;
		}

		wp_enqueue_style( 'pd-frontend', PD_PLUGIN_URL . 'assets/css/frontend.css', array(), PD_VERSION );

		if ( class_exists( 'PD_Settings' ) ) {
			$accent_css = sprintf(
				':root{--pd-accent-color:%s;--pd-accent-color-complete:%s;}',
				sanitize_hex_color( PD_Settings::get_option( 'accent_color' ) ),
				sanitize_hex_color( PD_Settings::get_option( 'accent_color_complete' ) )
			);
			wp_add_inline_style( 'pd-frontend', $accent_css );
		}
	}

	/**
	 * wc_get_rating_html() (used by the Cross Sell card's optional "Rating"
	 * element) renders WooCommerce's own `.star-rating` markup, which only
	 * actually LOOKS like stars once WooCommerce's own front-end stylesheet
	 * (handle 'woocommerce-general' — the star webfont + `.star-rating` CSS
	 * live there) is loaded; otherwise the browser falls back to the raw
	 * "Rated 4.5 out of 5" text the markup carries for accessibility. WC only
	 * enqueues that stylesheet itself on native WooCommerce pages (shop/
	 * product/cart/checkout) — same class of problem
	 * maybe_enqueue_pd_frontend_styles() above already solves for PD's own
	 * CSS, since the drawer (and this rating) can render on any front-end
	 * page. WC always REGISTERS the handle regardless of page, so this only
	 * ever needs to enqueue it, never re-specify its src/version.
	 *
	 * @param array $settings
	 */
	private function maybe_enqueue_star_rating_style( array $settings ) {
		if ( empty( $settings['cross_sell']['card_rating'] ) ) {
			return;
		}

		$cross_sell_slot = current(
			array_filter( $settings['slots'], static fn( $slot ) => 'cross_sell' === $slot['key'] )
		);

		if ( ! $cross_sell_slot || empty( $cross_sell_slot['enabled'] ) ) {
			return;
		}

		wp_enqueue_style( 'woocommerce-general' );
	}

	/**
	 * Enqueue every non-RTL CSS file wp-scripts emitted for a build subdirectory.
	 * wp-scripts' exact output
	 * filename for an entry's CSS depends on internal chunk-splitting and
	 * isn't reliably predictable across builds, so rather than guessing one
	 * name, this picks up whatever was actually generated.
	 *
	 * @param string $relative_dir  Build subdirectory, e.g. 'admin-app'.
	 * @param string $handle_prefix Style handle prefix, e.g. 'sc-admin-app'.
	 * @param string $version       Cache-busting version (from the entry's .asset.php).
	 */
	public static function enqueue_build_styles( $relative_dir, $handle_prefix, $version ) {
		$css_files = glob( SIDECART_PLUGIN_DIR . "build/{$relative_dir}/*.css" );

		if ( ! $css_files ) {
			return;
		}

		foreach ( $css_files as $index => $css_file ) {
			// substr() comparison, not str_ends_with() — the plugin supports PHP 7.4+.
			if ( '-rtl.css' === substr( $css_file, -8 ) ) {
				continue;
			}

			$handle = $handle_prefix . '-' . $index;

			wp_enqueue_style(
				$handle,
				SIDECART_PLUGIN_URL . "build/{$relative_dir}/" . basename( $css_file ),
				array( 'sc-design-tokens', 'wp-components' ),
				$version
			);
			wp_style_add_data( $handle, 'rtl', 'replace' );
		}
	}

	/**
	 * Single source of truth for every admin-surface color/radius/spacing
	 * value (EcomDrama Design System "Azure") — see
	 * assets/css/tokens.css (the EcomDrama design tokens). Called by every admin-facing
	 * enqueue method before their own styles, never by the front-end drawer
	 * (which has its own separate, merchant-configurable accent color).
	 */
	public static function enqueue_design_tokens() {
		// Bundled with the plugin, so the admin is styled on any site.
		wp_enqueue_style( 'sc-design-tokens', SIDECART_PLUGIN_URL . 'assets/css/tokens.css', array(), SIDECART_VERSION );

		// Figtree + JetBrains Mono from the plugin itself, not Google Fonts
		// (often blocked by privacy/optimisation plugins). One handle shared
		// by every EcomDrama plugin, so a page they all style loads it once.
		wp_enqueue_style(
			'ecomdrama-fonts',
			SIDECART_PLUGIN_URL . 'assets/css/fonts.css',
			array(),
			SIDECART_VERSION
		);
	}
}
