<?php
/**
 * Registers Side Cart's admin app as a submenu under the shared "EcomDrama"
 * top-level menu (the EcomDrama plugins share one wp-admin entry point),
 * claiming that top-level slug itself when no other EcomDrama plugin has —
 * see register_menu().
 *
 * One page, one React mount, client-side tabs switched via the `view`
 * query arg — see src/admin-app/app.js.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Ecosystem_Menu {

	const PARENT_MENU_SLUG = 'ecomdrama';
	const PAGE_SLUG        = 'side-cart';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 30 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Plugin discovery: every active EcomDrama plugin adds itself to this
		// filter and can read the full list back — a shared filter name, no
		// PHP dependency between the plugins.
		add_filter( 'ecomdrama_installed_plugins', array( $this, 'register_self' ) );
		add_filter( 'admin_footer_text', array( $this, 'ask_for_rating' ), 20 );
	}

	/**
	 * A rating request in the admin footer of Side Cart's own settings page
	 * only — ratings decide how wordpress.org ranks the plugin in search.
	 *
	 * @param string $text
	 * @return string
	 */
	public function ask_for_rating( $text ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || false === strpos( (string) $screen->id, self::PAGE_SLUG ) ) {
			return $text;
		}

		return sprintf(
			/* translators: %s: link to the plugin's review form on wordpress.org */
			esc_html__( 'Enjoying Side Cart? Please rate it %s on WordPress.org — it helps other stores find it.', 'ecomdrama-side-cart' ),
			'<a href="https://wordpress.org/support/plugin/ecomdrama-side-cart/reviews/#new-post" target="_blank" rel="noopener noreferrer">&#9733;&#9733;&#9733;&#9733;&#9733;</a>'
		);
	}

	/**
	 * @param array $plugins
	 * @return array
	 */
	public function register_self( $plugins ) {
		$plugins[] = array(
			'slug'        => 'side-cart',
			'name'        => __( 'Side Cart', 'ecomdrama-side-cart' ),
			'full_name'   => __( 'EcomDrama Side Cart', 'ecomdrama-side-cart' ),
			'description' => __( 'An AJAX slide-out cart drawer with quantity/coupon management and free-shipping progress.', 'ecomdrama-side-cart' ),
			'icon'        => 'dashicons-cart',
			'url'         => admin_url( 'admin.php?page=' . self::PAGE_SLUG ),
		);

		return $plugins;
	}

	/**
	 * Trimmed {slug, name, url} list for the in-header plugin-switcher
	 * dropdown (AppHeader).
	 *
	 * @return array<int, array{slug:string, name:string, url:string}>
	 */
	public static function get_plugins_for_header() {
		return array_map(
			function ( $plugin ) {
				return array(
					'slug' => $plugin['slug'],
					'name' => $plugin['name'],
					'url'  => $plugin['url'],
				);
			},
			apply_filters( 'ecomdrama_installed_plugins', array() )
		);
	}

	/**
	 * Claims the shared top-level "EcomDrama" menu slug only if no other
	 * EcomDrama plugin has already claimed it — without this, add_submenu_page()
	 * against a never-registered parent silently fails and this plugin's own
	 * admin page vanishes from wp-admin entirely whenever it's the only Ecom
	 * Drama plugin active (or the only one active besides ones that also
	 * don't claim it).
	 */
	public function register_menu() {
		if ( empty( $GLOBALS['admin_page_hooks'][ self::PARENT_MENU_SLUG ] ) ) {
			add_menu_page(
				__( 'EcomDrama', 'ecomdrama-side-cart' ),
				__( 'EcomDrama', 'ecomdrama-side-cart' ),
				'manage_woocommerce',
				self::PARENT_MENU_SLUG,
				array( $this, 'render_dashboard' ),
				SIDECART_PLUGIN_URL . 'assets/images/Ecom-drama-icon.svg',
				56
			);

			add_action( 'admin_enqueue_scripts', array( $this, 'add_menu_icon_styles' ) );

			// Explicit self-slug submenu — without one, WordPress both
			// auto-inserts a redundant "EcomDrama" sidebar row and silently
			// rewrites the top-level icon's own link target to whatever the
			// first OTHER submenu happens to be. Guarded behind the same "did
			// we win the parent slug" check above: another plugin's self-slug
			// submenu for the same $menu_slug shares this hook name, so
			// WordPress would call every callback in turn and print more than
			// one dashboard body on the same page.
			add_submenu_page(
				self::PARENT_MENU_SLUG,
				__( 'EcomDrama Dashboard', 'ecomdrama-side-cart' ),
				__( 'Dashboard', 'ecomdrama-side-cart' ),
				'manage_woocommerce',
				self::PARENT_MENU_SLUG,
				array( $this, 'render_dashboard' )
			);
		}

		add_submenu_page(
			self::PARENT_MENU_SLUG,
			__( 'Side Cart for WooCommerce', 'ecomdrama-side-cart' ),
			__( 'Side Cart', 'ecomdrama-side-cart' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Only registered when this plugin claims the top-level menu itself (see
	 * register_menu()): sizes the menu's image icon like a dashicon.
	 */
	public function add_menu_icon_styles() {
		wp_add_inline_style(
			'admin-menu',
			'#toplevel_page_' . sanitize_html_class( self::PARENT_MENU_SLUG ) . ' .wp-menu-image img { width: 27px; height: 27px; padding: 3px 0 0; object-fit: contain; opacity: 0.8; }'
		);
	}

	public function render_page() {
		echo '<div id="sc-admin-app" class="sc-admin-app ed-admin-app"></div>';
	}

	/**
	 * Shared "EcomDrama" landing page — see templates/dashboard.php. Static
	 * brand pitch plus the real installed-plugin shelf (sourced from the
	 * 'ecomdrama_installed_plugins' filter and the EcomDrama catalog).
	 */
	public function render_dashboard() {
		$site_host  = wp_parse_url( home_url(), PHP_URL_HOST );
		$wc_version = defined( 'WC_VERSION' ) ? WC_VERSION : '';

		$installed_plugins = apply_filters( 'ecomdrama_installed_plugins', array() );

		include SIDECART_PLUGIN_DIR . 'templates/dashboard.php';
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_' . self::PARENT_MENU_SLUG === $hook ) {
			Sidecart_Assets::enqueue_design_tokens();

			wp_enqueue_style(
				'sc-dashboard',
				SIDECART_PLUGIN_URL . 'assets/css/dashboard.css',
				array( 'sc-design-tokens' ),
				SIDECART_VERSION
			);

			return;
		}

		if ( false === strpos( (string) $hook, self::PAGE_SLUG ) ) {
			return;
		}

		$asset_file = SIDECART_PLUGIN_DIR . 'build/admin-app/index.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		Sidecart_Assets::enqueue_design_tokens();

		wp_enqueue_script(
			'sc-admin-app',
			SIDECART_PLUGIN_URL . 'build/admin-app/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		// The admin app's strings, from the language packs.
		wp_set_script_translations( 'sc-admin-app', SIDECART_TEXT_DOMAIN );

		// Base styling for @wordpress/components still used for a few
		// complex-behavior controls; core registers this handle but doesn't
		// auto-enqueue it for non-editor screens.
		wp_enqueue_style( 'wp-components' );

		Sidecart_Assets::enqueue_build_styles( 'admin-app', 'sc-admin-app', $asset['version'] );

		// Standard Gutenberg/WooCommerce-Admin api-fetch bootstrap: root URL + nonce middleware.
		wp_add_inline_script(
			'wp-api-fetch',
			sprintf(
				'wp.apiFetch.use( wp.apiFetch.createRootURLMiddleware( %s ) );',
				wp_json_encode( esc_url_raw( rest_url() ) )
			),
			'after'
		);
		wp_add_inline_script(
			'wp-api-fetch',
			sprintf(
				'wp.apiFetch.use( wp.apiFetch.createNonceMiddleware( %s ) );',
				wp_json_encode( wp_create_nonce( 'wp_rest' ) )
			),
			'after'
		);

		wp_localize_script(
			'sc-admin-app',
			'sidecartAdminApp',
			array(
				'restNamespace'      => 'side-cart/v1',
				'pluginUrl'          => SIDECART_PLUGIN_URL,
				// General → "Add the cart icon to a menu": the theme's menu
				// locations, or next to the header navigation in a block theme.
				'menuLocations'      => get_registered_nav_menus(),
				'isBlockTheme'       => wp_is_block_theme(),
				'logoUrl'            => SIDECART_PLUGIN_URL . 'assets/images/Ecom-Drama-icon.png',
				'currentPluginSlug'  => 'side-cart',
				'installedPlugins'   => self::get_plugins_for_header(),
				// Cross Sell's "Specific products" picker searches through
				// WooCommerce's own admin-ajax product search.
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'productSearchNonce' => wp_create_nonce( 'search-products' ),
			)
		);
	}
}
