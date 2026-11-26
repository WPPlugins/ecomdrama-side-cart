<?php
/**
 * Outputs the drawer's root markup (server-rendered with the current cart
 * state, so the very first page load already shows correct contents without
 * waiting on an AJAX event) and the floating trigger button, once per
 * front-end page via wp_footer.
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Trigger_Renderer {

	/** @var Sidecart_Drawer_Renderer */
	private $drawer_renderer;

	public function __construct( Sidecart_Drawer_Renderer $drawer_renderer ) {
		$this->drawer_renderer = $drawer_renderer;

		add_action( 'wp_footer', array( $this, 'render' ) );
	}

	public function render() {
		if ( is_admin() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		// Same Cart/Checkout exclusion as Sidecart_Assets::enqueue_frontend_assets()
		// — without this, the markup would still render on those pages even
		// though its CSS/JS never loads there, leaving unstyled, non-functional
		// leftovers sitting in the page.
		if ( Sidecart_Assets::is_excluded_frontend_page() ) {
			return;
		}

		$settings = Sidecart_Settings::get_settings();

		if ( ! $settings['general']['enable'] ) {
			return;
		}

		$styling = $settings['styling'];
		?>
		<div
			id="sc-drawer-root"
			class="sc-drawer-root sc-drawer-root--<?php echo esc_attr( $styling['position'] ); ?><?php echo $styling['animation'] ? ' sc-drawer-root--animated' : ''; ?>"
			data-auto-open="<?php echo esc_attr( $settings['general']['auto_open'] ? '1' : '0' ); ?>"
		>
			<div class="sc-drawer-overlay"></div>
			<aside class="sc-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Shopping cart', 'ecomdrama-side-cart' ); ?>">
				<?php echo $this->drawer_renderer->render_body(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- slot templates escape each dynamic part internally. ?>
				<?php $this->maybe_render_variation_modal( $settings ); ?>
			</aside>
		</div>

		<?php if ( $settings['general']['trigger'] && 'theme_icon' !== $settings['general']['trigger_position'] ) : ?>
			<button
				type="button"
				id="sc-trigger"
				class="sc-trigger sc-trigger--<?php echo esc_attr( $settings['general']['trigger_position'] ); ?> sc-trigger--badge-<?php echo esc_attr( $settings['general']['badge_mode'] ); ?>"
				aria-label="<?php esc_attr_e( 'Open cart', 'ecomdrama-side-cart' ); ?>"
			>
				<?php if ( 'none' !== $styling['icon'] ) : ?>
					<span
						class="sc-trigger__icon"
						aria-hidden="true"
						style="--sc-icon-url: url( <?php echo esc_url( SIDECART_PLUGIN_URL . 'assets/images/icons/' . $styling['icon'] . '.svg' ); ?> );"
					></span>
				<?php endif; ?>
				<?php echo $this->drawer_renderer->render_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped internally. ?>
			</button>
		<?php endif; ?>
		<?php
	}

	/**
	 * Empty in-drawer bottom-sheet shell for the Cross Sell slot's "Choose
	 * options" popup (see cross-sell.php + drawer.js) — a static container
	 * printed once per page, filled in by JS via an AJAX-fetched variation
	 * form on demand. Only printed when the Cross Sell slot is enabled,
	 * since that's the only place anything could ever open it.
	 *
	 * Deliberately a child of .sc-drawer (not a page-level layer like a
	 * classic modal) — it slides up from the bottom of the drawer itself and
	 * only dims the drawer, never the storefront behind it, so a shopper
	 * never loses their place on the page they were browsing.
	 *
	 * @param array $settings
	 */
	private function maybe_render_variation_modal( array $settings ) {
		$cross_sell_slot = current(
			array_filter( $settings['slots'], static fn( $slot ) => 'cross_sell' === $slot['key'] )
		);

		if ( ! $cross_sell_slot || empty( $cross_sell_slot['enabled'] ) ) {
			return;
		}
		?>
		<div id="sc-variation-modal" class="sc-variation-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Choose options', 'ecomdrama-side-cart' ); ?>">
			<div class="sc-variation-modal__overlay" data-sc-variation-modal-close></div>
			<div class="sc-variation-modal__sheet">
				<div class="sc-variation-modal__handle" aria-hidden="true"></div>
				<div class="sc-variation-modal__close" data-sc-variation-modal-close aria-label="<?php esc_attr_e( 'Close', 'ecomdrama-side-cart' ); ?>"><?php echo Sidecart_Icons::svg( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, attributes escaped. ?></div>

				<div class="sc-variation-modal__product">
					<div class="sc-variation-modal__product-image"></div>
					<div class="sc-variation-modal__product-name"></div>
				</div>

				<?php
				/**
				 * The injected variation form is WooCommerce's own real
				 * template (table.variations, selects, price/availability,
				 * the submit button) — its default look depends entirely on
				 * WooCommerce's own ".woocommerce"-scoped CSS (assets/css/
				 * woocommerce.css), the same reason the star-rating markup
				 * elsewhere needed it (see Sidecart_Assets::maybe_enqueue_star_rating_style()).
				 * The native <select> elements inside stay in the DOM and
				 * fully functional — drawer.js hides them and builds its own
				 * swatch/pill buttons on top, driving the selects' values
				 * programmatically, so WooCommerce's own matching logic
				 * (assets/js/frontend/add-to-cart-variation.js) never needs
				 * to know the difference.
				 */
				?>
				<div class="sc-variation-modal__body"></div>
			</div>
		</div>
		<?php
	}
}
