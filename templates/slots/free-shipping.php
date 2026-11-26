<?php
/**
 * Optional Slot. Renders nothing when there's no real, amount-based Free
 * Shipping method configured on the cart's matching shipping zone — it
 * always reflects WooCommerce's actual configuration, never an
 * independently invented threshold, so "nothing configured" and
 * "plugin not installed" look identical here by design.
 *
 * @var WC_Cart $cart
 * @var array   $settings
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

$sidecart_progress = Sidecart_Free_Shipping_Progress::get_progress();

if ( ! $sidecart_progress ) {
	return;
}
?>
<div class="sc-slot sc-slot--free-shipping">
	<?php if ( $sidecart_progress['met'] ) : ?>
		<p class="sc-free-shipping__message sc-free-shipping__message--met">
			<?php esc_html_e( 'You’ve unlocked FREE shipping!', 'ecomdrama-side-cart' ); ?>
		</p>
	<?php else : ?>
		<p class="sc-free-shipping__message">
			<?php
			echo wp_kses_post(
				sprintf(
					/* translators: %s: amount remaining, already formatted as a WooCommerce price */
					__( 'Add %s more to get free shipping', 'ecomdrama-side-cart' ),
					wc_price( $sidecart_progress['remaining'] )
				)
			);
			?>
		</p>
	<?php endif; ?>
	<div class="sc-free-shipping__bar">
		<div
			class="sc-free-shipping__bar-fill"
			style="width: <?php echo esc_attr( min( 100, round( ( $sidecart_progress['subtotal'] / $sidecart_progress['min_amount'] ) * 100 ) ) ); ?>%"
		></div>
	</div>
</div>
