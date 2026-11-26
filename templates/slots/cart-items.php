<?php
/**
 * System Slot — always rendered (see Sidecart_Settings::SYSTEM_SLOTS).
 *
 * Mirrors WooCommerce's own templates/cart/mini-cart.php for the
 * data-gathering (same filters, so themes/plugins that already customize
 * mini-cart item display via 'woocommerce_cart_item_*' filters keep working
 * here too), but with an editable quantity stepper and Side Cart's own
 * remove control instead of the mini-cart's static "qty × price" line —
 * this is a management surface, not just a summary.
 *
 * @var WC_Cart $cart
 * @var array   $settings
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

$sidecart_image_size = (int) $settings['styling']['image_size'];
?>
<div class="sc-slot sc-slot--items">
	<ul class="sc-cart-items">
		<?php
		foreach ( $cart->get_cart() as $sidecart_cart_item_key => $sidecart_cart_item ) {
			$sidecart_product = apply_filters( 'woocommerce_cart_item_product', $sidecart_cart_item['data'], $sidecart_cart_item, $sidecart_cart_item_key );

			if ( ! $sidecart_product || ! $sidecart_product->exists() || $sidecart_cart_item['quantity'] <= 0 ) {
				continue;
			}

			if ( ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $sidecart_cart_item, $sidecart_cart_item_key ) ) {
				continue;
			}

			// For variations, WooCommerce's own get_name() bakes the attribute
			// values into the string itself (e.g. "Product - Red, S") — self-healed
			// back onto post_title on every read (see
			// WC_Product_Variation_Data_Store_CPT::generate_product_title()), so it
			// can't be changed by editing the post directly. Since the drawer
			// always shows the full attribute breakdown below the name (see the
			// woocommerce_is_attribute_in_product_name bypass a few lines down),
			// repeating those same values in the name is redundant — use the
			// parent product's plain name here instead.
			$sidecart_item_name = $sidecart_product->get_name();

			if ( $sidecart_product instanceof WC_Product_Variation ) {
				$sidecart_parent_product = wc_get_product( $sidecart_product->get_parent_id() );

				if ( $sidecart_parent_product ) {
					$sidecart_item_name = $sidecart_parent_product->get_name();
				}
			}

			$sidecart_name       = apply_filters( 'woocommerce_cart_item_name', $sidecart_item_name, $sidecart_cart_item, $sidecart_cart_item_key );
			$sidecart_thumbnail  = apply_filters( 'woocommerce_cart_item_thumbnail', $sidecart_product->get_image( array( $sidecart_image_size, $sidecart_image_size ) ), $sidecart_cart_item, $sidecart_cart_item_key );
			$sidecart_permalink  = apply_filters( 'woocommerce_cart_item_permalink', $sidecart_product->is_visible() ? $sidecart_product->get_permalink( $sidecart_cart_item ) : '', $sidecart_cart_item, $sidecart_cart_item_key );
			$sidecart_line_price = apply_filters( 'woocommerce_cart_item_subtotal', $cart->get_product_subtotal( $sidecart_product, $sidecart_cart_item['quantity'] ), $sidecart_cart_item, $sidecart_cart_item_key );
			$sidecart_max_qty    = $sidecart_product->get_max_purchase_quantity();

			// Locked lines (e.g. gifts) get no quantity stepper and no remove control.
			$sidecart_is_locked  = Sidecart_Cart_Ajax::is_locked_item( $sidecart_cart_item, $sidecart_cart_item_key );

			// Struck-through regular price + "Save X" whenever the line costs
			// less than its regular price — a sale price, a bundle discount or
			// any other price change (see Sidecart_Cart_Savings). If the subtotal
			// markup already carries its own struck-through price (e.g. Smart
			// Cross Sell's bundle lines), it is not repeated here.
			$sidecart_regular_price_line = '';
			$sidecart_savings_line       = '';
			$sidecart_line_savings       = Sidecart_Cart_Savings::for_line( $cart, $sidecart_cart_item, $sidecart_cart_item_key );

			if ( $sidecart_line_savings ) {
				$sidecart_savings_line = wc_price( $sidecart_line_savings['savings'] );

				if ( false === strpos( $sidecart_line_price, '<del' ) ) {
					$sidecart_regular_price_line = wc_price( $sidecart_line_savings['regular'] );
				}
			}
			?>
			<li class="sc-cart-item" data-cart-item-key="<?php echo esc_attr( $sidecart_cart_item_key ); ?>">
				<div class="sc-cart-item__image">
					<?php if ( $sidecart_permalink ) : ?>
						<a href="<?php echo esc_url( $sidecart_permalink ); ?>"><?php echo wp_kses_post( $sidecart_thumbnail ); ?></a>
					<?php else : ?>
						<?php echo wp_kses_post( $sidecart_thumbnail ); ?>
					<?php endif; ?>
				</div>

				<div class="sc-cart-item__body">
					<div class="sc-cart-item__name">
						<?php if ( $sidecart_permalink ) : ?>
							<a href="<?php echo esc_url( $sidecart_permalink ); ?>"><?php echo wp_kses_post( $sidecart_name ); ?></a>
						<?php else : ?>
							<?php echo wp_kses_post( $sidecart_name ); ?>
						<?php endif; ?>
					</div>

					<?php
					/**
					 * Fires after a cart line's name in the drawer — the drawer's
					 * counterpart of WooCommerce's woocommerce_after_cart_item_name.
					 *
					 * @param array  $sidecart_cart_item
					 * @param string $sidecart_cart_item_key
					 */
					do_action( 'sidecart_after_cart_item_name', $sidecart_cart_item, $sidecart_cart_item_key );
					?>

					<?php
				// The drawer is a compact context — unlike the classic Cart
				// page, always show variation attributes even when their
				// value already appears in the variation's own display name
				// (e.g. "Red" in "Product - Red, S"). Scoped tightly around
				// this one call (added, then immediately removed) so it
				// never leaks into the real Cart page or mini-cart widgets
				// elsewhere on the same page/request, which should keep
				// WooCommerce's own "don't repeat the name" behaviour.
				add_filter( 'woocommerce_is_attribute_in_product_name', '__return_false' );
				echo wc_get_formatted_cart_item_data( $sidecart_cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core helper already escapes each part.
				remove_filter( 'woocommerce_is_attribute_in_product_name', '__return_false' );
				?>


					<div class="sc-cart-item__controls">
						<?php if ( ! $sidecart_is_locked ) : ?>
						<div class="sc-qty-stepper" data-cart-item-key="<?php echo esc_attr( $sidecart_cart_item_key ); ?>">
							<button type="button" class="sc-qty-stepper__button sc-qty-stepper__button--minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'ecomdrama-side-cart' ); ?>"><?php echo Sidecart_Icons::svg( 'minus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?></button>
							<input
								type="number"
								class="sc-qty-stepper__input"
								value="<?php echo esc_attr( $sidecart_cart_item['quantity'] ); ?>"
								min="1"
								<?php echo $sidecart_max_qty > 0 ? 'max="' . esc_attr( $sidecart_max_qty ) . '"' : ''; ?>
								inputmode="numeric"
							/>
							<button type="button" class="sc-qty-stepper__button sc-qty-stepper__button--plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'ecomdrama-side-cart' ); ?>"><?php echo Sidecart_Icons::svg( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?></button>
						</div>

						<div
							class="sc-cart-item__remove"
							data-cart-item-key="<?php echo esc_attr( $sidecart_cart_item_key ); ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s from cart', 'ecomdrama-side-cart' ), wp_strip_all_tags( $sidecart_name ) ) ); ?>"
						>
						<?php echo Sidecart_Icons::svg( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<div class="sc-cart-item__price">
					<?php if ( $sidecart_regular_price_line ) : ?>
						<span class="sc-cart-item__price--regular"><?php echo wp_kses_post( $sidecart_regular_price_line ); ?></span>
					<?php endif; ?>
					<span class="sc-cart-item__price--current"><?php echo wp_kses_post( $sidecart_line_price ); ?></span>
					<?php if ( $sidecart_savings_line ) : ?>
						<span class="sc-cart-item__price--savings">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: formatted savings amount, e.g. "€5.00" */
									__( 'Save %s', 'ecomdrama-side-cart' ),
									wp_strip_all_tags( $sidecart_savings_line )
								)
							);
							?>
						</span>
					<?php endif; ?>
				</div>
			</li>
			<?php
		}
		?>
	</ul>
</div>
