=== EcomDrama Side Cart ===
Contributors: ecomdrama
Tags: side cart, cart drawer, mini cart, ajax cart, free shipping bar
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A fast WooCommerce side cart: a drawer with quantities, coupons, a free-shipping bar, cross sell and a mini cart icon — no page reloads.

== Description ==

EcomDrama Side Cart replaces the trip to the cart page with a drawer that slides in when a shopper adds a product. They change quantities, apply a coupon, see how far they are from free shipping and go straight to checkout — without leaving the page they were on.

= What's in the drawer =

* **Cart lines** with quantity buttons and remove, the struck regular price and "Save X" on any discounted line.
* **Free-shipping progress** — "Add €12.50 more for free shipping", from the Free Shipping method of your WooCommerce shipping zone, so the drawer never promises what checkout won't give.
* **Coupon field** with instant apply and remove.
* **Cross sell** — hand-picked products, or products from a category or tag, with a "Choose options" sheet for variable products.
* **Checkout button**, totals and an optional "Continue shopping" button.
* Turn each block on or off and change their order.

= How shoppers open it =

* Automatically on add to cart (AJAX, no reload) — on shop pages and on product pages.
* A floating cart button with a count or total badge.
* Your theme's own cart icon (Storefront, Astra, Kadence, Blocksy, the Mini-Cart block and more).
* A mini cart icon you place anywhere: a menu item, the `[side_cart_icon]` shortcode or the "Side Cart icon" block.
* Any link ending in `#side-cart` or any element with the class `sc-open-cart`.

= Styling =

Colours, corner radius, icons and texts from the settings, with a live preview. The drawer uses its own classes, so theme styles don't break it.

= Works with =

* WooCommerce classic cart and checkout, and the Cart and Checkout blocks.
* High-Performance Order Storage (HPOS).
* Classic and block themes.
* [Progressive Discount](https://ecomdrama.com/plugins/progressive-discount/) — shows the reward progress bar inside the drawer.
* Gift lines added by Progressive Discount or Smart Cross Sell stay locked in the drawer (no quantity change or remove).

Side Cart works on its own; the integrations switch on when the other plugin is active.

= Source code =

The settings screen is a React app built with `@wordpress/scripts`: its source is in `src/admin-app/`, the shared EcomDrama components it imports (`@ecom-drama-ui`) in `src/ecom-drama-ui/`, the compiled files in `build/`.

== Installation ==

1. Go to Plugins → Add New, search for "EcomDrama Side Cart" and click Install, then Activate. WooCommerce must be active.
2. Open EcomDrama → Side Cart. The drawer is on with sensible defaults.
3. Choose how shoppers open the cart (General), which blocks the drawer shows (Slots) and how it looks (Styling).

== Frequently Asked Questions ==

= Does it replace the cart page? =

The drawer opens instead of sending shoppers to the cart page. The cart page itself still exists and works.

= Does it work with the Cart and Checkout blocks? =

Yes. The drawer works on any page, and its Checkout button goes to whichever checkout your store uses.

= Does it work with my theme? =

It works with classic and block themes. If your theme's cart icon doesn't open the drawer, add its CSS selector under General → "Where shoppers open the cart", or use the mini cart icon instead.

= Does it slow my store down? =

The drawer's script and styles are small and load once; the cart is refreshed with WooCommerce's own cart fragments.

= Does it send data anywhere? =

The storefront never does. In the admin, the "Explore more" tab and the EcomDrama page load the list of EcomDrama plugins from ecomdrama.com, sending only the admin's language — see External services below.

== External services ==

Side Cart connects to one service, run by EcomDrama (the plugin's author):

* **EcomDrama plugin catalog** — `https://ecomdrama.com/wp-json/edl/v1/catalog`. Used to show the other EcomDrama plugins in Side Cart's "Explore more" tab and on the EcomDrama admin page. Requested only when an administrator opens one of those two screens, at most once every 12 hours (cached), never on the storefront. Sent: the administrator's language (for example `en_US`); nothing about the site, its users or its orders. If the service can't be reached, a list bundled with the plugin is shown.
  [Terms and conditions](https://ecomdrama.com/terms-and-conditions/) · [Privacy policy](https://ecomdrama.com/privacy-policy/)

== Screenshots ==

1. The cart drawer: quantities, cross sell, coupon and checkout without leaving the page.
2. General — what happens on add to cart and every way shoppers open the drawer: floating button, your theme's cart icon, the mini cart icon, your own links.
3. Slots — turn the drawer's sections on or off and drag them into order.
4. Styling — the drawer, the floating button and the mini cart icon.
5. Cross sell — which products, in which order and layout, and what each card shows.

== Changelog ==

= 2.0.0 =
* Side Cart is now free and published on WordPress.org. No license key needed.
* New plugin folder and text domain (`ecomdrama-side-cart`); settings carry over automatically from 1.x.
* The Checkout button's total now matches the drawer's Total (both without shipping).
* New "Explore more" tab and EcomDrama page with every EcomDrama plugin.
* Hooks for developers renamed with the `sidecart_` prefix (`sidecart_cart_item_locked`, `sidecart_after_cart_item_name`, `sidecart_cart_savings_summary_html`, `sidecart_trigger_selectors`).

== Upgrade Notice ==

= 2.0.0 =
Free on WordPress.org, no license needed. Settings carry over from 1.x. Developers: hooks now start with `sidecart_`.
