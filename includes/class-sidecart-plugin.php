<?php
/**
 * Main plugin container. Wires up every module and owns their single instances.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

final class Sidecart_Plugin {

	/**
	 * @var Sidecart_Plugin|null
	 */
	private static $instance = null;

	/** @var Sidecart_REST_Controller */
	public $rest_controller;

	/** @var Sidecart_Assets */
	public $assets;

	/** @var Sidecart_Drawer_Renderer */
	public $drawer_renderer;

	/** @var Sidecart_Cart_Ajax */
	public $cart_ajax;

	/** @var Sidecart_Trigger_Renderer */
	public $trigger_renderer;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) Sidecart_Settings::get_settings()['general']['enable'];
	}

	private function __construct() {
		// Translations come from translate.wordpress.org: WordPress (4.6+)
		// loads them for the plugin's slug by itself.
		$this->init_modules();
	}

	private function init_modules() {
		// REST controller registers on 'rest_api_init' regardless of admin
		// context, since REST requests to /wp-json/ aren't themselves
		// wp-admin requests.
		$this->rest_controller = new Sidecart_REST_Controller();

		// Hooks 'wp_enqueue_scripts' internally and no-ops on admin/REST
		// requests, so it's safe to always instantiate rather than gating on
		// is_admin() like Sidecart_Ecosystem_Menu below.
		$this->assets = new Sidecart_Assets();

		// Hooks the shared 'woocommerce_add_to_cart_fragments' filter — safe
		// to always instantiate; it only produces output when WC()->cart exists.
		$this->drawer_renderer = new Sidecart_Drawer_Renderer();

		// Side Cart's own quantity/remove/coupon AJAX endpoints — registered
		// for both logged-in and guest shoppers.
		$this->cart_ajax = new Sidecart_Cart_Ajax();

		// Outputs the drawer root + trigger button on every front-end page;
		// no-ops on admin requests internally.
		$this->trigger_renderer = new Sidecart_Trigger_Renderer( $this->drawer_renderer );

		// Records which order lines/coupons came through the drawer (order
		// meta that EcomDrama Analytics reads).
		new Sidecart_Order_Attribution();
		new Sidecart_Cart_Icon();

		// "Explore more" REST route when no paid plugin's licensing client
		// provides it (REST requests are not is_admin()).
		new Sidecart_Catalog();

		if ( is_admin() ) {
			new Sidecart_Ecosystem_Menu();
		}
	}
}
