<?php
/**
 * Plugin Name:       EcomDrama Side Cart
 * Plugin URI:        https://ecomdrama.com/plugins/side-cart/
 * Description:       A slide-out cart drawer for WooCommerce: quantities, coupons, free-shipping progress, cross sell and a mini cart icon, without leaving the page.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            EcomDrama
 * Author URI:        https://ecomdrama.com
 * Text Domain:       ecomdrama-side-cart
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

// Core plugin constants. SIDECART_VERSION drives asset cache-busting; bump on every asset change.
define( 'SIDECART_VERSION', '2.0.0' );
define( 'SIDECART_PLUGIN_FILE', __FILE__ );
define( 'SIDECART_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SIDECART_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SIDECART_TEXT_DOMAIN', 'ecomdrama-side-cart' );

/**
 * Side Cart is free and needs no EcomDrama license. The licensing client
 * bundled in the other EcomDrama plugins guards REST writes to
 * `side-cart/v1` unless told otherwise; this keeps Side Cart's settings
 * saveable next to any of them, including copies released before 2.0.
 *
 * @param bool   $required
 * @param string $product_slug
 * @return bool
 */
function sidecart_license_not_required( $required, $product_slug ) {
	return 'side-cart' === $product_slug ? false : $required;
}
add_filter( 'ecomdrama_license_required', 'sidecart_license_not_required', 10, 2 );

/**
 * Declare HPOS (custom order tables) and WooCommerce Blocks compatibility.
 *
 * Must run on 'before_woocommerce_init' before WooCommerce boots its features,
 * per WooCommerce's official HPOS compatibility declaration API. Side Cart
 * never reads/writes order data directly (only WC()->cart, pre-checkout) and
 * never replaces the Cart/Checkout page templates — it only overlays a drawer
 * and links out to whatever cart/checkout URL already exists — so it's safe
 * to declare compatible with both HPOS and Blocks unconditionally.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SIDECART_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SIDECART_PLUGIN_FILE, true );
		}
	}
);

/**
 * Bail out early with an admin notice if WooCommerce is not active,
 * instead of causing fatal errors by loading classes that depend on it.
 */
function sidecart_is_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

function sidecart_missing_woocommerce_notice() {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			esc_html_e( 'Side Cart requires WooCommerce to be installed and active.', 'ecomdrama-side-cart' );
			?>
		</p>
	</div>
	<?php
}

/**
 * Boot the plugin once all plugins are loaded, so we can reliably detect WooCommerce.
 */
function sidecart_bootstrap() {
	if ( ! sidecart_is_woocommerce_active() ) {
		add_action( 'admin_notices', 'sidecart_missing_woocommerce_notice' );
		return;
	}

	require_once SIDECART_PLUGIN_DIR . 'includes/class-sidecart-autoloader.php';
	Sidecart_Autoloader::register();
	Sidecart_Settings::maybe_migrate();

	Sidecart_Plugin::instance();
}
add_action( 'plugins_loaded', 'sidecart_bootstrap', 10 );

/**
 * Activation hook: seed the sidecart_settings option with defaults if it doesn't
 * exist yet. No schema/custom tables — Options API only, so there's
 * nothing to install beyond this.
 */
function sidecart_activate_plugin() {
	require_once SIDECART_PLUGIN_DIR . 'includes/class-sidecart-autoloader.php';
	Sidecart_Autoloader::register();
	Sidecart_Settings::maybe_migrate();

	if ( false === get_option( Sidecart_Settings::OPTION_KEY, false ) ) {
		update_option( Sidecart_Settings::OPTION_KEY, Sidecart_Settings::get_defaults() );
	}
}
register_activation_hook( __FILE__, 'sidecart_activate_plugin' );

/**
 * Deactivation hook: nothing to flush — no rewrite rules, no CPTs, no
 * scheduled events. Settings are intentionally left in place so
 * reactivating restores the merchant's exact configuration.
 */
function sidecart_deactivate_plugin() {}
register_deactivation_hook( __FILE__, 'sidecart_deactivate_plugin' );
