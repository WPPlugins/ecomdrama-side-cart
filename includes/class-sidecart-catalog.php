<?php
/**
 * The EcomDrama plugin catalog for Side Cart's "Explore more" tab and the
 * EcomDrama page's shelf.
 *
 * The paid EcomDrama plugins get it from their licensing client
 * (EDL_Catalog, route `ecomdrama/v1/explore`). Side Cart is free and ships
 * without that client, so it reads the same public list itself:
 *
 * - GET https://ecomdrama.com/wp-json/edl/v1/catalog?locale=<admin locale>
 *   — only the admin's language is sent; no site, user or store data.
 *   Only on admin requests (the tab, the EcomDrama page), never on the
 *   storefront. Declared under "External services" in readme.txt.
 * - Cached 12 hours; a failed fetch is remembered for 1 hour.
 * - Fail-open: no usable answer → the bundled list below.
 *
 * When a paid plugin's licensing client is loaded it owns the REST route
 * (same answer, same server), so Side Cart registers it only when absent.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Catalog {

	const TRANSIENT      = 'sidecart_catalog_v1';
	const CACHE_TTL      = 12 * HOUR_IN_SECONDS;
	const FAILURE_TTL    = HOUR_IN_SECONDS;
	const SCHEMA         = 1;
	const REMOTE_URL     = 'https://ecomdrama.com/wp-json/edl/v1/catalog';
	const REST_NAMESPACE = 'ecomdrama/v1';
	const CTA_URL        = 'https://ecomdrama.com/#ecosystem';

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		if ( class_exists( 'EDL_Catalog' ) ) {
			return;
		}

		register_rest_route(
			self::REST_NAMESPACE,
			'/explore',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_get' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_woocommerce' );
				},
				'args'                => array(
					'from' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function rest_get( WP_REST_Request $request ) {
		return rest_ensure_response( self::get_for( (string) $request->get_param( 'from' ) ) );
	}

	/**
	 * @param string $exclude_slug A plugin left out of the list ('' keeps all).
	 * @param string $campaign     utm_campaign of the outbound links.
	 * @return array{cta_url:string,source:string,items:array<int,array>}
	 */
	public static function get_for( $exclude_slug, $campaign = 'explore' ) {
		$remote  = self::get_remote();
		$catalog = $remote ? $remote : self::fallback();
		$cta_url = esc_url_raw( (string) ( $catalog['cta_url'] ?? '' ) );
		$cta_url = $cta_url ? $cta_url : self::CTA_URL;
		$items   = array();

		foreach ( (array) ( $catalog['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['slug'] ) || empty( $item['name'] ) ) {
				continue;
			}

			$slug = sanitize_key( $item['slug'] );

			if ( $slug === $exclude_slug ) {
				continue;
			}

			$url = esc_url_raw( (string) ( $item['url'] ?? '' ) );

			$items[] = array(
				'slug'    => $slug,
				'name'    => sanitize_text_field( (string) $item['name'] ),
				'tagline' => sanitize_text_field( (string) ( $item['tagline'] ?? '' ) ),
				'badge'   => sanitize_text_field( (string) ( $item['badge'] ?? '' ) ),
				'icon'    => self::icon_url( $slug, (string) ( $item['icon_url'] ?? '' ) ),
				'url'     => self::with_utm( $url ? $url : $cta_url, $campaign ),
			);
		}

		return array(
			'cta_url' => self::with_utm( $cta_url, $campaign ),
			'source'  => $remote ? 'remote' : 'fallback',
			'items'   => $items,
		);
	}

	/**
	 * A link to ecomdrama.com tagged as coming from Side Cart.
	 *
	 * @param string $url
	 * @param string $campaign
	 * @return string
	 */
	public static function with_utm( $url, $campaign ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );

		// Only our own site — never tag a third-party URL.
		if ( ! is_string( $host ) || false === strpos( $host, 'ecomdrama.com' ) ) {
			return $url;
		}

		$fragment = (string) wp_parse_url( $url, PHP_URL_FRAGMENT );
		$base     = $fragment ? substr( $url, 0, strpos( $url, '#' ) ) : $url;
		$tagged   = add_query_arg(
			array(
				'utm_source'   => 'side-cart',
				'utm_medium'   => 'plugin',
				'utm_campaign' => sanitize_key( $campaign ),
			),
			$base
		);

		return $fragment ? $tagged . '#' . $fragment : $tagged;
	}

	/**
	 * @return array|null Null when unavailable (or remembered as unavailable).
	 */
	private static function get_remote() {
		$cached = get_transient( self::TRANSIENT );

		if ( is_array( $cached ) ) {
			return ! empty( $cached['failed'] ) ? null : $cached;
		}

		// Local development: the license server runs on the same install.
		$base = class_exists( 'ELS_Plugin' ) ? rest_url( 'edl/v1/catalog' ) : self::REMOTE_URL;

		$response = wp_remote_get(
			add_query_arg( array( 'locale' => get_user_locale() ), $base ),
			array(
				'timeout'    => 5,
				'headers'    => array( 'Accept' => 'application/json' ),
				// WordPress's default user agent carries the site URL; the
				// readme promises nothing about the site is sent.
				'user-agent' => 'EcomDrama Side Cart/' . SIDECART_VERSION,
			)
		);

		$body = is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response )
			? null
			: json_decode( wp_remote_retrieve_body( $response ), true );

		// An unknown schema or a malformed body counts as a failure.
		if ( ! is_array( $body ) || self::SCHEMA !== (int) ( $body['version'] ?? 0 ) || ! isset( $body['items'] ) || ! is_array( $body['items'] ) ) {
			set_transient( self::TRANSIENT, array( 'failed' => true ), self::FAILURE_TTL );
			return null;
		}

		set_transient( self::TRANSIENT, $body, self::CACHE_TTL );

		return $body;
	}

	/**
	 * Known plugins use the icon bundled with Side Cart (no remote image in
	 * the merchant's admin); a newer plugin may use the server's, https only.
	 *
	 * @param string $slug
	 * @param string $remote_icon
	 * @return string
	 */
	private static function icon_url( $slug, $remote_icon ) {
		if ( file_exists( SIDECART_PLUGIN_DIR . 'assets/images/plugins/' . $slug . '.png' ) ) {
			return SIDECART_PLUGIN_URL . 'assets/images/plugins/' . $slug . '.png';
		}

		$remote_icon = esc_url_raw( $remote_icon );

		return 0 === strpos( $remote_icon, 'https://' ) ? $remote_icon : '';
	}

	/**
	 * Shown when ecomdrama.com can't be reached.
	 *
	 * @return array
	 */
	private static function fallback() {
		$plugin_url = 'https://ecomdrama.com/plugins/';

		return array(
			'cta_url' => self::CTA_URL,
			'items'   => array(
				array(
					'slug'    => 'side-cart',
					'name'    => __( 'Side Cart', 'ecomdrama-side-cart' ),
					'tagline' => __( 'Replace the WooCommerce cart page with a fast cart drawer that keeps selling — free-shipping progress, cross sell and rewards included.', 'ecomdrama-side-cart' ),
					'url'     => $plugin_url . 'side-cart/',
				),
				array(
					'slug'    => 'progressive-discount',
					'name'    => __( 'Progressive Discount', 'ecomdrama-side-cart' ),
					'tagline' => __( 'Reward bigger baskets with discount levels that unlock as the cart grows — and show shoppers how close the next one is.', 'ecomdrama-side-cart' ),
					'url'     => $plugin_url . 'progressive-discount/',
				),
				array(
					'slug'    => 'smart-cross-sell',
					'name'    => __( 'Smart Cross Sell', 'ecomdrama-side-cart' ),
					'tagline' => __( 'Show product bundles that belong together, with smart fallback rules for everything you have not curated by hand.', 'ecomdrama-side-cart' ),
					'url'     => $plugin_url . 'smart-cross-sell/',
				),
				array(
					'slug'    => 'converting-checkout',
					'name'    => __( 'Converting Checkout', 'ecomdrama-side-cart' ),
					'tagline' => __( 'A proven checkout for WooCommerce: express pay first, fewer fields, a clear summary — and an order bump that adds to every basket.', 'ecomdrama-side-cart' ),
					'url'     => $plugin_url . 'converting-checkout/',
				),
				array(
					'slug'    => 'ecomdrama-analytics',
					'name'    => __( 'EcomDrama Analytics', 'ecomdrama-side-cart' ),
					'tagline' => __( 'See what your store sells, where orders come from and how much each EcomDrama plugin really adds — straight from your order history.', 'ecomdrama-side-cart' ),
					'url'     => $plugin_url . 'ecomdrama-analytics/',
				),
			),
		);
	}
}
