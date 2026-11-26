import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Card, CardBody } from '@ecom-drama-ui/Card';
import SettingsRow from '@ecom-drama-ui/SettingsRow';
import SegmentedControl from '@ecom-drama-ui/SegmentedControl';
import ColorField from '@ecom-drama-ui/ColorField';
import TextField from '@ecom-drama-ui/TextField';
import Toggle from '@ecom-drama-ui/Toggle';
import { getSettings } from '../api';
import SaveFooter from './SaveFooter';
import './StylingTab.css';

const BADGE_OPTIONS = [
	{ value: 'count', label: __( 'Count', 'ecomdrama-side-cart' ) },
	{ value: 'total', label: __( 'Total', 'ecomdrama-side-cart' ) },
	{ value: 'both', label: __( 'Both', 'ecomdrama-side-cart' ) },
	{ value: 'none', label: __( 'Icon only', 'ecomdrama-side-cart' ) },
];

// Badge text in the previews (an example cart: 2 items).
const PREVIEW_BADGE = {
	count: '2',
	total: '€49.00',
	both: '2 · €49.00',
	none: '',
};

const IMAGE_SIZE_OPTIONS = [
	{ value: '56', label: '56px' },
	{ value: '64', label: '64px' },
	{ value: '80', label: '80px' },
];

// Mirrors Sidecart_Settings::ICON_OPTIONS on the PHP side.
export const ICON_OPTIONS = [ 'cart-1', 'cart-2', 'cart-3', 'cart-4', 'cart-5' ];

// Mirrors Sidecart_Settings::TRIGGER_ICON_OPTIONS — same icons, plus 'none' since
// the Trigger icon itself can be turned off entirely.
const TRIGGER_ICON_OPTIONS = [ 'none', ...ICON_OPTIONS ];

const ICONS_BASE_URL = ( window.sidecartAdminApp?.pluginUrl || '' ) + 'assets/images/icons/';

export function IconPicker( { options, value, onChange } ) {
	return (
		<div className="sc-icon-picker">
			{ options.map( ( icon ) => (
				<button
					key={ icon }
					type="button"
					className={ `sc-icon-picker__option${ icon === value ? ' is-selected' : '' }` }
					aria-pressed={ icon === value }
					aria-label={ icon }
					onClick={ () => onChange( icon ) }
				>
					{ 'none' === icon ? (
						<span className="sc-icon-picker__none">{ __( 'None', 'ecomdrama-side-cart' ) }</span>
					) : (
						<img src={ `${ ICONS_BASE_URL }${ icon }.svg` } alt="" />
					) }
				</button>
			) ) }
		</div>
	);
}

/**
 * The Styling tab: the drawer, then the two cart icons shoppers click —
 * each in its own card with a preview, so they aren't mistaken for one
 * another: the floating button (a corner of the screen) and the mini cart
 * icon (in a header or menu; General → Where shoppers open the cart).
 * Each card saves only its own keys (SaveFooter).
 */
export default function StylingTab() {
	const [ settings, setSettings ] = useState( null );

	useEffect( () => {
		getSettings().then( setSettings );
	}, [] );

	if ( ! settings ) {
		return (
			<Card>
				<CardBody>
					<p>{ __( 'Loading…', 'ecomdrama-side-cart' ) }</p>
				</CardBody>
			</Card>
		);
	}

	const update = ( patch ) => setSettings( ( current ) => ( { ...current, styling: { ...current.styling, ...patch } } ) );
	const updateGeneral = ( patch ) => setSettings( ( current ) => ( { ...current, general: { ...current.general, ...patch } } ) );
	const updateIcon = ( patch ) => setSettings( ( current ) => ( { ...current, cart_icon: { ...current.cart_icon, ...patch } } ) );
	const styling = settings.styling;

	return (
		<>
			<DrawerStylingCard settings={ settings } setSettings={ setSettings } styling={ styling } update={ update } />
			<FloatingButtonCard settings={ settings } setSettings={ setSettings } update={ update } updateGeneral={ updateGeneral } />
			<MiniCartIconCard settings={ settings } setSettings={ setSettings } updateIcon={ updateIcon } />
		</>
	);
}

/**
 * A card title with a small preview of what the card styles.
 */
function PreviewHead( { title, subtitle, preview } ) {
	return (
		<div className="sc-preview-head">
			<div>
				<div className="sc-editor-card__title">{ title }</div>
				<div className="sc-editor-card__subtitle">{ subtitle }</div>
			</div>
			<div className="sc-preview-head__preview" aria-hidden="true">
				{ preview }
			</div>
		</div>
	);
}

function FloatingButtonCard( { settings, setSettings, update, updateGeneral } ) {
	const styling = settings.styling;
	const badge = PREVIEW_BADGE[ settings.general.badge_mode ] || '';

	const preview = (
		<span className="sc-preview-screen">
			{ /* Same look as .sc-trigger in drawer.css, scaled down. */ }
			<span className={ `sc-preview-floating sc-preview-floating--badge-${ settings.general.badge_mode }` }>
				{ 'none' !== styling.icon && <span className="sc-preview-mask sc-preview-floating__icon" style={ { '--sc-preview-icon': `url(${ ICONS_BASE_URL }${ styling.icon }.svg)` } } /> }
				{ badge && <span>{ badge }</span> }
			</span>
		</span>
	);

	return (
		<Card className="sc-editor-card">
			<PreviewHead
				title={ __( 'Floating button', 'ecomdrama-side-cart' ) }
				subtitle={ __( 'The cart button in a corner of the screen. Turn it on and choose the corner under General → Where shoppers open the cart.', 'ecomdrama-side-cart' ) }
				preview={ preview }
			/>

			<SettingsRow
				label={ __( 'Icon', 'ecomdrama-side-cart' ) }
				control={ <IconPicker options={ TRIGGER_ICON_OPTIONS } value={ styling.icon } onChange={ ( icon ) => update( { icon } ) } /> }
			/>

			<SettingsRow
				label={ __( 'Shows', 'ecomdrama-side-cart' ) }
				help={ __( 'The number of items in the cart, the cart total, both, or the icon alone.', 'ecomdrama-side-cart' ) }
				control={ <SegmentedControl options={ BADGE_OPTIONS } value={ settings.general.badge_mode } onChange={ ( badge_mode ) => updateGeneral( { badge_mode } ) } /> }
			/>

			<SettingsRow
				label={ __( 'Use this icon in the Checkout button too', 'ecomdrama-side-cart' ) }
				help={ __( 'Shows the floating button’s icon (if any) to the left of the "Checkout" label in the drawer.', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! styling.checkout_use_trigger_icon } onChange={ ( checkout_use_trigger_icon ) => update( { checkout_use_trigger_icon } ) } /> }
				isLast
			/>

			<SaveFooter settings={ settings } setSettings={ setSettings } keys={ { styling: [ 'icon', 'checkout_use_trigger_icon' ], general: [ 'badge_mode' ] } } />
		</Card>
	);
}

function MiniCartIconCard( { settings, setSettings, updateIcon } ) {
	const icon = settings.cart_icon;
	// '' = the floating button's icon.
	const value = icon.icon || ( ICON_OPTIONS.includes( settings.styling.icon ) ? settings.styling.icon : 'cart-4' );
	const showCount = 'count' === icon.badge || 'both' === icon.badge;
	const showTotal = 'total' === icon.badge || 'both' === icon.badge;

	const preview = (
		<span className="sc-preview-header">
			<span className="sc-preview-mini">
				<span className="sc-preview-mini__icon">
					<span className="sc-preview-mask sc-preview-mask--ink" style={ { '--sc-preview-icon': `url(${ ICONS_BASE_URL }${ value }.svg)` } } />
					{ showCount && <span className="sc-preview-mini__count" style={ { background: settings.styling.accent } }>2</span> }
				</span>
				{ icon.label && <span>{ icon.label }</span> }
				{ showTotal && <strong>€49.00</strong> }
			</span>
		</span>
	);

	return (
		<Card className="sc-editor-card">
			<PreviewHead
				title={ __( 'Mini cart icon', 'ecomdrama-side-cart' ) }
				subtitle={ __( 'Side Cart’s icon for a header or menu — added to a menu, or with the shortcode or block (General → Where shoppers open the cart). It takes the colour and size of the text around it.', 'ecomdrama-side-cart' ) }
				preview={ preview }
			/>

			<SettingsRow
				label={ __( 'Icon', 'ecomdrama-side-cart' ) }
				control={ <IconPicker options={ ICON_OPTIONS } value={ value } onChange={ ( choice ) => updateIcon( { icon: choice } ) } /> }
			/>

			<SettingsRow
				label={ __( 'Shows', 'ecomdrama-side-cart' ) }
				help={ __( 'The number of items in the cart, the cart total, both, or the icon alone.', 'ecomdrama-side-cart' ) }
				control={ <SegmentedControl options={ BADGE_OPTIONS } value={ icon.badge } onChange={ ( badge ) => updateIcon( { badge } ) } /> }
			/>

			<SettingsRow
				label={ __( 'Text next to the icon', 'ecomdrama-side-cart' ) }
				help={ __( 'Optional, for example “Cart”.', 'ecomdrama-side-cart' ) }
				control={ <TextField value={ icon.label } maxLength={ 40 } onChange={ ( label ) => updateIcon( { label } ) } /> }
				isLast
			/>

			<SaveFooter settings={ settings } setSettings={ setSettings } keys={ { cart_icon: [ 'icon', 'badge', 'label' ] } } />
		</Card>
	);
}

function DrawerStylingCard( { settings, setSettings, styling, update } ) {
	return (
		<Card className="sc-editor-card">
			<div className="sc-editor-card__title">{ __( 'Drawer styling', 'ecomdrama-side-cart' ) }</div>
			<div className="sc-editor-card__subtitle">
				{ __( 'The look of the cart drawer on the site.', 'ecomdrama-side-cart' ) }
			</div>
			<SettingsRow
				label={ __( 'Position', 'ecomdrama-side-cart' ) }
				help={ __( 'The position of the cart drawer on the site.', 'ecomdrama-side-cart' ) }
				control={
					<SegmentedControl
						options={ [
							{ value: 'left', label: __( 'Left', 'ecomdrama-side-cart' ) },
							{ value: 'right', label: __( 'Right', 'ecomdrama-side-cart' ) },
						] }
						value={ styling.position }
						onChange={ ( position ) => update( { position } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Width', 'ecomdrama-side-cart' ) }
				help={ __( 'The width of the cart drawer.', 'ecomdrama-side-cart' ) }
				control={
					<div className="sc-range-field">
						<input
							type="range"
							min="340"
							max="520"
							step="10"
							value={ styling.width }
							onChange={ ( event ) => update( { width: Number( event.target.value ) } ) }
						/>
						<span className="sc-range-field__value">{ styling.width }px</span>
					</div>
				}
			/>

			<SettingsRow
				label={ __( 'Corner radius', 'ecomdrama-side-cart' ) }
				help={ __( 'The radius of the corners of the cart drawer.', 'ecomdrama-side-cart' ) }
				control={
					<div className="sc-range-field">
						<input
							type="range"
							min="0"
							max="20"
							step="2"
							value={ styling.radius }
							onChange={ ( event ) => update( { radius: Number( event.target.value ) } ) }
						/>
						<span className="sc-range-field__value">{ styling.radius }px</span>
					</div>
				}
			/>

			<SettingsRow
				label={ __( 'Corner style', 'ecomdrama-side-cart' ) }
				help={ __( 'Applies to the product image, quantity stepper, coupon field/button and checkout button.', 'ecomdrama-side-cart' ) }
				control={
					<SegmentedControl
						options={ [
							{ value: 'sharp', label: __( 'Sharp', 'ecomdrama-side-cart' ) },
							{ value: 'rounded', label: __( 'Rounded', 'ecomdrama-side-cart' ) },
						] }
						value={ styling.corner_style }
						onChange={ ( corner_style ) => update( { corner_style } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Accent color', 'ecomdrama-side-cart' ) }
				help={ __( 'Used for the checkout button, the free-shipping progress bar and the mini cart icon’s count.', 'ecomdrama-side-cart' ) }
				control={ <ColorField value={ styling.accent } onChange={ ( accent ) => update( { accent } ) } /> }
			/>

			<SettingsRow
				label={ __( 'Product image size', 'ecomdrama-side-cart' ) }
				help={ __( 'The size of the product images in the cart drawer.', 'ecomdrama-side-cart' ) }
				control={
					<SegmentedControl
						options={ IMAGE_SIZE_OPTIONS }
						value={ styling.image_size }
						onChange={ ( image_size ) => update( { image_size } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Header title', 'ecomdrama-side-cart' ) }
				help={ __( 'Leave empty to use the default "Your cart".', 'ecomdrama-side-cart' ) }
				control={
					<TextField
						value={ styling.header_title }
						placeholder={ __( 'Your cart', 'ecomdrama-side-cart' ) }
						onChange={ ( header_title ) => update( { header_title } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Coupon label', 'ecomdrama-side-cart' ) }
				help={ __( 'Leave empty to use the default "Add your discount code".', 'ecomdrama-side-cart' ) }
				control={
					<TextField
						value={ styling.coupon_label }
						placeholder={ __( 'Add your discount code', 'ecomdrama-side-cart' ) }
						onChange={ ( coupon_label ) => update( { coupon_label } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Show total in Checkout button', 'ecomdrama-side-cart' ) }
				help={ __( 'Adds the cart total after the "Checkout" label, e.g. "Checkout €40.00".', 'ecomdrama-side-cart' ) }
				control={
					<Toggle
						checked={ !! styling.checkout_show_total }
						onChange={ ( checkout_show_total ) => update( { checkout_show_total } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Continue shopping button', 'ecomdrama-side-cart' ) }
				help={ __( 'A button under Checkout that closes the cart drawer, so shoppers can add a product and keep browsing. Useful for stores with many products.', 'ecomdrama-side-cart' ) }
				control={
					<Toggle
						checked={ !! styling.continue_button }
						onChange={ ( continue_button ) => update( { continue_button } ) }
					/>
				}
			/>

			{ styling.continue_button && (
				<SettingsRow
					label={ __( 'Continue shopping text', 'ecomdrama-side-cart' ) }
					help={ __( 'Leave empty to use the default "Continue shopping".', 'ecomdrama-side-cart' ) }
					control={
						<TextField
							value={ styling.continue_text }
							placeholder={ __( 'Continue shopping', 'ecomdrama-side-cart' ) }
							onChange={ ( continue_text ) => update( { continue_text } ) }
						/>
					}
				/>
			) }

			<SettingsRow
				label={ __( 'Animate open/close', 'ecomdrama-side-cart' ) }
				help={ __( 'Animate the cart drawer when it is opened or closed with a smooth slide transition.', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! styling.animation } onChange={ ( animation ) => update( { animation } ) } /> }
				isLast
			/>

			<SaveFooter
				settings={ settings }
				setSettings={ setSettings }
				keys={ { styling: [ 'position', 'width', 'radius', 'corner_style', 'accent', 'image_size', 'header_title', 'coupon_label', 'checkout_show_total', 'continue_button', 'continue_text', 'animation' ] } }
			/>
		</Card>
	);
}
