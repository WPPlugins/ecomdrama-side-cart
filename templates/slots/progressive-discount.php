<?php
/**
 * Optional Slot. Shows Progressive Discount's progress bar and message
 * through Progressive Discount's own calculator and renderer, so the drawer
 * always matches the Cart/Checkout page; Side Cart never computes rewards
 * itself.
 *
 * Every step below fails safe: a missing plugin, no active campaign, a
 * campaign not configured to show in the cart, or an empty render all just
 * `return;` with no wrapper markup — indistinguishable from Progressive
 * Discount not being installed, so the drawer never shows a broken slot.
 *
 * @var WC_Cart $cart
 * @var array   $settings
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'PD_Plugin' ) ) {
	return;
}

$sidecart_pd = PD_Plugin::instance();

if ( ! $sidecart_pd->cart_calculator || ! $sidecart_pd->progress_renderer ) {
	return;
}

$sidecart_context = $sidecart_pd->cart_calculator->get_context( $cart );

if ( ! $sidecart_context ) {
	return;
}

$sidecart_campaign = $sidecart_context['campaign'];

// Side Cart treats the drawer as an extension of the Cart page for this
// display flag — Progressive Discount has no separate "show in drawer"
// setting of its own.
if ( ! $sidecart_campaign->get_show_in_cart() ) {
	return;
}

$sidecart_markup = $sidecart_pd->progress_renderer->render( $sidecart_campaign, $sidecart_context['qualifying_total'], $sidecart_context['payable_subtotal'] );

if ( ! $sidecart_markup ) {
	return;
}
?>
<div class="sc-slot sc-slot--pd">
	<?php echo $sidecart_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- PD_Progress_Renderer escapes each dynamic part internally. ?>
</div>
