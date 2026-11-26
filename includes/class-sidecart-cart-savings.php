<?php
/**
 * How much the customer saves — per cart line and for the whole cart — for
 * the drawer's struck-through prices, "Save X" lines and the "You save X on
 * this order" summary under the Total.
 *
 * Deliberately generic: a line saves whenever its current price is below
 * the product's regular price, whatever lowered it (a sale price, a Smart
 * Cross Sell bundle discount, any other pricing plugin), and the cart adds
 * every coupon (Progressive Discount's reward coupon included) and negative
 * fee on top. Side Cart never needs to know which plugin gave the discount.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Cart_Savings {

	/**
	 * Regular vs. current line total as the cart displays them (incl./excl.
	 * tax per store settings), or null when the line saves nothing. Locked
	 * lines (gifts) are skipped — their "saving" is the gift itself, already
	 * shown by its own badge and 0 price.
	 *
	 * @param WC_Cart $cart
	 * @param array   $cart_item
	 * @param string  $cart_item_key
	 * @return array{regular:float,current:float,savings:float}|null
	 */
	public static function for_line( WC_Cart $cart, array $cart_item, $cart_item_key ) {
		$product = $cart_item['data'] ?? null;

		if ( ! $product instanceof WC_Product || '' === $product->get_regular_price() || Sidecart_Cart_Ajax::is_locked_item( $cart_item, $cart_item_key ) ) {
			return null;
		}

		$quantity = (int) $cart_item['quantity'];
		$regular  = self::display_price( $cart, $product, (float) $product->get_regular_price(), $quantity );
		$current  = self::display_price( $cart, $product, (float) $product->get_price(), $quantity );
		$savings  = round( $regular - $current, wc_get_price_decimals() );

		if ( $savings <= 0 ) {
			return null;
		}

		return array(
			'regular' => $regular,
			'current' => $current,
			'savings' => $savings,
		);
	}

	/**
	 * Total saving: every line's saving + coupon discounts + negative fees.
	 *
	 * @param WC_Cart $cart
	 * @return float
	 */
	public static function for_cart( WC_Cart $cart ) {
		return round( self::lines_total( $cart ) + self::discount_rows_total( $cart ), wc_get_price_decimals() );
	}

	/**
	 * Total saving to show as the "You save X on this order" summary under
	 * the Total, or 0 when it would only repeat what the totals already list:
	 * coupons and negative fees have their own rows, so the summary is only
	 * shown when lines are discounted too (sale prices, bundle discounts) —
	 * and then with the full amount, those rows included.
	 *
	 * @param WC_Cart $cart
	 * @return float
	 */
	public static function for_summary( WC_Cart $cart ) {
		return self::lines_total( $cart ) > 0 ? self::for_cart( $cart ) : 0.0;
	}

	/**
	 * @param WC_Cart $cart
	 * @return float Sum of every line's saving (see for_line()).
	 */
	private static function lines_total( WC_Cart $cart ) {
		$total = 0.0;

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			$line   = self::for_line( $cart, $cart_item, $cart_item_key );
			$total += $line ? $line['savings'] : 0;
		}

		return $total;
	}

	/**
	 * @param WC_Cart $cart
	 * @return float Coupon discounts + negative fees, as displayed (with tax when prices display with tax).
	 */
	private static function discount_rows_total( WC_Cart $cart ) {
		$including_tax = $cart->display_prices_including_tax();
		$total         = (float) $cart->get_discount_total() + ( $including_tax ? (float) $cart->get_discount_tax() : 0 );

		foreach ( $cart->get_fees() as $fee ) {
			if ( $fee->total < 0 ) {
				$total += abs( (float) $fee->total + ( $including_tax ? (float) $fee->tax : 0 ) );
			}
		}

		return $total;
	}

	/**
	 * Summary text, e.g. "You save 494,00 € on this order".
	 *
	 * @param float $amount
	 * @return string HTML.
	 */
	public static function summary_html( $amount ) {
		/* translators: %s: formatted amount saved. */
		$text = sprintf( esc_html__( 'You save %s on this order', 'ecomdrama-side-cart' ), wp_kses_post( wc_price( $amount ) ) );

		/**
		 * Filters the "You save X on this order" summary markup.
		 *
		 * @param string $text   Escaped HTML.
		 * @param float  $amount Amount saved.
		 */
		return (string) apply_filters( 'sidecart_cart_savings_summary_html', $text, $amount );
	}

	/**
	 * @param WC_Cart    $cart
	 * @param WC_Product $product
	 * @param float      $price Price as entered (with or without tax per store settings).
	 * @param int        $quantity
	 * @return float
	 */
	private static function display_price( WC_Cart $cart, WC_Product $product, $price, $quantity ) {
		$args = array(
			'qty'   => $quantity,
			'price' => $price,
		);

		return (float) ( $cart->display_prices_including_tax()
			? wc_get_price_including_tax( $product, $args )
			: wc_get_price_excluding_tax( $product, $args ) );
	}
}
