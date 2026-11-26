<?php
/**
 * Optional Slot. Side Cart's own product recommendations: the merchant
 * picks a source (specific products / category / tag),
 * Sidecart_Cross_Sell_Resolver resolves it, this template renders the
 * chosen layout (List / Slider / Grid).
 *
 * Renders nothing at all when there are zero eligible products ("Empty
 * Results": not an empty state — the whole block is absent, including its
 * own top border).
 *
 * @var WC_Cart $cart
 * @var array   $settings
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

$sidecart_cross_sell = $settings['cross_sell'];
$sidecart_products   = Sidecart_Cross_Sell_Resolver::get_products( $cart, $sidecart_cross_sell );

if ( empty( $sidecart_products ) ) {
	return;
}

$title      = $sidecart_cross_sell['title'] ? $sidecart_cross_sell['title'] : __( 'You may also like', 'ecomdrama-side-cart' );
$sidecart_layout     = $sidecart_cross_sell['layout'];
$sidecart_image_size = (int) $settings['styling']['image_size'];

// The Slots/Styling "Product image size" setting (56–80px) is sized for the
// compact List row, whose image box is a similarly small 46px in CSS — but
// Grid and Slider display the same image in a much bigger box (up to
// ~230px wide in Grid), so reusing that small setting there upscaled a
// 56–80px source into a box 2–3x larger and looked blurred. A separate,
// fixed size well above the largest Grid/Slider box keeps the image sharp;
// kept modest (not e.g. 600px) since the drawer never displays it that
// large and a bigger request only costs bandwidth/generation time for no
// visible benefit.
$sidecart_grid_image_size = 300;

/**
 * One product card — shared by all three layouts, only the wrapping
 * container (list row vs. slider/grid card) differs, via $is_list.
 *
 * @param WC_Product $sidecart_product
 * @param array      $sidecart_cross_sell
 * @param int        $sidecart_image_size Requested image resolution — small List
 *                                box uses the shared cart-item setting,
 *                                Grid/Slider use their own larger fixed size.
 * @param bool       $is_list
 */
if ( ! function_exists( 'sidecart_render_cross_sell_card' ) ) {
	function sidecart_render_cross_sell_card( WC_Product $sidecart_product, array $sidecart_cross_sell, $sidecart_image_size, $is_list ) {
		$permalink = $sidecart_product->get_permalink();
		// A variable product counts as in stock only while one of its
		// variations can be bought — the "Choose options" sheet lists only those.
		$in_stock  = $sidecart_product->is_type( 'variable' ) ? Sidecart_Variation_Picker::has_buyable_variation( $sidecart_product ) : $sidecart_product->is_in_stock();
		// Grouped/external products can't be added to the cart from here, so
		// they link to the product page instead. Variable products are
		// handled separately below (they open the variation-picker popup
		// instead of navigating away) — see is_type( 'variable' ) below.
		$needs_product_page = in_array( $sidecart_product->get_type(), array( 'grouped', 'external' ), true );
		?>
		<div class="sc-cross-sell-card<?php echo esc_attr( ( $is_list ? ' sc-cross-sell-card--list' : '' ) . ( ! $in_stock ? ' sc-cross-sell-card--oos' : '' ) ); ?>">
			<?php if ( $sidecart_cross_sell['card_image'] ) : ?>
				<a class="sc-cross-sell-card__image" href="<?php echo esc_url( $permalink ); ?>">
					<?php echo wp_kses_post( $sidecart_product->get_image( array( $sidecart_image_size, $sidecart_image_size ) ) ); ?>
					<?php if ( $sidecart_product->is_on_sale() ) : ?>
						<span class="sc-cross-sell-card__badge" aria-label="<?php esc_attr_e( 'On sale', 'ecomdrama-side-cart' ); ?>">%</span>
					<?php elseif ( ! $in_stock ) : ?>
						<span class="sc-cross-sell-card__overlay"><?php esc_html_e( 'Out of stock', 'ecomdrama-side-cart' ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>

			<div class="sc-cross-sell-card__body">
				<a class="sc-cross-sell-card__name" href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $sidecart_product->get_name() ); ?></a>

				<?php if ( $sidecart_cross_sell['card_rating'] && wc_review_ratings_enabled() && $sidecart_product->get_average_rating() > 0 ) : ?>
					<?php
					/**
					 * Every one of WooCommerce's own .star-rating CSS rules
					 * (assets/css/woocommerce.css) is written as ".woocommerce
					 * .star-rating" — it assumes its markup always sits inside
					 * WC's own ".woocommerce" wrapper div, which the drawer
					 * never has anywhere in its DOM. Without it, only the
					 * plain-text fallback ("Rated 4.5 out of 5") shows, never
					 * the actual stars. Scoped to just this one small wrapper
					 * (not the whole drawer) so none of ".woocommerce"'s many
					 * OTHER rules — buttons, tables, forms — can leak into
					 * anything else Side Cart already styles itself.
					 */
					?>
					<div class="sc-cross-sell-card__rating woocommerce">
						<?php echo wc_get_rating_html( $sidecart_product->get_average_rating() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core helper already escapes. ?>
					</div>
				<?php endif; ?>

				<?php if ( $sidecart_cross_sell['card_description'] && $sidecart_product->get_short_description() ) : ?>
					<p class="sc-cross-sell-card__description"><?php echo esc_html( wp_strip_all_tags( $sidecart_product->get_short_description() ) ); ?></p>
				<?php endif; ?>

				<div class="sc-cross-sell-card__price">
					<?php if ( $sidecart_cross_sell['card_sale_price'] ) : ?>
						<?php echo wp_kses_post( $sidecart_product->get_price_html() ); ?>
					<?php else : ?>
						<?php echo wp_kses_post( wc_price( wc_get_price_to_display( $sidecart_product ) ) ); ?>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $sidecart_cross_sell['card_add_to_cart'] ) : ?>
				<?php if ( ! $in_stock ) : ?>
					<span class="sc-cross-sell-card__button sc-cross-sell-card__button--oos"><?php esc_html_e( 'Out of stock', 'ecomdrama-side-cart' ); ?></span>
				<?php elseif ( $sidecart_product->is_type( 'variable' ) ) : ?>
					<?php
					/**
					 * href still points at the real product page — a plain
					 * left-click opens the popup (see drawer.js), but
					 * middle-click/ctrl-click/JS-disabled all fall back to
					 * normal navigation, same progressive-enhancement
					 * approach as the "theme_icon" trigger interception.
					 */
					?>
					<a
						class="sc-cross-sell-card__button sc-cross-sell-card__button--variable"
						href="<?php echo esc_url( $permalink ); ?>"
						data-sc-open-variation-modal="<?php echo esc_attr( $sidecart_product->get_id() ); ?>"
					>
						<?php esc_html_e( 'Choose options', 'ecomdrama-side-cart' ); ?>
					</a>
				<?php elseif ( $needs_product_page || ! $sidecart_product->is_purchasable() ) : ?>
					<a class="sc-cross-sell-card__button sc-cross-sell-card__button--variable" href="<?php echo esc_url( $permalink ); ?>">
						<?php esc_html_e( 'Choose options', 'ecomdrama-side-cart' ); ?>
					</a>
				<?php else : ?>
					<button
						type="button"
						class="sc-cross-sell-card__button"
						data-sc-add-product="<?php echo esc_attr( $sidecart_product->get_id() ); ?>"
					>
						<?php esc_html_e( 'Add to cart', 'ecomdrama-side-cart' ); ?>
					</button>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
?>
<div class="sc-slot sc-slot--cross-sell">
	<div class="sc-cross-sell__header">
		<span class="sc-cross-sell__title"><?php echo esc_html( $title ); ?></span>
		<?php if ( 'slider' === $sidecart_layout && count( $sidecart_products ) > 1 ) : ?>
			<div class="sc-cross-sell__nav">
				<button type="button" class="sc-cross-sell__arrow sc-cross-sell__arrow--prev" data-sc-cross-sell-prev disabled aria-label="<?php esc_attr_e( 'Previous', 'ecomdrama-side-cart' ); ?>"><?php echo Sidecart_Icons::svg( 'chevron-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?></button>
				<button type="button" class="sc-cross-sell__arrow sc-cross-sell__arrow--next" data-sc-cross-sell-next aria-label="<?php esc_attr_e( 'Next', 'ecomdrama-side-cart' ); ?>"><?php echo Sidecart_Icons::svg( 'chevron-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?></button>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $sidecart_cross_sell['description'] ) : ?>
		<p class="sc-cross-sell__description"><?php echo esc_html( $sidecart_cross_sell['description'] ); ?></p>
	<?php endif; ?>

	<?php if ( 'list' === $sidecart_layout ) : ?>
		<div class="sc-cross-sell__list">
			<?php foreach ( $sidecart_products as $sidecart_product ) : sidecart_render_cross_sell_card( $sidecart_product, $sidecart_cross_sell, $sidecart_image_size, true ); endforeach; ?>
		</div>
	<?php elseif ( 'grid' === $sidecart_layout ) : ?>
		<div class="sc-cross-sell__grid">
			<?php foreach ( $sidecart_products as $sidecart_product ) : sidecart_render_cross_sell_card( $sidecart_product, $sidecart_cross_sell, $sidecart_grid_image_size, false ); endforeach; ?>
		</div>
	<?php else : ?>
		<div class="sc-cross-sell__slider">
			<div class="sc-cross-sell__track" data-sc-cross-sell-track data-index="0">
				<?php foreach ( $sidecart_products as $sidecart_product ) : sidecart_render_cross_sell_card( $sidecart_product, $sidecart_cross_sell, $sidecart_grid_image_size, false ); endforeach; ?>
			</div>
			<?php if ( count( $sidecart_products ) > 1 ) : ?>
				<div class="sc-cross-sell__dots">
					<?php foreach ( $sidecart_products as $sidecart_index => $sidecart_product ) : ?>
						<span class="sc-cross-sell__dot<?php echo esc_attr( 0 === $sidecart_index ? ' is-active' : '' ); ?>"></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
