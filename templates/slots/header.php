<?php
/**
 * System Slot — always rendered (see Sidecart_Settings::SYSTEM_SLOTS).
 *
 * @var WC_Cart $cart
 * @var array   $settings
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

$sidecart_header_title = $settings['styling']['header_title'] ? $settings['styling']['header_title'] : __( 'Your cart', 'ecomdrama-side-cart' );
$sidecart_item_count   = $cart->get_cart_contents_count();
?>
<div class="sc-slot--header">
	<h2 class="sc-drawer-title">
		<?php echo esc_html( $sidecart_header_title ); ?>
		<?php if ( $sidecart_item_count > 0 ) : ?>
			<span class="sc-drawer-title__count">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of products in the cart */
						_n( '(%d product)', '(%d products)', $sidecart_item_count, 'ecomdrama-side-cart' ),
						$sidecart_item_count
					)
				);
				?>
			</span>
		<?php endif; ?>
	</h2>
	<div class="sc-drawer-close" aria-label="<?php esc_attr_e( 'Close cart', 'ecomdrama-side-cart' ); ?>">
		<?php echo Sidecart_Icons::svg( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?>
	</div>
</div>
