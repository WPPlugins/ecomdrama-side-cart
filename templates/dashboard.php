<?php
/**
 * The "EcomDrama" landing page: what the plugins do, the plugin shelf and a
 * rating request. No statistics — numbers belong on each plugin's own
 * screens. Rendered by Sidecart_Ecosystem_Menu::render_dashboard().
 *
 * @var array  $installed_plugins Entries from the 'ecomdrama_installed_plugins' filter.
 * @var string $site_host
 * @var string $wc_version
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

// Category tag per known plugin slug, shown on the shelf cards only.
$sidecart_plugin_tags = array(
	'side-cart'             => __( 'Cart · Drawer', 'ecomdrama-side-cart' ),
	'progressive-discount'  => __( 'Cart · Rewards', 'ecomdrama-side-cart' ),
	'smart-cross-sell'      => __( 'Product · Upsell', 'ecomdrama-side-cart' ),
	'converting-checkout'   => __( 'Checkout · Layouts', 'ecomdrama-side-cart' ),
	'ecomdrama-analytics'   => __( 'Store · Reports', 'ecomdrama-side-cart' ),
);

$sidecart_logo_url   = SIDECART_PLUGIN_URL . 'assets/images/Ecom-Drama-icon.png';
$sidecart_ecomdrama_url = Sidecart_Catalog::with_utm( 'https://ecomdrama.com/', 'dashboard' );
$sidecart_docs_url      = Sidecart_Catalog::with_utm( 'https://ecomdrama.com/documentation/', 'dashboard' );
$sidecart_support_url   = Sidecart_Catalog::with_utm( 'https://ecomdrama.com/support/', 'dashboard' );
$sidecart_signup_url    = Sidecart_Catalog::with_utm( 'https://ecomdrama.com/#ecomdrama-signup', 'dashboard' );
$sidecart_review_url    = 'https://wordpress.org/support/plugin/ecomdrama-side-cart/reviews/#new-post';

// The shelf: every EcomDrama plugin from the catalog; the ones active on
// this site (they register into 'ecomdrama_installed_plugins') link to
// their settings, the others to their page on ecomdrama.com.
$sidecart_installed = array();
foreach ( $installed_plugins as $sidecart_plugin ) {
	$sidecart_installed[ $sidecart_plugin['slug'] ] = $sidecart_plugin;
}
$sidecart_catalog = Sidecart_Catalog::get_for( '', 'dashboard' );
?>
<div class="wrap sc-dashboard-page">
	<?php // Admin notices are placed here by WordPress, above the page. ?>
	<hr class="wp-header-end">

	<div class="sc-dashboard__toolbar">
		<div class="sc-dashboard__brand">
			<img class="sc-dashboard__logo" src="<?php echo esc_url( $sidecart_logo_url ); ?>" alt="" />
			<div class="sc-dashboard__brand-text">
				<div class="sc-dashboard__brand-name"><?php esc_html_e( 'EcomDrama', 'ecomdrama-side-cart' ); ?></div>
				<div class="sc-dashboard__brand-meta">
					<?php
					printf(
						/* translators: 1: site domain, 2: WooCommerce version */
						esc_html__( '%1$s · WooCommerce %2$s', 'ecomdrama-side-cart' ),
						esc_html( $site_host ),
						esc_html( $wc_version )
					);
					?>
				</div>
			</div>
		</div>
		<div class="sc-dashboard__actions">
			<?php if ( class_exists( 'EDL_Admin' ) ) : ?>
				<a class="sc-dashboard__btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . EDL_Admin::PAGE_SLUG ) ); ?>"><?php esc_html_e( 'License', 'ecomdrama-side-cart' ); ?></a>
			<?php endif; ?>
			<a class="sc-dashboard__btn" href="<?php echo esc_url( $sidecart_docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Docs', 'ecomdrama-side-cart' ); ?></a>
			<a class="sc-dashboard__btn" href="<?php echo esc_url( $sidecart_support_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'ecomdrama-side-cart' ); ?></a>
		</div>
	</div>

	<div class="sc-dashboard__rate">
		<span class="sc-dashboard__rate-stars" aria-hidden="true">★★★★★</span>
		<p class="sc-dashboard__rate-text"><?php esc_html_e( 'Enjoying Side Cart? A rating on WordPress.org helps other stores find it — and keeps it free.', 'ecomdrama-side-cart' ); ?></p>
		<a class="sc-dashboard__btn sc-dashboard__btn--primary" href="<?php echo esc_url( $sidecart_review_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Rate Side Cart', 'ecomdrama-side-cart' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'ecomdrama-side-cart' ); ?></span></a>
	</div>

	<div class="sc-dashboard__hero">
		<div class="sc-dashboard__hero-main">
			<div class="sc-dashboard__eyebrow"><?php esc_html_e( 'A toolkit for the whole shopping journey', 'ecomdrama-side-cart' ); ?></div>
			<h1 class="sc-dashboard__hero-title"><?php esc_html_e( 'Your shop already looks great. EcomDrama makes it convert like it does.', 'ecomdrama-side-cart' ); ?></h1>
			<p class="sc-dashboard__hero-body">
				<?php esc_html_e( 'EcomDrama is one toolkit for that room. A drawer instead of a dead-end page, a reward ladder the shopper can actually see, an offer that arrives while the card is still in hand. The plugins share one visual language and know about each other, so they never stack two nudges on the same shopper.', 'ecomdrama-side-cart' ); ?>
			</p>
			<div class="sc-dashboard__hero-actions">
				<a class="sc-dashboard__btn sc-dashboard__btn--primary" href="<?php echo esc_url( $sidecart_ecomdrama_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more', 'ecomdrama-side-cart' ); ?></a>
			</div>
		</div>
		<div class="sc-dashboard__hero-features">
			<div class="sc-dashboard__feature sc-dashboard__feature--azure">
				<div class="sc-dashboard__feature-title"><?php esc_html_e( "Add, don't discount", 'ecomdrama-side-cart' ); ?></div>
				<div class="sc-dashboard__feature-body"><?php esc_html_e( 'The ladder rewards a bigger basket instead of shaving margin off the one you already had.', 'ecomdrama-side-cart' ); ?></div>
			</div>
			<div class="sc-dashboard__feature sc-dashboard__feature--plum">
				<div class="sc-dashboard__feature-title"><?php esc_html_e( 'Never break the flow', 'ecomdrama-side-cart' ); ?></div>
				<div class="sc-dashboard__feature-body"><?php esc_html_e( 'Variations, cross-sell and quantity all resolve inside the drawer — no reload, no lost place.', 'ecomdrama-side-cart' ); ?></div>
			</div>
			<div class="sc-dashboard__feature sc-dashboard__feature--olive">
				<div class="sc-dashboard__feature-title"><?php esc_html_e( 'Looks like your shop', 'ecomdrama-side-cart' ); ?></div>
				<div class="sc-dashboard__feature-body"><?php esc_html_e( 'Your colours, icons and texts, set in one place with a live preview. No builder, no template overrides.', 'ecomdrama-side-cart' ); ?></div>
			</div>
		</div>
	</div>

	<div class="sc-dashboard__split">
		<div class="sc-dashboard__steps">
			<div class="sc-dashboard__section-eyebrow"><?php esc_html_e( 'Three moments, one bigger order', 'ecomdrama-side-cart' ); ?></div>
			<div class="sc-dashboard__steps-grid">
				<div class="sc-dashboard__step">
					<div class="sc-dashboard__step-num">01</div>
					<div class="sc-dashboard__step-title"><?php esc_html_e( 'The drawer opens', 'ecomdrama-side-cart' ); ?></div>
					<div class="sc-dashboard__step-body"><?php esc_html_e( 'Add to cart slides the cart out instead of navigating away. The shopper is still on the product they liked.', 'ecomdrama-side-cart' ); ?></div>
				</div>
				<div class="sc-dashboard__step">
					<div class="sc-dashboard__step-num">02</div>
					<div class="sc-dashboard__step-title"><?php esc_html_e( 'The ladder shows the gap', 'ecomdrama-side-cart' ); ?> <span class="sc-dashboard__step-with"><?php esc_html_e( 'with Progressive Discount', 'ecomdrama-side-cart' ); ?></span></div>
					<div class="sc-dashboard__step-body"><?php esc_html_e( '"14 € to 10% off" is a concrete task, and the bar moves as the basket does.', 'ecomdrama-side-cart' ); ?></div>
				</div>
				<div class="sc-dashboard__step">
					<div class="sc-dashboard__step-num">03</div>
					<div class="sc-dashboard__step-title"><?php esc_html_e( 'Cross-sell closes it', 'ecomdrama-side-cart' ); ?></div>
					<div class="sc-dashboard__step-body"><?php esc_html_e( '"You may also like" offers something in that price gap — added in place, variations included.', 'ecomdrama-side-cart' ); ?></div>
				</div>
			</div>
		</div>
		<div class="sc-dashboard__together">
			<div class="sc-dashboard__section-eyebrow"><?php esc_html_e( 'Better together', 'ecomdrama-side-cart' ); ?></div>
			<ul class="sc-dashboard__together-list">
				<li>
					<a href="<?php echo esc_url( Sidecart_Catalog::with_utm( 'https://ecomdrama.com/plugins/progressive-discount/', 'dashboard' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Progressive Discount', 'ecomdrama-side-cart' ); ?></a>
					<span><?php esc_html_e( 'Its reward bar shows inside the drawer, so shoppers see what the next item unlocks.', 'ecomdrama-side-cart' ); ?></span>
				</li>
				<li>
					<a href="<?php echo esc_url( Sidecart_Catalog::with_utm( 'https://ecomdrama.com/plugins/smart-cross-sell/', 'dashboard' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Smart Cross Sell', 'ecomdrama-side-cart' ); ?></a>
					<span><?php esc_html_e( 'Bundles on the product page; their gifts stay locked in the drawer.', 'ecomdrama-side-cart' ); ?></span>
				</li>
				<li>
					<a href="<?php echo esc_url( Sidecart_Catalog::with_utm( 'https://ecomdrama.com/plugins/ecomdrama-analytics/', 'dashboard' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'EcomDrama Analytics', 'ecomdrama-side-cart' ); ?></a>
					<span><?php esc_html_e( 'Shows what the drawer’s cross sell really sells. Free with a paid EcomDrama licence.', 'ecomdrama-side-cart' ); ?></span>
				</li>
			</ul>
		</div>
	</div>

	<div class="sc-dashboard__shelf">
		<div class="sc-dashboard__shelf-head">
			<div class="sc-dashboard__shelf-title"><?php esc_html_e( 'The EcomDrama shelf', 'ecomdrama-side-cart' ); ?></div>
			<div class="sc-dashboard__shelf-count">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: number of active EcomDrama plugins, 2: number of EcomDrama plugins */
						_n( '%1$d of %2$d active', '%1$d of %2$d active', count( $sidecart_catalog['items'] ), 'ecomdrama-side-cart' ),
						count( array_intersect_key( $sidecart_installed, array_flip( wp_list_pluck( $sidecart_catalog['items'], 'slug' ) ) ) ),
						count( $sidecart_catalog['items'] )
					)
				);
				?>
			</div>
		</div>
		<p class="sc-dashboard__shelf-intro"><?php esc_html_e( 'Every EcomDrama plugin. The ones on this site open their settings; the others open their page on ecomdrama.com.', 'ecomdrama-side-cart' ); ?></p>

		<div class="sc-dashboard__shelf-grid">
			<?php foreach ( $sidecart_catalog['items'] as $sidecart_item ) : ?>
				<?php $sidecart_active = $sidecart_installed[ $sidecart_item['slug'] ] ?? null; ?>
				<div class="sc-dashboard__plugin-card">
					<div class="sc-dashboard__plugin-card-head">
						<img class="sc-dashboard__plugin-icon" src="<?php echo esc_url( $sidecart_item['icon'] ? $sidecart_item['icon'] : $sidecart_logo_url ); ?>" alt="" />
						<div class="sc-dashboard__plugin-card-title">
							<div class="sc-dashboard__plugin-name"><?php echo esc_html( $sidecart_item['name'] ); ?></div>
							<?php if ( ! empty( $sidecart_plugin_tags[ $sidecart_item['slug'] ] ) ) : ?>
								<div class="sc-dashboard__plugin-tag"><?php echo esc_html( $sidecart_plugin_tags[ $sidecart_item['slug'] ] ); ?></div>
							<?php endif; ?>
						</div>
						<?php if ( $sidecart_active ) : ?>
							<span class="sc-dashboard__plugin-status"><?php esc_html_e( 'Active', 'ecomdrama-side-cart' ); ?></span>
						<?php elseif ( '' !== $sidecart_item['badge'] ) : ?>
							<span class="sc-dashboard__plugin-status is-badge"><?php echo esc_html( $sidecart_item['badge'] ); ?></span>
						<?php endif; ?>
					</div>
					<p class="sc-dashboard__plugin-desc"><?php echo esc_html( $sidecart_item['tagline'] ); ?></p>
					<?php if ( $sidecart_active ) : ?>
						<a class="sc-dashboard__btn sc-dashboard__plugin-action" href="<?php echo esc_url( $sidecart_active['url'] ); ?>"><?php esc_html_e( 'Configure', 'ecomdrama-side-cart' ); ?></a>
					<?php else : ?>
						<a class="sc-dashboard__btn sc-dashboard__plugin-action" href="<?php echo esc_url( $sidecart_item['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more', 'ecomdrama-side-cart' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'ecomdrama-side-cart' ); ?></span></a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="sc-dashboard__divider">
			<span class="sc-dashboard__divider-line"></span>
			<span class="sc-dashboard__divider-label"><?php esc_html_e( 'Coming next', 'ecomdrama-side-cart' ); ?></span>
			<span class="sc-dashboard__divider-line"></span>
		</div>
		<div class="sc-dashboard__mystery-footer">
			<p class="sc-dashboard__mystery-note"><?php esc_html_e( 'Bundles & Quantity Discounts is next. Leave your email to hear when it is out.', 'ecomdrama-side-cart' ); ?></p>
			<a class="sc-dashboard__btn" href="<?php echo esc_url( $sidecart_signup_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get told first', 'ecomdrama-side-cart' ); ?></a>
		</div>
	</div>

</div>
