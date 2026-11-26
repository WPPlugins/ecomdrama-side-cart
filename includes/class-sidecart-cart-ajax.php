<?php
/**
 * Side Cart's own mutating AJAX endpoints. WooCommerce's native quantity/
 * remove/coupon AJAX handlers (WC_AJAX::update_cart, ::remove_from_cart,
 * ::apply_coupon, ::remove_coupon) all assume the Cart *page* markup and
 * redirect/print notices rather than returning JSON, so the drawer needs its
 * own — but every one of these delegates its actual math to native
 * WC()->cart methods and returns the exact same fragments shape WooCommerce's
 * own AJAX cart endpoints use (via the shared 'woocommerce_add_to_cart_fragments'
 * filter — see Sidecart_Drawer_Renderer), so the client applies the response
 * identically regardless of which action triggered it.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Cart_Ajax {

	const NONCE_ACTION = 'sc_cart_ajax';

	public function __construct() {
		add_action( 'wp_ajax_sidecart_update_quantity', array( $this, 'update_quantity' ) );
		add_action( 'wp_ajax_nopriv_sidecart_update_quantity', array( $this, 'update_quantity' ) );

		add_action( 'wp_ajax_sidecart_remove_item', array( $this, 'remove_item' ) );
		add_action( 'wp_ajax_nopriv_sidecart_remove_item', array( $this, 'remove_item' ) );

		add_action( 'wp_ajax_sidecart_apply_coupon', array( $this, 'apply_coupon' ) );
		add_action( 'wp_ajax_nopriv_sidecart_apply_coupon', array( $this, 'apply_coupon' ) );

		add_action( 'wp_ajax_sidecart_remove_coupon', array( $this, 'remove_coupon' ) );
		add_action( 'wp_ajax_nopriv_sidecart_remove_coupon', array( $this, 'remove_coupon' ) );

		add_action( 'wp_ajax_sidecart_get_variation_options', array( $this, 'get_variation_options' ) );
		add_action( 'wp_ajax_nopriv_sidecart_get_variation_options', array( $this, 'get_variation_options' ) );

		add_action( 'wp_ajax_sidecart_add_variation', array( $this, 'add_variation' ) );
		add_action( 'wp_ajax_nopriv_sidecart_add_variation', array( $this, 'add_variation' ) );
	}

	/**
	 * Whether a cart line is fixed — rendered without quantity stepper and
	 * remove control, and rejected by update_quantity()/remove_item(). Used
	 * for reward lines such as Progressive Discount / Smart Cross Sell gifts,
	 * which those plugins manage (and re-add) themselves.
	 *
	 * @param array  $cart_item
	 * @param string $cart_item_key
	 * @return bool
	 */
	public static function is_locked_item( $cart_item, $cart_item_key ) {
		/**
		 * @param bool   $locked
		 * @param array  $cart_item
		 * @param string $cart_item_key
		 */
		return (bool) apply_filters( 'sidecart_cart_item_locked', false, $cart_item, $cart_item_key );
	}

	public function update_quantity() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
		$quantity      = isset( $_POST['quantity'] ) ? wc_stock_amount( sanitize_text_field( wp_unslash( $_POST['quantity'] ) ) ) : 0;

		if ( ! $cart_item_key || ! isset( WC()->cart->cart_contents[ $cart_item_key ] ) ) {
			$this->send_error( __( 'This item is no longer in your cart.', 'ecomdrama-side-cart' ) );
		}

		if ( self::is_locked_item( WC()->cart->cart_contents[ $cart_item_key ], $cart_item_key ) ) {
			$this->send_error( __( 'This item cannot be changed.', 'ecomdrama-side-cart' ) );
		}

		if ( $quantity <= 0 ) {
			WC()->cart->remove_cart_item( $cart_item_key );
		} elseif ( ! WC()->cart->set_quantity( $cart_item_key, $quantity ) ) {
			$this->send_error( __( 'That quantity is not available.', 'ecomdrama-side-cart' ) );
		}

		$this->send_fragments();
	}

	public function remove_item() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';

		if ( $cart_item_key && isset( WC()->cart->cart_contents[ $cart_item_key ] ) && self::is_locked_item( WC()->cart->cart_contents[ $cart_item_key ], $cart_item_key ) ) {
			$this->send_error( __( 'This item cannot be removed.', 'ecomdrama-side-cart' ) );
		}

		if ( ! $cart_item_key || ! WC()->cart->remove_cart_item( $cart_item_key ) ) {
			$this->send_error( __( 'This item is no longer in your cart.', 'ecomdrama-side-cart' ) );
		}

		$this->send_fragments();
	}

	public function apply_coupon() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$code = $this->posted_coupon_code();

		if ( '' === $code ) {
			$this->send_error( __( 'Please enter a coupon code.', 'ecomdrama-side-cart' ) );
		}

		wc_clear_notices();
		$applied = WC()->cart->apply_coupon( $code );

		if ( ! $applied ) {
			$message = $this->first_notice_message();
			$this->send_error( $message ? $message : __( 'This coupon could not be applied.', 'ecomdrama-side-cart' ) );
		}

		Sidecart_Order_Attribution::remember_coupon( $code );

		$this->send_fragments();
	}

	public function remove_coupon() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$code = $this->posted_coupon_code();

		if ( '' === $code || ! WC()->cart->remove_coupon( $code ) ) {
			$this->send_error( __( 'This coupon could not be removed.', 'ecomdrama-side-cart' ) );
		}

		$this->send_fragments();
	}

	/**
	 * Read-only: the Cross Sell "Choose options" sheet's data — attributes
	 * and the variations that can be bought (Sidecart_Variation_Picker).
	 */
	public function get_variation_options() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$product    = $product_id ? wc_get_product( $product_id ) : false;

		if ( ! $product || ! $product->is_type( 'variable' ) || ! $product->is_visible() ) {
			$this->send_error( __( 'This product is no longer available.', 'ecomdrama-side-cart' ) );
		}

		$data = Sidecart_Variation_Picker::data( $product );

		if ( ! $data['variations'] ) {
			$this->send_error( __( 'This product is out of stock.', 'ecomdrama-side-cart' ) );
		}

		wp_send_json_success( $data );
	}

	/**
	 * Add the variation chosen in the sheet. Answers like WooCommerce's
	 * add-to-cart (fragments + cart hash) so drawer.js fires the same
	 * 'added_to_cart' event; `sc_source` in the request tags the line
	 * (Sidecart_Order_Attribution).
	 */
	public function add_variation() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? wc_stock_amount( sanitize_text_field( wp_unslash( $_POST['quantity'] ) ) ) : 1;
		// Plain-text values; Sidecart_Variation_Picker::add() also checks each against the product's own options.
		$chosen       = isset( $_POST['attributes'] ) && is_array( $_POST['attributes'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['attributes'] ) ) : array();

		$added = Sidecart_Variation_Picker::add( $product_id, $variation_id, max( 1, $quantity ), (array) $chosen );

		if ( is_wp_error( $added ) ) {
			$message = $this->first_notice_message();

			$this->send_error( '' !== $message ? $message : ( '' !== $added->get_error_message() ? $added->get_error_message() : __( 'This option could not be added to your cart.', 'ecomdrama-side-cart' ) ) );
		}

		wc_clear_notices();

		/** Same action WooCommerce's AJAX add-to-cart fires. */
		do_action( 'woocommerce_ajax_added_to_cart', $product_id );

		$this->send_fragments();
	}

	/**
	 * The coupon code from the request: a string only (anything else is
	 * ignored), plain text, then formatted as WooCommerce formats codes.
	 *
	 * @return string '' when missing or not a string.
	 */
	private function posted_coupon_code() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the callers verify the nonce first.
		if ( ! isset( $_POST['coupon_code'] ) || ! is_string( $_POST['coupon_code'] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the callers verify the nonce first.
		return wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) );
	}

	/**
	 * @return string First queued WooCommerce error notice, plain text, or
	 *                '' if none — e.g. WC_Cart::apply_coupon() adds a
	 *                specific "already applied" / "invalid code" / "expired"
	 *                notice we want to surface instead of a generic message.
	 *                Core notices are built with esc_html__(), so quotes in
	 *                e.g. the coupon code arrive HTML-entity-encoded
	 *                (&quot;); decode after stripping tags so the drawer's
	 *                plain-text display shows real characters instead of
	 *                literal &quot; — stripping tags first means decoding
	 *                afterwards can't resurrect any markup.
	 */
	private function first_notice_message() {
		$notices = wc_get_notices( 'error' );
		wc_clear_notices();

		if ( ! isset( $notices[0]['notice'] ) ) {
			return '';
		}

		return html_entity_decode( wp_strip_all_tags( $notices[0]['notice'] ), ENT_QUOTES, 'UTF-8' );
	}

	private function send_error( $message ) {
		wp_send_json_error( array( 'message' => $message ) );
	}

	private function send_fragments() {
		WC()->cart->calculate_totals();

		wp_send_json_success(
			array(
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array() ),
				'cart_hash' => WC()->cart->get_cart_hash(),
			)
		);
	}
}
