<?php
/**
 * Simple PSR-4-ish autoloader for the plugin's own classes.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Autoloader {

	/**
	 * Map of class name => relative file path, resolved once at registration time.
	 *
	 * @var array<string,string>
	 */
	private static $map = array(
		'Sidecart_Plugin'                => 'includes/class-sidecart-plugin.php',
		'Sidecart_Settings'              => 'includes/class-sidecart-settings.php',
		'Sidecart_Ecosystem_Menu'        => 'includes/class-sidecart-ecosystem-menu.php',
		'Sidecart_Assets'                => 'includes/class-sidecart-assets.php',
		'Sidecart_REST_Controller'       => 'includes/class-sidecart-rest-controller.php',
		'Sidecart_Drawer_Renderer'       => 'includes/class-sidecart-drawer-renderer.php',
		'Sidecart_Cart_Ajax'             => 'includes/class-sidecart-cart-ajax.php',
		'Sidecart_Cart_Savings'          => 'includes/class-sidecart-cart-savings.php',
		'Sidecart_Variation_Picker'      => 'includes/class-sidecart-variation-picker.php',
		'Sidecart_Icons'                 => 'includes/class-sidecart-icons.php',
		'Sidecart_Cart_Icon'             => 'includes/class-sidecart-cart-icon.php',
		'Sidecart_Free_Shipping_Progress' => 'includes/class-sidecart-free-shipping-progress.php',
		'Sidecart_Trigger_Renderer'      => 'includes/class-sidecart-trigger-renderer.php',
		'Sidecart_Cross_Sell_Resolver'   => 'includes/class-sidecart-cross-sell-resolver.php',
		'Sidecart_Order_Attribution'     => 'includes/class-sidecart-order-attribution.php',
		'Sidecart_Catalog'               => 'includes/class-sidecart-catalog.php',
	);

	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	public static function autoload( $class_name ) {
		if ( ! isset( self::$map[ $class_name ] ) ) {
			return;
		}

		require_once SIDECART_PLUGIN_DIR . self::$map[ $class_name ];
	}
}
