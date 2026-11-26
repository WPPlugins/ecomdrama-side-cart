<?php
/**
 * Optional Slot. Native WooCommerce coupons only — no independent coupon
 * logic. Renders nothing when coupons are disabled
 * store-wide (woocommerce_coupons_enabled filter), matching how WooCommerce
 * itself hides coupon UI in that case.
 *
 * Applied coupons are NOT listed here — they already show as their own
 * discount row in the Checkout & Totals slot (wc_cart_totals_coupon_html(),
 * see checkout.php), which also carries WooCommerce's own "[Remove]" link
 * for that coupon (intercepted by drawer.js so it removes via AJAX instead
 * of navigating to the Cart page). Listing them again here would just be a
 * second, redundant place showing the same thing.
 *
 * @var WC_Cart $cart
 * @var array   $settings
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

if ( ! wc_coupons_enabled() ) {
	return;
}

$sidecart_coupon_label = $settings['styling']['coupon_label'] ? $settings['styling']['coupon_label'] : __( 'Add your discount code', 'ecomdrama-side-cart' );
?>
<div class="sc-slot sc-slot--coupon">
	<details class="sc-coupon-details">
		<summary class="sc-coupon-summary">
			<span class="sc-coupon-summary__label"><?php echo esc_html( $sidecart_coupon_label ); ?></span>
			<span class="sc-coupon-summary__arrow" aria-hidden="true"><?php echo Sidecart_Icons::svg( 'chevron-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?></span>
		</summary>
		<div class="sc-coupon-body">
			<form class="sc-coupon-form">
				<input
					type="text"
					class="sc-coupon-form__input"
					placeholder="<?php esc_attr_e( 'Code', 'ecomdrama-side-cart' ); ?>"
					aria-label="<?php esc_attr_e( 'Code', 'ecomdrama-side-cart' ); ?>"
				/>
				<button type="submit" class="sc-coupon-form__submit">
					<?php esc_html_e( 'Apply', 'ecomdrama-side-cart' ); ?>
				</button>
			</form>
			<p class="sc-coupon-form__message" aria-live="polite"></p>
		</div>
	</details>
</div>
