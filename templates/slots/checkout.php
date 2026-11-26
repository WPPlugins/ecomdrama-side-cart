<?php
/**
 * System Slot — structurally fixed at the bottom of the drawer, always
 * rendered last (see Sidecart_Drawer_Renderer::render_body()), never part of the
 * reorderable/toggleable slots list.
 *
 * Carries the cart totals (merged in from the former standalone Subtotal
 * slot) directly above the View cart/Checkout buttons — Subtotal/Coupon/Fee
 * rows use WooCommerce's own cart-totals template functions directly
 * (wc_cart_totals_*_html()) rather than reading raw cart properties, so
 * formatting/currency/tax-display settings match the real Cart page exactly
 * (WooCommerce is the source of truth for totals). Full shipping-rate
 * calculation is intentionally left to the Checkout page, not duplicated
 * here — the drawer's own shipping-related slot is the Free Shipping
 * progress bar (see free-shipping.php), not a rate calculator.
 *
 * The Total row is the one exception: it deliberately excludes shipping
 * (see $sidecart_total_excl_shipping below), since this drawer has no shipping line
 * anywhere to explain a jump from Subtotal — that number is only ever
 * revealed, correctly, on the real Checkout page.
 *
 * The fee row is what makes Progressive Discount's own reward visible here —
 * PD applies its discount as a cart fee (a negative amount, not a coupon),
 * so without this row the Total would already reflect it silently but a
 * shopper would have no line explaining why. This is generic (any cart
 * fee), not PD-specific.
 *
 * Plain links to the site's real Cart/Checkout pages — Side Cart never
 * replaces those pages, it only offers a shortcut to them.
 *
 * @var WC_Cart $cart
 * @var array   $settings
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

// "Use trigger icon" cascades naturally: if the Trigger icon itself is set
// to 'none', turning this on still shows no icon here either — no separate
// handling needed.
$sidecart_checkout_icon = $settings['styling']['checkout_use_trigger_icon'] ? $settings['styling']['icon'] : 'none';
$sidecart_show_total    = $settings['styling']['checkout_show_total'];

// wc_cart_totals_order_total_html() would include shipping here, silently —
// there's no shipping row anywhere in the drawer to explain that jump, so
// merchants/shoppers see "Subtotal 40 / Total 50" with no visible reason for
// the extra 10. The real, final total (with shipping) is what Checkout is
// for; this row is deliberately just "everything already itemized above"
// (products, coupons, fees), so it never implies a number that isn't
// explained on screen. get_total() already reflects tax/coupons/fees
// correctly per the store's display settings — shipping's own cost and tax
// are simply subtracted back out of that final figure, whatever WooCommerce
// resolved them to be for the current zone/method/conditions.
// The Checkout button's optional total shows this same figure: two different
// "totals" on one screen (before 2.0 the button included shipping) read as
// a bug.
$sidecart_total_excl_shipping = (float) $cart->get_total( 'edit' ) - (float) $cart->get_shipping_total() - (float) $cart->get_shipping_tax();
?>
<div class="sc-slot sc-slot--checkout">
	<div class="sc-checkout-totals">
		<div class="sc-checkout-totals__row">
			<span class="sc-checkout-totals__label"><?php esc_html_e( 'Subtotal', 'ecomdrama-side-cart' ); ?></span>
			<span class="sc-checkout-totals__value"><?php wc_cart_totals_subtotal_html(); ?></span>
		</div>

		<?php foreach ( $cart->get_coupons() as $sidecart_code => $sidecart_coupon ) : ?>
			<div class="sc-checkout-totals__row sc-checkout-totals__row--discount">
				<span class="sc-checkout-totals__label"><?php wc_cart_totals_coupon_label( $sidecart_coupon ); ?></span>
				<span class="sc-checkout-totals__value"><?php wc_cart_totals_coupon_html( $sidecart_coupon ); ?></span>
			</div>
		<?php endforeach; ?>

		<?php foreach ( $cart->get_fees() as $sidecart_fee ) : ?>
			<div class="sc-checkout-totals__row sc-checkout-totals__row--fee">
				<span class="sc-checkout-totals__label"><?php echo esc_html( $sidecart_fee->name ); ?></span>
				<span class="sc-checkout-totals__value"><?php wc_cart_totals_fee_html( $sidecart_fee ); ?></span>
			</div>
		<?php endforeach; ?>

		<div class="sc-checkout-totals__row sc-checkout-totals__row--total">
			<span class="sc-checkout-totals__label"><?php esc_html_e( 'Total', 'ecomdrama-side-cart' ); ?></span>
			<span class="sc-checkout-totals__value"><?php echo wp_kses_post( wc_price( $sidecart_total_excl_shipping ) ); ?></span>
		</div>
		<?php
		// "You save X on this order" — a recap under the Total, not a row of
		// the calculation, and only when line prices are discounted too
		// (otherwise it would just repeat the discount rows above).
		$sidecart_cart_savings = Sidecart_Cart_Savings::for_summary( $cart );
		?>
		<?php if ( $sidecart_cart_savings > 0 ) : ?>
			<p class="sc-checkout-totals__savings"><?php echo wp_kses_post( Sidecart_Cart_Savings::summary_html( $sidecart_cart_savings ) ); ?></p>
		<?php endif; ?>
		<span class="sc-checkout-totals__row--total-text"><?php esc_html_e( 'Shipping and taxes calculated at checkout.', 'ecomdrama-side-cart' ); ?></span>
	</div>

	<div class="sc-checkout-buttons">
		<a class="sc-button sc-button--primary" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">
			<?php if ( 'none' !== $sidecart_checkout_icon ) : ?>
				<span
					class="sc-button__icon"
					aria-hidden="true"
					style="--sc-icon-url: url( <?php echo esc_url( SIDECART_PLUGIN_URL . 'assets/images/icons/' . $sidecart_checkout_icon . '.svg' ); ?> );"
				></span>
			<?php endif; ?>
			<span class="sc-button__label">
				<?php esc_html_e( 'Checkout', 'ecomdrama-side-cart' ); ?>
				<?php if ( $sidecart_show_total ) : ?>
					<span class="sc-button__total"><?php echo wp_kses_post( wc_price( $sidecart_total_excl_shipping ) ); ?></span>
				<?php endif; ?>
			</span>
		</a>
	</div>

	<?php
	// Lets a shopper in a large store close the drawer after adding a
	// product and keep browsing (drawer.js closes on data-sc-close-drawer).
	if ( $settings['styling']['continue_button'] ) :
		$sidecart_continue_text = '' !== $settings['styling']['continue_text']
			? $settings['styling']['continue_text']
			: __( 'Continue shopping', 'ecomdrama-side-cart' );
		?>
		<button type="button" class="sc-continue-shopping" data-sc-close-drawer><?php echo esc_html( $sidecart_continue_text ); ?></button>
	<?php endif; ?>
</div>
