/**
 * Side Cart drawer front-end behaviour.
 *
 * Vanilla JS throughout, with two deliberate exceptions, both used only to
 * observe events no native API can see, never as a hard dependency:
 *
 * - WooCommerce's own 'added_to_cart' / 'removed_from_cart' events
 *   (add-to-cart.js) are fired via jQuery's trigger(), which only invokes
 *   jQuery-registered handlers — a native addEventListener() never receives
 *   them. jQuery is already loaded on any storefront page with WooCommerce
 *   add-to-cart buttons, so this isn't a new dependency.
 * - WooCommerce Blocks' add-to-cart flow (Related Products, Products,
 *   Product Collection, etc.) never fires that jQuery event at all — it
 *   posts straight to the Store API instead, with no reliable global JS
 *   signal of its own (see bindStoreApiBridge(), which wraps window.fetch
 *   as the one thing every such block has in common).
 *
 * Delegated listeners are bound once on `document` — after every fragment
 * swap only the cached element references are refreshed, never the listeners
 * themselves — so listeners are never duplicated and the drawer is never
 * fully reinitialized after an update.
 */
( function ( window, document, $ ) {
	'use strict';

	if ( 'undefined' === typeof window.sidecartDrawer ) {
		return;
	}

	var config = window.sidecartDrawer;

	// Elements that open the drawer (see bindDelegatedEvents()).
	var OPEN_CART_SELECTOR = '.sc-open-cart, [data-sc-open-cart], a[href$="#side-cart"]';
	var root, trigger;

	function qs( selector, context ) {
		return ( context || document ).querySelector( selector );
	}

	function qsa( selector, context ) {
		return Array.prototype.slice.call( ( context || document ).querySelectorAll( selector ) );
	}

	function cacheElements() {
		root = qs( '#sc-drawer-root' );
		trigger = qs( '#sc-trigger' );
	}

	function openDrawer() {
		if ( ! root ) {
			return;
		}

		root.classList.add( 'is-open' );
		document.body.classList.add( 'sc-drawer-open' );
	}

	function closeDrawer() {
		if ( ! root ) {
			return;
		}

		root.classList.remove( 'is-open' );
		document.body.classList.remove( 'sc-drawer-open' );
	}

	/**
	 * Applies a WooCommerce-style fragments map ({ selector: html }) to the
	 * DOM — the same replace-by-selector approach WooCommerce's own
	 * cart-fragments.js uses, so the drawer updates identically whether the
	 * fragments came from WC's own add-to-cart request or Side Cart's own
	 * quantity/remove/coupon endpoints.
	 *
	 * @param {Object} fragments
	 */
	function applyFragments( fragments ) {
		if ( ! fragments ) {
			return;
		}

		Object.keys( fragments ).forEach( function ( selector ) {
			// Every match: a fragment can appear more than once (the
			// [side_cart_icon] count in a header and a mobile menu).
			qsa( selector ).forEach( function ( el ) {
				var template = document.createElement( 'template' );
				template.innerHTML = fragments[ selector ].trim();
				var replacement = template.content.firstElementChild;

				if ( replacement ) {
					el.replaceWith( replacement );
				}
			} );
		} );

		// Only #sc-drawer-root/#sc-trigger themselves are ever fully replaced
		// (drawer body / badge fragments live inside them) — event
		// delegation is bound on `document`, so no rebind is needed there,
		// only these cached top-level references.
		cacheElements();
	}

	/**
	 * Fetches fresh fragments directly from WooCommerce's own refresh
	 * endpoint and applies them — used for signals (see 'wc_fragment_refresh'
	 * below) that mean "something changed" without carrying the changed
	 * fragments themselves.
	 *
	 * @return {Promise<Object>}
	 */
	function refreshFragments() {
		return fetch( config.wcRefreshUrl, {
			method: 'POST',
			credentials: 'same-origin',
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( data ) {
				if ( data && data.fragments ) {
					applyFragments( data.fragments );
				}

				return data;
			} );
	}

	// Shared by every trigger that means "something changed, go fetch fresh
	// fragments" (as opposed to 'added_to_cart', which already carries its
	// own fragments and needs no extra request): WooCommerce's generic
	// 'wc_fragment_refresh' signal and the WooCommerce Blocks cart-store
	// bridge below can both end up firing for the *same* underlying add, so
	// a short dedup window collapses that into a single request instead of
	// two.
	var lastFragmentsRefreshAt = 0;
	var FRAGMENTS_REFRESH_DEDUP_WINDOW = 400;

	function refreshFragmentsDeduped() {
		var now = Date.now();

		if ( now - lastFragmentsRefreshAt < FRAGMENTS_REFRESH_DEDUP_WINDOW ) {
			return Promise.resolve( null );
		}

		lastFragmentsRefreshAt = now;

		return refreshFragments();
	}

	function getBadgeCount() {
		var badge = qs( '#sc-trigger-badge' );

		return badge ? parseInt( badge.getAttribute( 'data-count' ), 10 ) || 0 : 0;
	}

	function post( action, data ) {
		var params = Object.assign( { action: action, nonce: config.nonce }, data || {} );
		var body = new URLSearchParams( params );

		return fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
		} ).then( function ( response ) {
			return response.json();
		} );
	}

	function showCouponMessage( message ) {
		var el = qs( '.sc-coupon-form__message' );

		if ( el ) {
			el.textContent = message || '';
		}
	}

	function handleAjaxResponse( promise ) {
		return promise
			.then( function ( response ) {
				if ( response && response.success && response.data && response.data.fragments ) {
					applyFragments( response.data.fragments );
					showCouponMessage( '' );
				} else if ( response && ! response.success ) {
					showCouponMessage( response.data && response.data.message );
				}

				return response;
			} )
			.catch( function () {
				showCouponMessage( null );
			} );
	}

	function debounce( fn, wait ) {
		var timeout;

		return function () {
			var context = this;
			var args = arguments;

			clearTimeout( timeout );
			timeout = setTimeout( function () {
				fn.apply( context, args );
			}, wait );
		};
	}

	// Debounced so repeated +/- clicks (or fast typing in the number input)
	// collapse into one request instead of one per click.
	var updateQuantity = debounce( function ( cartItemKey, quantity ) {
		handleAjaxResponse( post( 'sidecart_update_quantity', { cart_item_key: cartItemKey, quantity: quantity } ) );
	}, 400 );

	function closest( target, selector ) {
		return target && target.closest ? target.closest( selector ) : null;
	}

	// Card flex-basis (140px) + track gap (10px) from drawer.css — the
	// per-click horizontal step. Kept as one constant rather than measured
	// via getBoundingClientRect() on every click: the layout is fixed by
	// drawer.css, not user-resizable, so a measurement would just re-derive
	// the same number at extra cost on every interaction.
	var SC_CROSS_SELL_STEP = 150;

	/**
	 * Moves the Cross Sell slider to `index`, updates dot/arrow state to
	 * match. Re-run after every fragment swap that touches the slider (a
	 * fresh render always starts at index 0, so this mainly keeps arrow
	 * disabled-state correct for a product count that may have changed).
	 *
	 * @param {Element} slider
	 * @param {Element} track
	 * @param {number}  index
	 */
	function updateCrossSellSlider( slider, track, index ) {
		var cards = track.querySelectorAll( '.sc-cross-sell-card' );
		var clamped = Math.max( 0, Math.min( index, cards.length - 1 ) );

		track.setAttribute( 'data-index', clamped );
		track.style.transform = 'translateX(-' + ( clamped * SC_CROSS_SELL_STEP ) + 'px)';

		var prevBtn = qs( '[data-sc-cross-sell-prev]', slider );
		var nextBtn = qs( '[data-sc-cross-sell-next]', slider );

		if ( prevBtn ) {
			prevBtn.disabled = clamped <= 0;
		}

		if ( nextBtn ) {
			nextBtn.disabled = clamped >= cards.length - 1;
		}

		slider.querySelectorAll( '.sc-cross-sell__dot' ).forEach( function ( dot, i ) {
			dot.classList.toggle( 'is-active', i === clamped );
		} );
	}

	// The element focus was on right before the variation modal opened —
	// restored on close so keyboard/screen-reader users land back where they
	// were, rather than at the top of the page.
	var variationModalOpener = null;

	/**
	 * Reads the {id, name} label text and thumbnail straight off the Cross
	 * Sell card that triggered the popup — the same data the card already
	 * shows, so no extra request/payload is needed just to fill in the
	 * sheet's own small product header.
	 *
	 * @param {Element} modal
	 * @param {Element} opener
	 */
	function fillVariationModalProductHeader( modal, opener ) {
		var card = opener ? closest( opener, '.sc-cross-sell-card' ) : null;
		var nameEl = qs( '.sc-variation-modal__product-name', modal );
		var imageEl = qs( '.sc-variation-modal__product-image', modal );

		if ( nameEl ) {
			var cardName = card ? qs( '.sc-cross-sell-card__name', card ) : null;
			nameEl.textContent = cardName ? cardName.textContent.trim() : '';
		}

		if ( imageEl ) {
			var cardImg = card ? qs( '.sc-cross-sell-card__image img', card ) : null;
			imageEl.innerHTML = cardImg ? '<img src="' + cardImg.src + '" alt="" />' : '';
		}
	}

	// The open sheet: product id, its data (Sidecart_Variation_Picker::data()) and the
	// option chosen per attribute (attribute_* => value).
	var variationPicker = null;

	function createEl( tag, className, text ) {
		var el = document.createElement( tag );

		if ( className ) {
			el.className = className;
		}

		if ( undefined !== text ) {
			el.textContent = text;
		}

		return el;
	}

	/**
	 * Does a variation fit the choices made so far? An empty value in its
	 * attributes means "Any …" (WooCommerce's convention).
	 *
	 * @param {Object} variation
	 * @param {Object} selected
	 * @param {string} [skipKey] Attribute left out of the comparison.
	 * @return {boolean}
	 */
	function variationFits( variation, selected, skipKey ) {
		return Object.keys( selected ).every( function ( key ) {
			var own = variation.attributes[ key ];

			return key === skipKey || ! selected[ key ] || ! own || own === selected[ key ];
		} );
	}

	/**
	 * Can this option still lead to a variation that can be bought, given
	 * the other attributes' choices?
	 */
	function isOptionAvailable( key, value ) {
		return variationPicker.data.variations.some( function ( variation ) {
			var own = variation.attributes[ key ];

			return ( ! own || own === value ) && variationFits( variation, variationPicker.selected, key );
		} );
	}

	/**
	 * The variation every attribute has been chosen for, or null.
	 */
	function matchedVariation() {
		var picker = variationPicker;
		var complete = picker.data.attributes.every( function ( attribute ) {
			return !! picker.selected[ attribute.key ];
		} );

		if ( ! complete ) {
			return null;
		}

		return (
			picker.data.variations.find( function ( variation ) {
				return variationFits( variation, picker.selected );
			} ) || null
		);
	}

	/**
	 * The lowest price among the variations with this option, whatever the
	 * other attributes are set to — a "from" price, already formatted by
	 * WooCommerce on the server.
	 */
	function optionPriceHint( key, value ) {
		var cheapest = null;

		variationPicker.data.variations.forEach( function ( variation ) {
			var own = variation.attributes[ key ];

			if ( ( ! own || own === value ) && ( ! cheapest || variation.price < cheapest.price ) ) {
				cheapest = variation;
			}
		} );

		return cheapest ? cheapest.price_text : '';
	}

	/**
	 * The sheet's contents, built by Side Cart from data — no theme or swatch
	 * plugin template involved: one row of option buttons per attribute,
	 * the chosen combination with its price and a quantity stepper, then
	 * Cancel / Confirm.
	 *
	 * @param {Element} body
	 */
	function renderVariationPicker( body ) {
		body.innerHTML = '';

		var picker = createEl( 'div', 'sc-variation-picker' );

		variationPicker.data.attributes.forEach( function ( attribute ) {
			var wrapper = createEl( 'div', 'sc-variation-swatches' );
			var options = createEl( 'div', 'sc-variation-swatches__options' );
			var labelId = 'sc-variation-label-' + attribute.key;
			var label = createEl( 'div', 'sc-variation-swatches__label', attribute.label );

			label.id = labelId;
			options.setAttribute( 'role', 'group' );
			options.setAttribute( 'aria-labelledby', labelId );

			attribute.options.forEach( function ( option ) {
				var button = createEl( 'button', 'sc-variation-swatch' );
				var hint = optionPriceHint( attribute.key, option.value );

				button.type = 'button';
				button.setAttribute( 'data-sc-swatch-for', attribute.key );
				button.setAttribute( 'data-sc-swatch-value', option.value );
				button.setAttribute( 'aria-pressed', 'false' );
				button.appendChild( createEl( 'span', 'sc-variation-swatch__label', option.label ) );

				if ( hint ) {
					button.appendChild( createEl( 'span', 'sc-variation-swatch__price', hint ) );
				}

				options.appendChild( button );
			} );

			wrapper.appendChild( label );
			wrapper.appendChild( options );
			picker.appendChild( wrapper );
		} );

		var summaryRow = createEl( 'div', 'sc-variation-modal__summary-row' );
		var summaryText = createEl( 'div', 'sc-variation-modal__summary-text' );

		summaryText.setAttribute( 'data-sc-variation-summary', '' );
		summaryText.setAttribute( 'aria-live', 'polite' );
		summaryRow.appendChild( summaryText );

		var qty = createEl( 'div', 'sc-variation-qty' );
		var minusBtn = createEl( 'button', 'sc-variation-qty__button sc-variation-qty__button--minus' );
		var plusBtn = createEl( 'button', 'sc-variation-qty__button sc-variation-qty__button--plus' );
		var qtyInput = createEl( 'input', 'sc-variation-qty__input' );

		minusBtn.type = 'button';
		plusBtn.type = 'button';
		// Sidecart_Icons markup from PHP (fixed, no user data).
		minusBtn.innerHTML = config.icons ? config.icons.minus : '−';
		plusBtn.innerHTML = config.icons ? config.icons.plus : '+';
		minusBtn.setAttribute( 'aria-label', config.i18n.decreaseQuantity );
		plusBtn.setAttribute( 'aria-label', config.i18n.increaseQuantity );
		qtyInput.type = 'number';
		qtyInput.min = '1';
		qtyInput.value = '1';
		qtyInput.setAttribute( 'inputmode', 'numeric' );
		qtyInput.setAttribute( 'aria-label', config.i18n.quantity );
		qty.appendChild( minusBtn );
		qty.appendChild( qtyInput );
		qty.appendChild( plusBtn );
		summaryRow.appendChild( qty );
		picker.appendChild( summaryRow );

		var error = createEl( 'p', 'sc-variation-modal__status sc-variation-modal__status--error' );

		error.setAttribute( 'data-sc-variation-error', '' );
		error.setAttribute( 'role', 'alert' );
		error.hidden = true;
		picker.appendChild( error );

		var actions = createEl( 'div', 'sc-variation-modal__actions' );
		var cancelBtn = createEl( 'button', 'sc-variation-modal__cancel', config.i18n.cancel );
		var confirmBtn = createEl( 'button', 'sc-variation-modal__confirm', config.i18n.confirm );

		cancelBtn.type = 'button';
		cancelBtn.setAttribute( 'data-sc-variation-modal-close', '' );
		confirmBtn.type = 'button';
		confirmBtn.setAttribute( 'data-sc-variation-confirm', '' );
		actions.appendChild( cancelBtn );
		actions.appendChild( confirmBtn );
		picker.appendChild( actions );

		body.appendChild( picker );
		updateVariationPicker();
	}

	/**
	 * Redraws the sheet's state from the choices: options with no buyable
	 * combination left are disabled (a choice that became impossible is
	 * dropped), an attribute with a single possible option is chosen for
	 * the shopper, and the summary, quantity limits and Confirm follow the
	 * matched variation.
	 */
	function updateVariationPicker() {
		var modal = qs( '#sc-variation-modal' );
		var picker = variationPicker;

		if ( ! modal || ! picker ) {
			return;
		}

		// Settles in a few passes: dropping or auto-choosing one option can
		// change what is possible for the others.
		for ( var pass = 0; pass < picker.data.attributes.length + 1; pass++ ) {
			var changed = false;

			picker.data.attributes.forEach( function ( attribute ) {
				var available = attribute.options.filter( function ( option ) {
					return isOptionAvailable( attribute.key, option.value );
				} );
				var current = picker.selected[ attribute.key ];

				if ( current && ! available.some( function ( option ) {
					return option.value === current;
				} ) ) {
					delete picker.selected[ attribute.key ];
					changed = true;
				} else if ( ! current && 1 === available.length ) {
					picker.selected[ attribute.key ] = available[ 0 ].value;
					changed = true;
				}
			} );

			if ( ! changed ) {
				break;
			}
		}

		qsa( '.sc-variation-swatch', modal ).forEach( function ( button ) {
			var key = button.getAttribute( 'data-sc-swatch-for' );
			var value = button.getAttribute( 'data-sc-swatch-value' );
			var selected = picker.selected[ key ] === value;

			button.disabled = ! isOptionAvailable( key, value );
			button.classList.toggle( 'is-selected', selected );
			button.setAttribute( 'aria-pressed', selected ? 'true' : 'false' );
		} );

		var match = matchedVariation();
		var summary = qs( '[data-sc-variation-summary]', modal );

		if ( summary ) {
			var labels = picker.data.attributes
				.map( function ( attribute ) {
					var option = attribute.options.find( function ( item ) {
						return item.value === picker.selected[ attribute.key ];
					} );

					return option ? option.label : '';
				} )
				.filter( Boolean );

			summary.textContent = '';

			if ( labels.length ) {
				summary.appendChild( createEl( 'strong', '', labels.join( ' · ' ) ) );
			}

			if ( match ) {
				summary.appendChild( createEl( 'span', 'sc-variation-modal__summary-price', match.price_text ) );
			}
		}

		var input = qs( '.sc-variation-qty__input', modal );

		if ( input ) {
			var min = match ? match.min_qty : 1;
			var max = match ? match.max_qty : 0;
			var value = Math.max( min, parseInt( input.value, 10 ) || min );

			input.min = String( min );

			if ( max ) {
				input.max = String( max );
				value = Math.min( max, value );
			} else {
				input.removeAttribute( 'max' );
			}

			input.value = String( value );
		}

		var confirmBtn = qs( '[data-sc-variation-confirm]', modal );

		if ( confirmBtn && ! confirmBtn.classList.contains( 'is-loading' ) ) {
			confirmBtn.disabled = ! match;
		}
	}

	function showVariationError( message ) {
		var error = qs( '#sc-variation-modal [data-sc-variation-error]' );

		if ( error ) {
			error.textContent = message || '';
			error.hidden = ! message;
		}
	}

	/**
	 * Adds the matched variation with the shopper's choices (Sidecart_Cart_Ajax::
	 * add_variation(), which answers like WooCommerce's add-to-cart), then
	 * fires the same 'added_to_cart' event so the drawer and other plugins
	 * refresh as usual.
	 *
	 * @param {Element} confirmBtn
	 */
	function confirmVariation( confirmBtn ) {
		var match = matchedVariation();
		var input = qs( '#sc-variation-modal .sc-variation-qty__input' );

		if ( ! match ) {
			return;
		}

		var params = {
			product_id: variationPicker.productId,
			variation_id: match.id,
			quantity: input ? input.value : '1',
			// Order attribution tag, see Sidecart_Order_Attribution.
			sc_source: 'cross_sell_variation',
		};

		Object.keys( variationPicker.selected ).forEach( function ( key ) {
			params[ 'attributes[' + key + ']' ] = variationPicker.selected[ key ];
		} );

		showVariationError( '' );
		confirmBtn.disabled = true;
		confirmBtn.classList.add( 'is-loading' );

		var restore = function ( message ) {
			confirmBtn.classList.remove( 'is-loading' );
			confirmBtn.disabled = false;
			showVariationError( message || config.i18n.addVariationError );
		};

		post( 'sidecart_add_variation', params )
			.then( function ( response ) {
				if ( ! response || ! response.success ) {
					restore( response && response.data && response.data.message );
					return;
				}

				if ( $ ) {
					$( document.body ).trigger( 'added_to_cart', [ response.data.fragments, response.data.cart_hash ] );
				} else {
					applyFragments( response.data.fragments );
				}

				closeVariationModal();
			} )
			.catch( function () {
				restore( '' );
			} );
	}

	/**
	 * Opens the sheet and loads the product's options (Sidecart_Cart_Ajax::
	 * get_variation_options()).
	 *
	 * @param {string}  productId
	 * @param {Element} opener Element that triggered the open, for focus restore on close.
	 */
	function openVariationModal( productId, opener ) {
		var modal = qs( '#sc-variation-modal' );
		var body = qs( '.sc-variation-modal__body', modal );

		if ( ! modal || ! body || ! productId ) {
			return;
		}

		variationModalOpener = opener || null;
		variationPicker = null;

		fillVariationModalProductHeader( modal, opener );

		body.innerHTML = '<p class="sc-variation-modal__status">' + config.i18n.loadingOptions + '</p>';
		modal.classList.add( 'is-open' );
		document.body.classList.add( 'sc-variation-modal-open' );

		var closeBtn = qs( '.sc-variation-modal__close', modal );

		if ( closeBtn ) {
			closeBtn.focus();
		}

		post( 'sidecart_get_variation_options', { product_id: productId } )
			.then( function ( response ) {
				if ( ! response || ! response.success || ! response.data || ! response.data.attributes ) {
					var message = response && response.data && response.data.message ? response.data.message : config.i18n.variationLoadError;

					body.textContent = '';
					body.appendChild( createEl( 'p', 'sc-variation-modal__status sc-variation-modal__status--error', message ) );
					return;
				}

				variationPicker = {
					productId: productId,
					data: response.data,
					selected: {},
				};

				renderVariationPicker( body );
			} )
			.catch( function () {
				body.innerHTML = '<p class="sc-variation-modal__status sc-variation-modal__status--error">' + config.i18n.variationLoadError + '</p>';
			} );
	}

	function closeVariationModal() {
		var modal = qs( '#sc-variation-modal' );

		if ( ! modal ) {
			return;
		}

		modal.classList.remove( 'is-open' );
		document.body.classList.remove( 'sc-variation-modal-open' );
		variationPicker = null;

		if ( variationModalOpener && variationModalOpener.focus ) {
			variationModalOpener.focus();
		}

		variationModalOpener = null;
	}

	function isVariationModalOpen() {
		var modal = qs( '#sc-variation-modal' );

		return !! modal && modal.classList.contains( 'is-open' );
	}

	function bindDelegatedEvents() {
		document.addEventListener( 'click', function ( event ) {
			var target = event.target;

			if ( closest( target, '#sc-trigger' ) ) {
				event.preventDefault();
				openDrawer();
				return;
			}

			// Anything the merchant marks opens the drawer, whatever the
			// trigger setting: the `sc-open-cart` class (also on a menu item —
			// WordPress puts it on the <li>), a `data-sc-open-cart` attribute,
			// or a link to "#side-cart". The [side_cart_icon] shortcode / block
			// uses the class too.
			if ( closest( target, OPEN_CART_SELECTOR ) && ! closest( target, '#sc-drawer-root' ) ) {
				event.preventDefault();
				openDrawer();
				return;
			}

			if ( closest( target, '.sc-drawer-overlay' ) || closest( target, '.sc-drawer-close' ) || closest( target, '[data-sc-close-drawer]' ) ) {
				closeDrawer();
				return;
			}

			var stepper = closest( target, '.sc-qty-stepper' );

			if ( stepper && ( closest( target, '.sc-qty-stepper__button--minus' ) || closest( target, '.sc-qty-stepper__button--plus' ) ) ) {
				var input = qs( '.sc-qty-stepper__input', stepper );

				if ( input ) {
					var value = parseInt( input.value, 10 ) || 1;
					value = closest( target, '.sc-qty-stepper__button--minus' ) ? Math.max( 1, value - 1 ) : value + 1;
					input.value = value;
					updateQuantity( stepper.getAttribute( 'data-cart-item-key' ), value );
				}

				return;
			}

			var removeBtn = closest( target, '.sc-cart-item__remove' );

			if ( removeBtn ) {
				handleAjaxResponse( post( 'sidecart_remove_item', { cart_item_key: removeBtn.getAttribute( 'data-cart-item-key' ) } ) );
				return;
			}

			// WooCommerce's own coupon "[Remove]" link — rendered inside the
			// Checkout & Totals slot by wc_cart_totals_coupon_html() (see
			// checkout.php) — normally does a full page navigation to
			// ?remove_coupon=CODE. Intercepted here so it removes via the
			// same AJAX endpoint as everything else in the drawer instead.
			var wcRemoveCouponLink = closest( target, '.woocommerce-remove-coupon' );

			if ( wcRemoveCouponLink ) {
				event.preventDefault();
				handleAjaxResponse( post( 'sidecart_remove_coupon', { coupon_code: wcRemoveCouponLink.getAttribute( 'data-coupon' ) } ) );
				return;
			}

			var crossSellStepBtn = closest( target, '[data-sc-cross-sell-prev], [data-sc-cross-sell-next]' );

			if ( crossSellStepBtn && ! crossSellStepBtn.disabled ) {
				// The nav arrows live in the section's header row, a sibling
				// of .sc-cross-sell__slider (not a descendant of it) — the
				// common ancestor for closest()/querySelector() has to be
				// the whole slot, not the slider wrapper itself.
				var slider = closest( crossSellStepBtn, '.sc-slot--cross-sell' );
				var track = slider ? qs( '[data-sc-cross-sell-track]', slider ) : null;

				if ( track ) {
					var currentIndex = parseInt( track.getAttribute( 'data-index' ), 10 ) || 0;
					var step = crossSellStepBtn.hasAttribute( 'data-sc-cross-sell-next' ) ? 1 : -1;

					updateCrossSellSlider( slider, track, currentIndex + step );
				}

				return;
			}

			// Cross Sell card "Choose options" (Variable products) — opens
			// the variation-picker popup instead of navigating to the
			// product page. href is left pointing at the real product page
			// for middle-click/ctrl-click/JS-disabled fallback.
			var openVariationBtn = closest( target, '[data-sc-open-variation-modal]' );

			if ( openVariationBtn ) {
				event.preventDefault();
				openVariationModal( openVariationBtn.getAttribute( 'data-sc-open-variation-modal' ), openVariationBtn );
				return;
			}

			if ( closest( target, '[data-sc-variation-modal-close]' ) ) {
				closeVariationModal();
				return;
			}

			// Variation sheet: choosing an option.
			var swatchBtn = closest( target, '.sc-variation-swatch' );

			if ( swatchBtn && variationPicker ) {
				if ( ! swatchBtn.disabled ) {
					var swatchKey = swatchBtn.getAttribute( 'data-sc-swatch-for' );
					var swatchValue = swatchBtn.getAttribute( 'data-sc-swatch-value' );

					// A second click on the chosen option clears it.
					if ( variationPicker.selected[ swatchKey ] === swatchValue ) {
						delete variationPicker.selected[ swatchKey ];
					} else {
						variationPicker.selected[ swatchKey ] = swatchValue;
					}

					showVariationError( '' );
					updateVariationPicker();
				}

				return;
			}

			// Variation sheet quantity stepper — only prepares the quantity
			// for Confirm, unlike .sc-qty-stepper above which updates the cart.
			var variationQtyBtn = closest( target, '.sc-variation-qty__button' );

			if ( variationQtyBtn ) {
				var variationQtyInput = qs( '.sc-variation-qty__input', closest( variationQtyBtn, '.sc-variation-qty' ) );

				if ( variationQtyInput ) {
					var qtyValue = parseInt( variationQtyInput.value, 10 ) || 1;

					variationQtyInput.value = variationQtyBtn.classList.contains( 'sc-variation-qty__button--minus' ) ? qtyValue - 1 : qtyValue + 1;
					updateVariationPicker();
				}

				return;
			}

			var variationConfirmBtn = closest( target, '[data-sc-variation-confirm]' );

			if ( variationConfirmBtn ) {
				if ( ! variationConfirmBtn.disabled ) {
					confirmVariation( variationConfirmBtn );
				}

				return;
			}

			// Cross Sell card "Add to cart" — posts to WooCommerce's real
			// add_to_cart AJAX endpoint and fires the same 'added_to_cart'
			// event WooCommerce's own JS would, exactly like
			// bindAjaxAddToCartForm() below, just triggered by a plain
			// button click instead of a form submit (these cards are single
			// buttons with a data-sc-add-product id, not forms — Variable/
			// Grouped/External products get a "Choose options" link to the
			// product page instead of this button, see cross-sell.php).
			var addToCartBtn = closest( target, '[data-sc-add-product]' );

			if ( addToCartBtn && ! addToCartBtn.disabled ) {
				var productId = parseInt( addToCartBtn.getAttribute( 'data-sc-add-product' ), 10 );

				if ( ! productId ) {
					return;
				}

				addToCartBtn.disabled = true;
				addToCartBtn.classList.add( 'is-loading' );
				addToCartBtn.textContent = config.i18n.addingToCart;

				var restoreButton = function () {
					addToCartBtn.disabled = false;
					addToCartBtn.classList.remove( 'is-loading' );
					addToCartBtn.textContent = config.i18n.addToCart;
				};

				// sc_source: order attribution tag, see Sidecart_Order_Attribution.
				var addBody = new URLSearchParams( { product_id: productId, quantity: '1', sc_source: 'cross_sell' } );

				fetch( config.wcAddToCartUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: addBody.toString(),
				} )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( data ) {
						if ( data && data.error ) {
							restoreButton();
							return;
						}

						// On success #sc-drawer-body (this button included) is
						// about to be replaced wholesale by
						// bindWooCommerceEvents()'s 'added_to_cart' handler —
						// nothing left to restore on this now-stale element.
						if ( $ ) {
							$( document.body ).trigger( 'added_to_cart', [ data.fragments, data.cart_hash ] );
						}
					} )
					.catch( restoreButton );
			}
		} );

		document.addEventListener( 'change', function ( event ) {
			if ( event.target.classList.contains( 'sc-variation-qty__input' ) ) {
				updateVariationPicker();
				return;
			}

			if ( ! event.target.classList.contains( 'sc-qty-stepper__input' ) ) {
				return;
			}

			var stepper = closest( event.target, '.sc-qty-stepper' );
			var value = parseInt( event.target.value, 10 ) || 1;

			if ( stepper ) {
				updateQuantity( stepper.getAttribute( 'data-cart-item-key' ), value );
			}
		} );

		document.addEventListener( 'submit', function ( event ) {
			if ( ! event.target.classList || ! event.target.classList.contains( 'sc-coupon-form' ) ) {
				return;
			}

			event.preventDefault();

			var input = qs( '.sc-coupon-form__input', event.target );
			var code = input ? input.value.trim() : '';

			if ( ! code ) {
				return;
			}

			handleAjaxResponse( post( 'sidecart_apply_coupon', { coupon_code: code } ) );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' !== event.key ) {
				return;
			}

			// The modal is the top-most layer when open — Escape closes it
			// first, and only the drawer itself on a second press, instead
			// of both jumping shut at once.
			if ( isVariationModalOpen() ) {
				closeVariationModal();
				return;
			}

			closeDrawer();
		} );
	}

	function bindWooCommerceEvents() {
		if ( ! $ ) {
			return;
		}

		$( document.body ).on( 'added_to_cart removed_from_cart', function ( event, fragments ) {
			applyFragments( fragments );

			if ( 'added_to_cart' === event.type && config.settings.auto_open ) {
				openDrawer();
			}
		} );

		// Generic "something changed, please refresh" signal — used by
		// plugins that don't fire 'added_to_cart' themselves after their own
		// custom add-to-cart AJAX call (e.g. a product bundle block).
		// Carries no fragments of its own, so fragments are fetched
		// directly here rather than assuming WooCommerce's own
		// cart-fragments.js is loaded and will eventually apply them.
		//
		// Only auto-opens when the item count actually increased, since this
		// same signal also fires for reasons that aren't an add-to-cart
		// (e.g. WooCommerce's own back-button/cache-expiry refresh) — opening
		// the drawer for those would be a false-positive annoyance.
		$( document.body ).on( 'wc_fragment_refresh', function () {
			var countBefore = getBadgeCount();

			refreshFragmentsDeduped().then( function () {
				if ( config.settings.auto_open && getBadgeCount() > countBefore ) {
					openDrawer();
				}
			} );
		} );
	}

	/**
	 * Bridges WooCommerce Blocks' own add-to-cart flow — Related Products,
	 * Products, Product Collection and similar blocks post straight to the
	 * Store API (wp-json/wc/store/v1/...) and never fire the classic jQuery
	 * 'added_to_cart' event bindWooCommerceEvents() above listens for, so
	 * without this the drawer never learns about a block-based add at all.
	 *
	 * These blocks run on the newer Interactivity API, which — unlike the
	 * classic editor — does NOT expose a global 'wp.data' registry on the
	 * front end (window.wp has no 'data' key there), and doesn't reliably fire
	 * the 'wc-blocks_added_to_cart' compat event either. So instead of
	 * depending on any one block implementation's internal JS, this wraps
	 * window.fetch itself: every one of these blocks — present or future —
	 * still has to call the Store API over the network to make a change
	 * stick server-side, so that's the one true common point to observe,
	 * regardless of which JS architecture the block above it happens to use.
	 * A GET (fetching cart state) is a no-op here; only a successful
	 * mutating call (POST/PUT/DELETE — add/update/remove item, coupon, or a
	 * batch wrapping any of those) triggers a fragments refresh.
	 */
	function bindStoreApiBridge() {
		if ( 'function' !== typeof window.fetch ) {
			return;
		}

		var originalFetch = window.fetch;

		window.fetch = function ( input, init ) {
			var promise = originalFetch.apply( window, arguments );
			var url = ( 'string' === typeof input ? input : input && input.url ) || '';
			var method = ( ( init && init.method ) || ( input && input.method ) || 'GET' ).toUpperCase();

			if ( -1 !== url.indexOf( '/wc/store/' ) && 'GET' !== method ) {
				promise.then( function ( response ) {
					if ( response && response.ok ) {
						var countBefore = getBadgeCount();

						refreshFragmentsDeduped().then( function () {
							if ( config.settings.auto_open && getBadgeCount() > countBefore ) {
								openDrawer();
							}
						} );
					}
				} );
			}

			return promise;
		};
	}

	/**
	 * Ajaxifies the single-product-page "Add to cart" form — WooCommerce
	 * only does this natively for shop/archive-loop buttons (.ajax_add_to_cart),
	 * never for the single-product page's own form, which normally submits
	 * as a full page reload. Posts to WooCommerce's real add_to_cart AJAX
	 * endpoint (never a private/custom one) and fires the same 'added_to_cart'
	 * event WooCommerce's own add-to-cart.js would, so bindWooCommerceEvents()
	 * above handles opening/applying fragments identically either way.
	 *
	 * Bails (letting the native form submission happen) for anything it
	 * can't confidently resolve a single product id for — grouped products
	 * (multiple quantity[id] inputs, no single product id) and any
	 * unrecognized form shape.
	 */
	function bindAjaxAddToCartForm() {
		document.addEventListener( 'submit', function ( event ) {
			if ( ! config.settings.ajax_add_to_cart ) {
				return;
			}

			var form = event.target;

			// The variation-picker sheet's own form submission is handled
			// entirely by its own dedicated handler above (which must run
			// regardless of the "Ajax add to cart" setting below) — without
			// this exclusion both handlers would react to the same submit
			// event and double-POST the add-to-cart request.
			if ( ! form.classList || ! form.classList.contains( 'cart' ) || form.classList.contains( 'grouped_form' ) || closest( form, '#sc-variation-modal' ) ) {
				return;
			}

			var variationInput = qs( 'input[name="variation_id"]', form );
			var variationId = variationInput ? parseInt( variationInput.value, 10 ) || 0 : 0;
			var addToCartInput = qs( '[name="add-to-cart"]', form );
			var productId = variationId > 0 ? variationId : ( addToCartInput ? parseInt( addToCartInput.value, 10 ) || 0 : 0 );

			if ( ! productId ) {
				return;
			}

			event.preventDefault();

			var quantityInput = qs( 'input[name="quantity"]', form );
			var quantity = quantityInput ? quantityInput.value : '1';
			var submitButton = qs( '.single_add_to_cart_button', form );

			if ( submitButton ) {
				submitButton.disabled = true;
				submitButton.classList.add( 'loading' );
			}

			var body = new URLSearchParams( { product_id: productId, quantity: quantity, sc_source: 'product_form' } );

			fetch( config.wcAddToCartUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( data ) {
					if ( data && data.error ) {
						if ( data.product_url ) {
							window.location.href = data.product_url;
						}

						return;
					}

					if ( $ ) {
						$( document.body ).trigger( 'added_to_cart', [ data.fragments, data.cart_hash ] );
					}
				} )
				.catch( function () {
					// Network/parse failure — fail safe to the native,
					// non-AJAX submission rather than silently doing nothing.
					form.submit();
				} )
				.finally( function () {
					if ( submitButton ) {
						submitButton.disabled = false;
						submitButton.classList.remove( 'loading' );
					}
				} );
		} );
	}

	/**
	 * "The theme's cart icon opens the drawer": the known theme icons and the
	 * merchant's selectors (config.triggerSelectors), and links to the cart
	 * page itself. Listens in the capture phase and stops the click there,
	 * so a theme's own mini-cart (Mini-Cart block, flyouts) doesn't open
	 * as well. A click with a modifier key (new tab) is left alone.
	 */
	function bindThemeCartIcon() {
		if ( ! config.themeIcon ) {
			return;
		}

		// A selector the browser can't parse would throw on every click.
		var selectors = ( config.triggerSelectors || [] ).filter( function ( selector ) {
			try {
				document.querySelector( selector );
				return true;
			} catch ( error ) {
				return false;
			}
		} );

		var pageOf = function ( href ) {
			try {
				var url = new URL( href, window.location.href );

				return url.search ? '' : url.origin + url.pathname.replace( /\/+$/, '' );
			} catch ( error ) {
				return '';
			}
		};
		var cartPage = pageOf( config.cartUrl );

		document.addEventListener(
			'click',
			function ( event ) {
				var target = event.target;

				if ( event.defaultPrevented || 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || closest( target, '#sc-drawer-root' ) ) {
					return;
				}

				var hit = selectors.some( function ( selector ) {
					return !! closest( target, selector );
				} );

				if ( ! hit && cartPage ) {
					var link = closest( target, 'a[href]' );

					hit = !! link && ! link.hash && pageOf( link.href ) === cartPage;
				}

				if ( ! hit ) {
					return;
				}

				event.preventDefault();
				event.stopPropagation();
				event.stopImmediatePropagation();
				openDrawer();
			},
			true
		);
	}

	function init() {
		cacheElements();
		bindThemeCartIcon();
		bindDelegatedEvents();
		bindWooCommerceEvents();
		bindStoreApiBridge();
		bindAjaxAddToCartForm();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )( window, document, window.jQuery );
