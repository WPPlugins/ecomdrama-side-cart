<?php
/**
 * Renders the drawer's contents as server-rendered HTML fragments, delivered
 * through WooCommerce's own 'woocommerce_add_to_cart_fragments' filter. This
 * means WooCommerce's own add-to-cart AJAX request
 * (assets/js/frontend/add-to-cart.js) already returns fresh drawer HTML with
 * zero extra network round-trip, and every price/total is produced by
 * WooCommerce's own wc_price()/get_price_html()/cart totals — never
 * re-derived in JS.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Drawer_Renderer {

	const BODY_SELECTOR   = '#sc-drawer-body';
	const BADGE_SELECTOR  = '#sc-trigger-badge';

	/**
	 * Slot key => template filename. Slot order (and which are enabled) comes
	 * from Sidecart_Settings — this map only resolves a key to its renderer.
	 *
	 * @var array<string,string>
	 */
	const SLOT_TEMPLATES = array(
		'header'     => 'header.php',
		'items'      => 'cart-items.php',
		'ship'       => 'free-shipping.php',
		'pd'         => 'progressive-discount.php',
		'coupon'     => 'coupon.php',
		'cross_sell' => 'cross-sell.php',
		'checkout'   => 'checkout.php',
	);

	public function __construct() {
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_fragments' ) );
		add_filter( 'woocommerce_update_order_review_fragments', array( $this, 'add_fragments' ) );
	}

	/**
	 * @param array $fragments
	 * @return array
	 */
	public function add_fragments( $fragments ) {
		$fragments[ self::BODY_SELECTOR ]  = $this->render_body();
		$fragments[ self::BADGE_SELECTOR ] = $this->render_badge();

		return $fragments;
	}

	/**
	 * @return string
	 */
	public function render_body() {
		if ( ! WC()->cart ) {
			return '<div id="sc-drawer-body"></div>';
		}

		// Cart fees (Progressive Discount's reward, Smart Cross Sell bundle
		// discounts, …) are not stored in the session — they only exist once
		// calculate_totals() has run in the current request. Plain page loads
		// and WooCommerce's own fragment-refresh endpoint (used after e.g. a
		// bundle add) never run it, so the fee rows would silently be missing
		// while the Total — restored from the session — already includes them.
		if ( ! WC()->cart->is_empty() && ! did_action( 'woocommerce_after_calculate_totals' ) ) {
			WC()->cart->calculate_totals();
		}

		$settings = Sidecart_Settings::get_settings();

		ob_start();
		?>
		<div id="sc-drawer-body">
			<?php
			// Header is structurally fixed at the top, always rendered — not
			// part of the reorderable/toggleable $settings['slots'] list.
			$this->render_slot( 'header', $settings );
			?>
			<?php if ( WC()->cart->is_empty() ) : ?>
				<?php $this->render_empty_state( $settings['empty_state'] ); ?>
			<?php else : ?>
				<?php
				foreach ( $settings['slots'] as $slot ) {
					if ( ! empty( $slot['enabled'] ) ) {
						$this->render_slot( $slot['key'], $settings );
					}
				}

				// Checkout (which also carries the cart totals) is
				// structurally fixed at the bottom, always rendered last —
				// same reasoning as Header above.
				$this->render_slot( 'checkout', $settings );
				?>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * @return string
	 */
	public function render_badge() {
		if ( ! WC()->cart ) {
			return '<span id="sc-trigger-badge"></span>';
		}

		$settings = Sidecart_Settings::get_settings();
		$mode     = $settings['general']['badge_mode'];
		$count    = WC()->cart->get_cart_contents_count();

		$label = '';

		if ( 'count' === $mode ) {
			$label = (string) $count;
		} elseif ( 'total' === $mode ) {
			$label = wp_strip_all_tags( WC()->cart->get_cart_subtotal() );
		} elseif ( 'both' === $mode ) {
			$label = $count . ' · ' . wp_strip_all_tags( WC()->cart->get_cart_subtotal() );
		}
		// 'none' ("Icon only"): $label stays empty. data-count is still
		// always included below regardless of mode — drawer.js reads it to
		// detect count changes (e.g. after a generic 'wc_fragment_refresh'
		// signal), independent of what's visibly shown on the badge.

		return '<span id="sc-trigger-badge" data-count="' . esc_attr( $count ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * @param string $key
	 * @param array  $settings Full settings array, passed through so a slot
	 *                         template can read its own styling/general values.
	 */
	private function render_slot( $key, array $settings ) {
		if ( ! isset( self::SLOT_TEMPLATES[ $key ] ) ) {
			return;
		}

		$template = SIDECART_PLUGIN_DIR . 'templates/slots/' . self::SLOT_TEMPLATES[ $key ];

		if ( ! file_exists( $template ) ) {
			return;
		}

		// Available to the included template as $cart / $settings.
		$cart = WC()->cart;

		include $template;
	}

	private function render_empty_state( array $empty_state ) {
		$title       = $empty_state['title'] ? $empty_state['title'] : __( 'Your cart is empty', 'ecomdrama-side-cart' );
		$description = $empty_state['description'] ? $empty_state['description'] : __( 'Looks like you haven\'t added anything yet.', 'ecomdrama-side-cart' );
		$button_text = $empty_state['button_text'] ? $empty_state['button_text'] : __( 'Continue shopping', 'ecomdrama-side-cart' );
		?>
		<div class="sc-empty-state">
			<p class="sc-empty-state__title"><?php echo esc_html( $title ); ?></p>
			<p class="sc-empty-state__description"><?php echo esc_html( $description ); ?></p>
			<a class="sc-empty-state__button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<?php echo esc_html( $button_text ); ?>
			</a>
		</div>
		<?php
	}
}
