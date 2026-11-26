/**
 * "Side Cart — Mini cart icon" block — editor side. Server-rendered (Sidecart_Cart_Icon,
 * same markup as the [side_cart_icon] shortcode); the editor shows that
 * output and lets the block override the defaults from Side Cart →
 * Settings. Plain wp.element.createElement, no build step.
 */
( function ( blocks, element, blockEditor, components, i18n, ServerSideRender ) {
	var el = element.createElement;
	var __ = i18n.__;

	var ICONS = [
		{ value: '', label: __( 'Default (from Side Cart settings)', 'ecomdrama-side-cart' ) },
		{ value: 'cart-1', label: __( 'Icon 1', 'ecomdrama-side-cart' ) },
		{ value: 'cart-2', label: __( 'Icon 2', 'ecomdrama-side-cart' ) },
		{ value: 'cart-3', label: __( 'Icon 3', 'ecomdrama-side-cart' ) },
		{ value: 'cart-4', label: __( 'Icon 4', 'ecomdrama-side-cart' ) },
		{ value: 'cart-5', label: __( 'Icon 5', 'ecomdrama-side-cart' ) },
	];

	var BADGES = [
		{ value: '', label: __( 'Default (from Side Cart settings)', 'ecomdrama-side-cart' ) },
		{ value: 'count', label: __( 'Item count', 'ecomdrama-side-cart' ) },
		{ value: 'total', label: __( 'Cart total', 'ecomdrama-side-cart' ) },
		{ value: 'both', label: __( 'Count and total', 'ecomdrama-side-cart' ) },
		{ value: 'none', label: __( 'Icon only', 'ecomdrama-side-cart' ) },
	];

	blocks.registerBlockType( 'side-cart/cart-icon', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var patch = {};
					patch[ key ] = value;
					props.setAttributes( patch );
				};
			};

			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Mini cart icon', 'ecomdrama-side-cart' ) },
						el( components.SelectControl, { label: __( 'Icon', 'ecomdrama-side-cart' ), value: attributes.icon, options: ICONS, onChange: set( 'icon' ), __nextHasNoMarginBottom: true } ),
						el( components.SelectControl, { label: __( 'Shows', 'ecomdrama-side-cart' ), value: attributes.badge, options: BADGES, onChange: set( 'badge' ), __nextHasNoMarginBottom: true } ),
						el( components.TextControl, {
							label: __( 'Text next to the icon', 'ecomdrama-side-cart' ),
							help: __( 'Leave empty to use the text from Side Cart settings.', 'ecomdrama-side-cart' ),
							value: attributes.label,
							onChange: set( 'label' ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					blockEditor.useBlockProps(),
					el( ServerSideRender, { block: 'side-cart/cart-icon', attributes: attributes } )
				)
			);
		},
		save: function () {
			return null; // Dynamic block: the front end comes from Sidecart_Cart_Icon::render_block().
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n, window.wp.serverSideRender );
