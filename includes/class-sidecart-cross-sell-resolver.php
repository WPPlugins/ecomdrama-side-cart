<?php
/**
 * Pure product-selection logic for the Cross Sell slot: Source -> Filter
 * (exclude cart items / out-of-stock) -> Sort -> Limit, entirely via
 * wc_get_products() query args rather than post-fetch filtering, so this is
 * a single, efficient query per drawer render — no reimplemented catalog
 * logic, no separate "fetch everything then trim in PHP" pass.
 *
 * No recommendation engine: the merchant picks the source, this resolves it.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Cross_Sell_Resolver {

	/**
	 * @param WC_Cart $cart
	 * @param array   $settings The 'cross_sell' sub-array from Sidecart_Settings.
	 * @return WC_Product[] Never more than $settings['max_products'], never
	 *                       empty-but-truthy — an empty array means "hide the
	 *                       whole slot" (see templates/slots/cross-sell.php).
	 */
	public static function get_products( WC_Cart $cart, array $settings ) {
		$source = $settings['source'];

		if ( in_array( $source, array( 'specific', 'category', 'tag' ), true ) && empty( $settings['source_ids'] ) ) {
			return array();
		}

		$args = array(
			'status' => 'publish',
			'limit'  => (int) $settings['max_products'],
			'return' => 'objects',
		);

		if ( ! empty( $settings['exclude_out_of_stock'] ) ) {
			$args['stock_status'] = 'instock';
		}

		$exclude_ids = ! empty( $settings['exclude_in_cart'] ) ? self::get_cart_product_ids( $cart ) : array();

		if ( 'specific' === $source ) {
			// wc_get_products() silently ignores 'post__not_in' whenever
			// 'include' (-> post__in) is also set — so for this
			// source the cart-exclusion has to happen by filtering the id
			// list itself, before it ever becomes 'include', rather than as
			// a separate query constraint.
			$include = $exclude_ids ? array_diff( $settings['source_ids'], $exclude_ids ) : $settings['source_ids'];

			if ( empty( $include ) ) {
				return array();
			}

			$args['include'] = array_values( $include );
		} elseif ( $exclude_ids ) {
			$args['post__not_in'] = $exclude_ids;
		}

		if ( 'category' === $source ) {
			$args['category'] = self::term_ids_to_slugs( $settings['source_ids'], 'product_cat' );

			if ( empty( $args['category'] ) ) {
				return array(); // every configured category was deleted/invalid.
			}
		} elseif ( 'tag' === $source ) {
			$args['tag'] = self::term_ids_to_slugs( $settings['source_ids'], 'product_tag' );

			if ( empty( $args['tag'] ) ) {
				return array();
			}
		}

		switch ( $settings['order'] ) {
			case 'price_asc':
				$args['orderby'] = 'price';
				$args['order']   = 'ASC';
				break;

			case 'price_desc':
				$args['orderby'] = 'price';
				$args['order']   = 'DESC';
				break;

			case 'random':
				$args['orderby'] = 'rand';
				break;

			default:
				// 'default' and 'manual' both preserve the picker's own list
				// order for Specific Products — there's no other inherent
				// order to fall back to, and re-fetching in date order would
				// silently scramble a hand-picked list. No effect on
				// category/tag sources, which have no picker order to keep.
				if ( 'specific' === $source ) {
					$args['orderby'] = 'post__in';
				}
		}

		$products = wc_get_products( $args );

		// Extra safety net for catalog-visibility edge cases (a picked/tagged
		// product later hidden from the catalog, or password-protected) that
		// the query args above don't cover — is_visible() is the same check
		// WooCommerce's own shop loop uses. Applied after the query rather
		// than folded into it, so this stays a plain array filter rather than
		// duplicating WC_Query's product_visibility tax_query construction;
		// the tradeoff is that a hidden product still counts against the
		// query's own 'limit', so the result can occasionally come back
		// shorter than max_products even when another eligible product
		// exists beyond it — accepted as a rare, low-stakes edge case.
		return array_values(
			array_filter(
				$products,
				static function ( $product ) {
					return $product instanceof WC_Product && $product->is_visible();
				}
			)
		);
	}

	/**
	 * @param WC_Cart $cart
	 * @return int[]
	 */
	private static function get_cart_product_ids( WC_Cart $cart ) {
		$ids = array();

		foreach ( $cart->get_cart() as $cart_item ) {
			$ids[] = (int) $cart_item['product_id'];
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * wc_get_products()'s 'category'/'tag' args take slugs, not term IDs —
	 * the admin picker stores IDs (stable if a term is later renamed), so
	 * this resolves them at read time.
	 *
	 * @param int[]  $term_ids
	 * @param string $taxonomy
	 * @return string[]
	 */
	private static function term_ids_to_slugs( array $term_ids, $taxonomy ) {
		$slugs = array();

		foreach ( $term_ids as $term_id ) {
			$slug = get_term_field( 'slug', (int) $term_id, $taxonomy );

			if ( ! is_wp_error( $slug ) && $slug ) {
				$slugs[] = $slug;
			}
		}

		return $slugs;
	}
}
