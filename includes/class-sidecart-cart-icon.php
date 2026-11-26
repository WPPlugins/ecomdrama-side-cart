<?php
/**
 * A cart icon the merchant places anywhere: the [side_cart_icon] shortcode
 * and the "Side Cart icon" block (blocks/cart-icon, server-rendered with the
 * same markup). It opens the drawer like any element with the `sc-open-cart`
 * class (drawer.js) and links to the cart page, so it still works where the
 * drawer isn't loaded (cart and checkout pages) or without JavaScript.
 *
 * Defaults come from settings (`cart_icon`: icon, badge, label); the
 * shortcode's attributes and the block's settings override them. The count
 * and total live in `.sc-cart-icon__data`, refreshed as a cart fragment for
 * every icon on the page; each icon shows the part its badge asks for (CSS).
 *
 * Styles are in assets/css/cart-icon.css (not drawer.css: they are needed
 * on pages without the drawer and in the block editor).
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

class Sidecart_Cart_Icon {

	const SHORTCODE = 'side_cart_icon';

	const STYLE_HANDLE = 'sc-cart-icon';

	const DATA_SELECTOR = '.sc-cart-icon__data';

	/** Setting cart_icon.menu_location for block themes: next to the header's Navigation block. */
	const NAVIGATION_BLOCK = 'navigation_block';

	/**
	 * Placed next to a Navigation block already in this request (only the first, the header's).
	 *
	 * @var bool
	 */
	private $placed_by_navigation = false;

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_fragment' ) );
		add_filter( 'wp_nav_menu_items', array( $this, 'add_to_menu' ), 10, 2 );
		add_filter( 'wp_page_menu', array( $this, 'add_to_page_menu' ), 10, 2 );
		add_filter( 'render_block_core/navigation', array( $this, 'add_next_to_navigation' ) );
	}

	/**
	 * "Add the cart icon to a menu" (classic themes): the last item of the
	 * menu in the chosen location — in every copy the theme prints of it
	 * (desktop and mobile menus are often the same location).
	 *
	 * @param string   $items Menu items HTML.
	 * @param stdClass $args  wp_nav_menu() arguments.
	 * @return string
	 */
	public function add_to_menu( $items, $args ) {
		$location = Sidecart_Settings::get_settings()['cart_icon']['menu_location'];

		if ( '' === $location || self::NAVIGATION_BLOCK === $location || empty( $args->theme_location ) || $args->theme_location !== $location ) {
			return $items;
		}

		$icon = $this->render( array( 'class' => 'sc-menu-cart__icon' ) );

		return '' === $icon ? $items : $items . '<li class="menu-item sc-menu-cart">' . $icon . '</li>';
	}

	/**
	 * The same for a location with no menu assigned, where the theme falls
	 * back to a list of pages (wp_page_menu(), e.g. Storefront's default).
	 *
	 * @param string $menu Page list HTML.
	 * @param array  $args wp_page_menu() arguments (wp_nav_menu()'s, for a fallback).
	 * @return string
	 */
	public function add_to_page_menu( $menu, $args ) {
		$location = Sidecart_Settings::get_settings()['cart_icon']['menu_location'];
		$position = strrpos( (string) $menu, '</ul>' );

		if ( '' === $location || empty( $args['theme_location'] ) || $args['theme_location'] !== $location || false === $position ) {
			return $menu;
		}

		$icon = $this->render( array( 'class' => 'sc-menu-cart__icon' ) );

		return '' === $icon ? $menu : substr_replace( $menu, '<li class="page_item sc-menu-cart">' . $icon . '</li>', $position, 0 );
	}

	/**
	 * Whether this is a REST request (the block editor renders blocks
	 * through REST). wp_is_serving_rest_request() exists from WordPress 6.5.
	 *
	 * @return bool
	 */
	private static function is_rest_request() {
		if ( function_exists( 'wp_is_serving_rest_request' ) ) {
			return wp_is_serving_rest_request();
		}

		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	/**
	 * "Add the cart icon to a menu" (block themes): right after the first
	 * Navigation block of the page — the header's — so it sits in the same
	 * header row and stays visible when the navigation folds into its
	 * mobile menu button.
	 *
	 * @param string $block_content
	 * @return string
	 */
	public function add_next_to_navigation( $block_content ) {
		if ( $this->placed_by_navigation || is_admin() || self::is_rest_request() || self::NAVIGATION_BLOCK !== Sidecart_Settings::get_settings()['cart_icon']['menu_location'] ) {
			return $block_content;
		}

		$icon = $this->render( array( 'class' => 'sc-menu-cart__icon' ) );

		if ( '' === $icon ) {
			return $block_content;
		}

		$this->placed_by_navigation = true;

		return $block_content . '<div class="sc-menu-cart sc-menu-cart--navigation">' . $icon . '</div>';
	}

	public function register() {
		wp_register_style( self::STYLE_HANDLE, SIDECART_PLUGIN_URL . 'assets/css/cart-icon' . self::suffix() . '.css', array(), SIDECART_VERSION );

		add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );

		register_block_type(
			SIDECART_PLUGIN_DIR . 'blocks/cart-icon',
			array( 'render_callback' => array( $this, 'render_block' ) )
		);
	}

	/**
	 * On every front-end page while Side Cart is on — the icon usually sits
	 * in the header, printed before a late enqueue could reach <head>.
	 */
	public function enqueue_style() {
		if ( Sidecart_Settings::get_settings()['general']['enable'] ) {
			wp_enqueue_style( self::STYLE_HANDLE );
		}
	}

	/**
	 * @param array|string $atts icon, badge (count|total|both|none), label, class.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'icon'  => '',
				'badge' => '',
				'label' => null,
				'class' => '',
			),
			$atts,
			self::SHORTCODE
		);

		return $this->render( $atts );
	}

	/**
	 * @param array $attributes Block attributes: icon, badge, label ('' = the settings).
	 * @return string
	 */
	public function render_block( $attributes ) {
		$attributes = (array) $attributes;

		$icon = $this->render(
			array(
				'icon'  => $attributes['icon'] ?? '',
				'badge' => $attributes['badge'] ?? '',
				'label' => isset( $attributes['label'] ) && '' !== $attributes['label'] ? $attributes['label'] : null,
			)
		);

		// The block's colour, font size and extra classes go on its wrapper; the icon inherits them.
		return '' === $icon ? '' : '<div ' . get_block_wrapper_attributes( array( 'class' => 'sc-cart-icon-block' ) ) . '>' . $icon . '</div>';
	}

	/**
	 * @param array $args icon, badge, label (null = the setting), class.
	 * @return string
	 */
	public function render( array $args ) {
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}

		$settings = Sidecart_Settings::get_settings();

		if ( ! $settings['general']['enable'] ) {
			return '';
		}

		$defaults = $settings['cart_icon'];
		$icon     = in_array( $args['icon'] ?? '', Sidecart_Settings::ICON_OPTIONS, true ) ? $args['icon'] : $defaults['icon'];
		$icon     = '' !== $icon ? $icon : $settings['styling']['icon'];
		$badge    = in_array( $args['badge'] ?? '', Sidecart_Settings::BADGE_MODES, true ) ? $args['badge'] : $defaults['badge'];
		$label    = null === ( $args['label'] ?? null ) ? $defaults['label'] : sanitize_text_field( (string) $args['label'] );
		$classes  = array( 'sc-cart-icon', 'sc-open-cart', 'sc-cart-icon--badge-' . $badge );

		foreach ( preg_split( '/\s+/', (string) ( $args['class'] ?? '' ) ) as $class ) {
			if ( '' !== sanitize_html_class( $class ) ) {
				$classes[] = sanitize_html_class( $class );
			}
		}

		// The trigger's icons are masks (see drawer.css); 'none' there has no icon here.
		$icon_url = in_array( $icon, Sidecart_Settings::ICON_OPTIONS, true ) ? SIDECART_PLUGIN_URL . 'assets/images/icons/' . $icon . '.svg' : '';

		wp_enqueue_style( self::STYLE_HANDLE );

		ob_start();
		?>
		<a class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'Open cart', 'ecomdrama-side-cart' ); ?>" style="--sc-cart-icon-badge: <?php echo esc_attr( sanitize_hex_color( $settings['styling']['accent'] ) ? $settings['styling']['accent'] : '#2F62A8' ); ?>;">
			<?php if ( $icon_url ) : ?>
				<span class="sc-cart-icon__icon" aria-hidden="true" style="--sc-icon-url: url( <?php echo esc_url( $icon_url ); ?> );"></span>
			<?php endif; ?>
			<?php if ( '' !== $label ) : ?>
				<span class="sc-cart-icon__label"><?php echo esc_html( $label ); ?></span>
			<?php endif; ?>
			<?php echo $this->render_data(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render_data(). ?>
		</a>
		<?php
		return trim( (string) ob_get_clean() );
	}

	/**
	 * The cart's count and total — both always present; each icon's badge
	 * class decides which show.
	 *
	 * @return string
	 */
	public function render_data() {
		$cart  = WC()->cart;
		$count = $cart ? (int) $cart->get_cart_contents_count() : 0;
		$total = $cart ? wp_strip_all_tags( $cart->get_cart_subtotal() ) : '';

		// The block editor's preview has no cart: an example shows what the badge looks like.
		if ( ! $cart && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$count = 2;
			$total = wp_strip_all_tags( wc_price( 49 ) );
		}

		return sprintf(
			'<span class="sc-cart-icon__data" data-count="%1$d"><span class="sc-cart-icon__count">%1$d</span><span class="sc-cart-icon__total">%2$s</span></span>',
			$count,
			esc_html( $total )
		);
	}

	/**
	 * @param array $fragments
	 * @return array
	 */
	public function add_fragment( $fragments ) {
		$fragments[ self::DATA_SELECTOR ] = $this->render_data();

		return $fragments;
	}

	/**
	 * @return string '.min' unless SCRIPT_DEBUG, like drawer.css.
	 */
	private static function suffix() {
		return defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
	}
}
