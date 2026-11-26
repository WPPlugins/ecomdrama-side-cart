<?php
/**
 * Reads the store's own configured Free Shipping method (via the cart's
 * matched shipping zone) to compute how much more a shopper needs to spend
 * to unlock it — always WooCommerce's real shipping configuration, never an
 * independently configured threshold, so the drawer can't promise free
 * shipping that checkout won't give.
 *
 * There's no single WC core helper for "amount remaining to free shipping",
 * so this mirrors WC_Shipping_Free_Shipping::is_available()'s own
 * subtotal/discount/tax handling to arrive at the same number WooCommerce
 * itself would use to decide availability.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Free_Shipping_Progress {

	/**
	 * @return array{remaining: float, min_amount: float, subtotal: float, met: bool}|null
	 *         Null when there's nothing meaningful to show: no cart, no
	 *         matching shipping zone, no Free Shipping method configured on
	 *         it, or that method isn't actually gated by a minimum amount
	 *         (e.g. "requires: coupon" or "no requirement" — free shipping
	 *         either isn't amount-based at all, or is already unconditional).
	 */
	public static function get_progress() {
		if ( ! WC()->cart || ! class_exists( 'WC_Shipping_Zones' ) ) {
			return null;
		}

		$packages = WC()->cart->get_shipping_packages();

		if ( empty( $packages ) ) {
			return null;
		}

		$package = reset( $packages );
		$zone    = WC_Shipping_Zones::get_zone_matching_package( $package );

		if ( ! $zone ) {
			return null;
		}

		$free_shipping = null;

		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( $method instanceof WC_Shipping_Free_Shipping ) {
				$free_shipping = $method;
				break;
			}
		}

		if ( ! $free_shipping ) {
			return null;
		}

		if ( ! in_array( $free_shipping->requires, array( 'min_amount', 'either', 'both' ), true ) ) {
			return null;
		}

		$min_amount = (float) $free_shipping->min_amount;

		if ( $min_amount <= 0 ) {
			return null;
		}

		$subtotal = (float) WC()->cart->get_displayed_subtotal();

		if ( 'no' === $free_shipping->ignore_discounts ) {
			$subtotal -= (float) WC()->cart->get_discount_total();

			if ( WC()->cart->display_prices_including_tax() ) {
				$subtotal -= (float) WC()->cart->get_discount_tax();
			}
		}

		$subtotal = round( $subtotal, wc_get_price_decimals() );

		return array(
			'remaining'  => max( 0, $min_amount - $subtotal ),
			'min_amount' => $min_amount,
			'subtotal'   => $subtotal,
			'met'        => $subtotal >= $min_amount,
		);
	}
}
