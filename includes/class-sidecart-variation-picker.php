<?php
/**
 * The Cross Sell slot's "Choose options" sheet for variable products.
 *
 * Side Cart builds the picker itself from data rather than rendering
 * WooCommerce's variable add-to-cart template: themes and swatch plugins
 * often override that template, which breaks the sheet, and the
 * template lists variations that can't be bought. Only variations that can
 * be bought now are sent (published, priced, purchasable, in stock or on
 * backorder, visible), and only the attribute options some of them use;
 * drawer.js greys out options with no buyable combination left.
 *
 * Adding goes through `add()` with the shopper's choices, so variations
 * with an "Any …" attribute get the chosen value (WooCommerce's AJAX
 * add-to-cart would add them with the value left empty).
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Variation_Picker {

	/**
	 * Variations of a variable product that can be bought now.
	 *
	 * @param WC_Product $product
	 * @return WC_Product_Variation[]
	 */
	public static function buyable_variations( WC_Product $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return array();
		}

		$variations = array();

		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );

			if ( self::is_buyable( $variation ) ) {
				$variations[] = $variation;
			}
		}

		return $variations;
	}

	/**
	 * Can this variable product be bought from the sheet at all? Stops at the
	 * first buyable variation (the card only needs yes / no).
	 *
	 * @param WC_Product $product
	 * @return bool
	 */
	public static function has_buyable_variation( WC_Product $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return false;
		}

		foreach ( $product->get_children() as $child_id ) {
			if ( self::is_buyable( wc_get_product( $child_id ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param mixed $variation
	 * @return bool
	 */
	private static function is_buyable( $variation ) {
		return $variation instanceof WC_Product_Variation
			&& $variation->exists()
			&& $variation->is_purchasable()
			&& $variation->is_in_stock()
			&& '' !== (string) $variation->get_price()
			&& $variation->variation_is_visible();
	}

	/**
	 * Everything the sheet needs: attributes with the options buyable
	 * variations use (in the product's own order), and those variations.
	 *
	 * @param WC_Product $product A variable product.
	 * @return array{attributes:array,variations:array}
	 */
	public static function data( WC_Product $product ) {
		$variations = self::buyable_variations( $product );
		$used       = array();
		$rows       = array();

		foreach ( $variations as $variation ) {
			$attributes = $variation->get_variation_attributes();

			foreach ( $attributes as $key => $value ) {
				// '' = "Any …": every option of that attribute is possible.
				$used[ $key ][ '' === $value ? '*' : (string) $value ] = true;
			}

			$max = $variation->get_max_purchase_quantity();

			$rows[] = array(
				'id'         => $variation->get_id(),
				'attributes' => $attributes,
				'price'      => (float) wc_get_price_to_display( $variation ),
				// Plain text for drawer.js (wc_price() adds tags and &nbsp; / &euro;).
				'price_text' => html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $variation ) ) ), ENT_QUOTES, 'UTF-8' ),
				'price_html' => $variation->get_price_html(),
				'min_qty'    => max( 1, (int) $variation->get_min_purchase_quantity() ),
				'max_qty'    => $max > 0 ? (int) $max : 0,
			);
		}

		$attributes = array();

		foreach ( $product->get_variation_attributes() as $name => $values ) {
			$key     = 'attribute_' . sanitize_title( $name );
			$any     = isset( $used[ $key ]['*'] );
			$options = array();

			foreach ( self::options( $product, $name, (array) $values ) as $value => $label ) {
				if ( $any || isset( $used[ $key ][ (string) $value ] ) ) {
					$options[] = array(
						'value' => (string) $value,
						// Shown as text by drawer.js: no entities.
						'label' => wp_specialchars_decode( $label, ENT_QUOTES ),
					);
				}
			}

			$attributes[] = array(
				'key'     => $key,
				'label'   => wp_specialchars_decode( wc_attribute_label( $name, $product ), ENT_QUOTES ),
				'options' => $options,
			);
		}

		return array(
			'attributes' => $attributes,
			'variations' => $rows,
		);
	}

	/**
	 * An attribute's options as value => label, in the order the product
	 * page shows them (term order for global attributes).
	 *
	 * @param WC_Product $product
	 * @param string     $name   Taxonomy (pa_size) or custom attribute name.
	 * @param string[]   $values
	 * @return array<string,string>
	 */
	private static function options( WC_Product $product, $name, array $values ) {
		$options = array();

		if ( taxonomy_exists( $name ) ) {
			foreach ( wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $values, true ) ) {
					$options[ $term->slug ] = (string) apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $name, $product );
				}
			}

			return $options;
		}

		foreach ( $values as $value ) {
			$options[ $value ] = (string) apply_filters( 'woocommerce_variation_option_name', $value, null, $name, $product );
		}

		return $options;
	}

	/**
	 * Add a variation with the shopper's choices. "Any …" attributes take
	 * the chosen value, which must be one of the product's options.
	 *
	 * @param int   $product_id   Parent product.
	 * @param int   $variation_id
	 * @param float $quantity
	 * @param array $chosen       attribute_* => value.
	 * @return string|WP_Error Cart item key.
	 */
	public static function add( $product_id, $variation_id, $quantity, array $chosen ) {
		$product   = wc_get_product( $product_id );
		$variation = wc_get_product( $variation_id );

		if ( ! $product || ! $product->is_type( 'variable' ) || ! self::is_buyable( $variation ) || $variation->get_parent_id() !== $product->get_id() ) {
			return new WP_Error( 'sidecart_variation_unavailable', __( 'This option is no longer available.', 'ecomdrama-side-cart' ) );
		}

		$allowed = array();

		foreach ( self::data( $product )['attributes'] as $attribute ) {
			$allowed[ $attribute['key'] ] = wp_list_pluck( $attribute['options'], 'value' );
		}

		$data = array();

		foreach ( $variation->get_variation_attributes() as $key => $value ) {
			if ( '' === $value ) {
				$value = isset( $chosen[ $key ] ) ? wc_clean( wp_unslash( (string) $chosen[ $key ] ) ) : '';

				if ( '' === $value || ! in_array( $value, $allowed[ $key ] ?? array(), true ) ) {
					return new WP_Error( 'sidecart_variation_incomplete', __( 'Please choose all options.', 'ecomdrama-side-cart' ) );
				}
			}

			$data[ $key ] = $value;
		}

		// The same check WooCommerce's own add-to-cart runs (stock, other plugins' rules).
		if ( ! apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $data ) ) {
			return new WP_Error( 'sidecart_variation_rejected', '' );
		}

		$key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $data );

		return $key ? $key : new WP_Error( 'sidecart_variation_rejected', '' );
	}
}
