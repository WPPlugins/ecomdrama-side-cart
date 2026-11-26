<?php
/**
 * Order attribution: which order lines Side Cart added (cross sell card,
 * its variation sheet, or the ajaxified product form) and which coupons
 * were applied from the drawer. EcomDrama Analytics reads these keys, so
 * they are never renamed (only added to).
 *
 * The add-to-cart source is kept in the session, keyed by cart item key —
 * never as cart item data, which is part of the cart item key itself and
 * would split the same product into two cart lines.
 *
 * HPOS-safe: only $order/$item->update_meta_data()/add_meta_data().
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Order_Attribution {

	const SOURCES_SESSION_KEY = 'sc_item_sources';
	const COUPONS_SESSION_KEY = 'sc_drawer_coupons';

	// Values drawer.js sends as `sc_source` with WooCommerce's own
	// add_to_cart AJAX request — anything else is ignored.
	const SOURCE_CROSS_SELL           = 'cross_sell';
	const SOURCE_CROSS_SELL_VARIATION = 'cross_sell_variation';
	const SOURCE_PRODUCT_FORM         = 'product_form';

	const SOURCE_ORDER_META            = '_sc_source';
	const CROSS_SELL_SOURCE_ORDER_META = '_sc_cross_sell_source';
	// Category/tag rules only: the terms the slot was set to when the line
	// was added (IDs for grouping, names as a snapshot — terms can be renamed
	// or deleted later). 'specific' needs nothing extra: the ordered product
	// is itself one of the chosen products.
	const CROSS_SELL_TERM_IDS_ORDER_META = '_sc_cross_sell_term_ids';
	const CROSS_SELL_TERMS_ORDER_META    = '_sc_cross_sell_terms';
	const DRAWER_COUPONS_ORDER_META    = '_sc_drawer_coupons';
	const ATTRIBUTION_VERSION_META     = '_sc_attribution_v';
	const ATTRIBUTION_VERSION          = 1;

	/**
	 * Cart item keys present before the current add-to-cart, so only lines
	 * the add actually created get tagged.
	 *
	 * @var string[]|null
	 */
	private $keys_before_add = null;

	public function __construct() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'snapshot_cart_keys' ), PHP_INT_MAX );
		add_action( 'woocommerce_add_to_cart', array( $this, 'remember_source' ), 10, 1 );
		add_action( 'woocommerce_cart_emptied', array( $this, 'forget' ) );

		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'tag_order_line_item' ), 10, 2 );
		// Classic checkout and the Checkout block (Store API) have separate
		// order-level hooks; the line item hook above is shared.
		add_action( 'woocommerce_checkout_create_order', array( $this, 'tag_order' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'tag_order' ) );
	}

	/**
	 * Pass-through validation filter — only notes which lines already exist.
	 *
	 * @param bool $passed
	 * @return bool
	 */
	public function snapshot_cart_keys( $passed ) {
		$this->keys_before_add = WC()->cart ? array_keys( WC()->cart->get_cart() ) : array();

		return $passed;
	}

	/**
	 * @param string $cart_item_key
	 */
	public function remember_source( $cart_item_key ) {
		// Only the add that follows WooCommerce's own add-to-cart validation
		// is the shopper's — other adds in the same request (e.g. a gift a
		// discount plugin inserts while totals recalculate) must not inherit
		// this request's source.
		$keys_before           = $this->keys_before_add;
		$this->keys_before_add = null;

		if ( null === $keys_before ) {
			return;
		}

		$source = $this->get_request_source();

		// A product already in the cart only had its quantity raised — it
		// keeps its own origin.
		if ( ! $source || ! WC()->session || in_array( $cart_item_key, $keys_before, true ) ) {
			return;
		}

		$entry = array( 'source' => $source );

		if ( self::SOURCE_PRODUCT_FORM !== $source ) {
			// The rule that put the product in the cross sell slot, as
			// configured at the moment it was added.
			$cross_sell                 = Sidecart_Settings::get_settings()['cross_sell'];
			$entry['cross_sell_source'] = (string) ( $cross_sell['source'] ?? '' );
			$entry                     += $this->get_rule_terms( $entry['cross_sell_source'], (array) ( $cross_sell['source_ids'] ?? array() ) );
		}

		$sources                   = (array) WC()->session->get( self::SOURCES_SESSION_KEY, array() );
		$sources[ $cart_item_key ] = $entry;

		// Drops entries of lines no longer in the cart, so the map never
		// outgrows the cart.
		WC()->session->set( self::SOURCES_SESSION_KEY, array_intersect_key( $sources, WC()->cart->get_cart() ) );
	}

	/**
	 * @param string $rule       Cross sell source setting.
	 * @param int[]  $source_ids Its configured IDs.
	 * @return array{term_ids?:int[],terms?:string[]} Empty for non-term rules.
	 */
	private function get_rule_terms( $rule, array $source_ids ) {
		$taxonomies = array(
			'category' => 'product_cat',
			'tag'      => 'product_tag',
		);

		if ( ! isset( $taxonomies[ $rule ] ) || empty( $source_ids ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomies[ $rule ],
				'include'    => array_map( 'absint', $source_ids ),
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		return array(
			'term_ids' => wp_list_pluck( $terms, 'term_id' ),
			'terms'    => wp_list_pluck( $terms, 'name' ),
		);
	}

	/**
	 * @return string One of the SOURCE_* values, or '' for any other request.
	 */
	private function get_request_source() {
		// WooCommerce's add_to_cart AJAX endpoint has no nonce; this only
		// reads a tag from a fixed allowlist and changes nothing else.
		$source = isset( $_POST['sc_source'] ) ? sanitize_key( wp_unslash( $_POST['sc_source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		return in_array( $source, array( self::SOURCE_CROSS_SELL, self::SOURCE_CROSS_SELL_VARIATION, self::SOURCE_PRODUCT_FORM ), true ) ? $source : '';
	}

	/**
	 * Called by Sidecart_Cart_Ajax::apply_coupon() after a successful apply.
	 *
	 * @param string $code
	 */
	public static function remember_coupon( $code ) {
		if ( ! WC()->session ) {
			return;
		}

		$coupons = (array) WC()->session->get( self::COUPONS_SESSION_KEY, array() );

		WC()->session->set( self::COUPONS_SESSION_KEY, array_values( array_unique( array_merge( $coupons, array( wc_format_coupon_code( $code ) ) ) ) ) );
	}

	public function forget() {
		if ( WC()->session ) {
			WC()->session->set( self::SOURCES_SESSION_KEY, null );
			WC()->session->set( self::COUPONS_SESSION_KEY, null );
		}
	}

	/**
	 * @param WC_Order_Item_Product $item
	 * @param string                $cart_item_key
	 */
	public function tag_order_line_item( $item, $cart_item_key ) {
		$sources = WC()->session ? (array) WC()->session->get( self::SOURCES_SESSION_KEY, array() ) : array();

		if ( empty( $sources[ $cart_item_key ]['source'] ) ) {
			return;
		}

		$item->add_meta_data( self::SOURCE_ORDER_META, $sources[ $cart_item_key ]['source'], true );

		if ( ! empty( $sources[ $cart_item_key ]['cross_sell_source'] ) ) {
			$item->add_meta_data( self::CROSS_SELL_SOURCE_ORDER_META, $sources[ $cart_item_key ]['cross_sell_source'], true );
		}

		if ( ! empty( $sources[ $cart_item_key ]['term_ids'] ) ) {
			$item->add_meta_data( self::CROSS_SELL_TERM_IDS_ORDER_META, implode( ',', array_map( 'absint', $sources[ $cart_item_key ]['term_ids'] ) ), true );
			$item->add_meta_data( self::CROSS_SELL_TERMS_ORDER_META, implode( ', ', array_map( 'sanitize_text_field', $sources[ $cart_item_key ]['terms'] ) ), true );
		}
	}

	/**
	 * @param WC_Order $order
	 */
	public function tag_order( $order ) {
		// Switched off from its own admin = not recording anything either.
		if ( ! Sidecart_Plugin::is_enabled() ) {
			return;
		}

		$order->update_meta_data( self::ATTRIBUTION_VERSION_META, self::ATTRIBUTION_VERSION );

		// Only coupons still on the order — one applied in the drawer and
		// removed later doesn't count.
		$drawer_coupons = WC()->session ? (array) WC()->session->get( self::COUPONS_SESSION_KEY, array() ) : array();
		$order_coupons  = array_map( 'wc_format_coupon_code', $order->get_coupon_codes() );
		$used           = array_values( array_intersect( $drawer_coupons, $order_coupons ) );

		if ( $used ) {
			$order->update_meta_data( self::DRAWER_COUPONS_ORDER_META, $used );
		}
	}
}
