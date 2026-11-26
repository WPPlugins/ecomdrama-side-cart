<?php
/**
 * REST API controller backing the React admin app — the master on/off
 * toggle (stored as general.enable in the settings option, not a second
 * option) and the full settings blob.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_REST_Controller extends WP_REST_Controller {

	public function __construct() {
		$this->namespace = 'side-cart/v1';

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/status',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_status' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_status' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
			)
		);
	}

	public function permissions_check() {
		return current_user_can( 'manage_woocommerce' )
			? true
			: new WP_Error( 'rest_forbidden', __( 'You are not allowed to manage Side Cart.', 'ecomdrama-side-cart' ), array( 'status' => rest_authorization_required_code() ) );
	}

	public function get_settings() {
		return rest_ensure_response( self::with_cross_sell_labels( Sidecart_Settings::get_settings() ) );
	}

	public function update_settings( $request ) {
		$sanitized = Sidecart_Settings::sanitize( (array) $request->get_json_params() );

		update_option( Sidecart_Settings::OPTION_KEY, $sanitized );

		return rest_ensure_response( self::with_cross_sell_labels( $sanitized ) );
	}

	/**
	 * The stored option only ever holds bare product/term IDs in
	 * cross_sell.source_ids (Sidecart_Settings is the source of truth for what's
	 * saved) — this adds a read-time-only 'source_items' array of
	 * {id, name} pairs so the admin picker has something human-readable to
	 * display, without ever persisting a name that could drift from the
	 * product/term's real current title.
	 *
	 * @param array $settings
	 * @return array
	 */
	private static function with_cross_sell_labels( array $settings ) {
		$cross_sell = $settings['cross_sell'];
		$items      = array();

		foreach ( $cross_sell['source_ids'] as $id ) {
			$name = '';

			if ( 'specific' === $cross_sell['source'] ) {
				$product = wc_get_product( $id );
				$name    = $product ? $product->get_name() : '';
			} else {
				$taxonomy = 'category' === $cross_sell['source'] ? 'product_cat' : 'product_tag';
				$term     = get_term( $id, $taxonomy );
				$name     = ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
			}

			if ( '' !== $name ) {
				$items[] = array(
					'id'   => $id,
					'name' => $name,
				);
			}
		}

		$settings['cross_sell']['source_items'] = $items;

		return $settings;
	}

	public function get_status() {
		return rest_ensure_response( array( 'enabled' => Sidecart_Settings::get_settings()['general']['enable'] ) );
	}

	public function update_status( $request ) {
		$params  = $request->get_json_params();
		$enabled = ! empty( $params['enabled'] );

		$settings                     = Sidecart_Settings::get_settings();
		$settings['general']['enable'] = $enabled;
		update_option( Sidecart_Settings::OPTION_KEY, $settings );

		return rest_ensure_response( array( 'enabled' => $enabled ) );
	}
}
