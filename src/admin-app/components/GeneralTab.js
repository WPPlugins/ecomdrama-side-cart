import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Button from '@ecom-drama-ui/Button';
import { Card, CardBody } from '@ecom-drama-ui/Card';
import SettingsRow from '@ecom-drama-ui/SettingsRow';
import SelectField from '@ecom-drama-ui/SelectField';
import TextareaField from '@ecom-drama-ui/TextareaField';
import Toggle from '@ecom-drama-ui/Toggle';
import { getSettings } from '../api';
import SaveFooter from './SaveFooter';

const SHORTCODE = '[side_cart_icon]';

// The active theme's menu locations (location => name) and whether it is a block theme.
const MENU_LOCATIONS = window.sidecartAdminApp?.menuLocations || {};
const IS_BLOCK_THEME = !! window.sidecartAdminApp?.isBlockTheme;

/**
 * The General tab:
 * - "Cart drawer behaviour": what the drawer does;
 * - "Where shoppers open the cart": every way to open it, each in its own
 *   panel — they all work together. How the floating button and the mini
 *   cart icon look is in the Styling tab.
 *
 * The cards share one copy of the settings; each saves only its own keys
 * (SaveFooter), so saving one never undoes another's unsaved edits or the
 * header's on/off switch (MasterToggle, /status).
 */
export default function GeneralTab() {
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

	const updateGeneral = ( patch ) => setSettings( ( current ) => ( { ...current, general: { ...current.general, ...patch } } ) );
	const updateIcon = ( patch ) => setSettings( ( current ) => ( { ...current, cart_icon: { ...current.cart_icon, ...patch } } ) );

	return (
		<>
			<BehaviourCard settings={ settings } setSettings={ setSettings } updateGeneral={ updateGeneral } />
			<OpenCartCard settings={ settings } setSettings={ setSettings } updateGeneral={ updateGeneral } updateIcon={ updateIcon } />
		</>
	);
}

function BehaviourCard( { settings, setSettings, updateGeneral } ) {
	const general = settings.general;

	return (
		<Card className="sc-editor-card">
			<div className="sc-editor-card__title">{ __( 'Cart drawer behaviour', 'ecomdrama-side-cart' ) }</div>
			<div className="sc-editor-card__subtitle">{ __( 'What the drawer does when products are added.', 'ecomdrama-side-cart' ) }</div>

			<SettingsRow
				label={ __( 'AJAX add to cart on product page', 'ecomdrama-side-cart' ) }
				help={ __( 'WooCommerce only does this automatically for shop/category page buttons — without it, the single product page\'s own "Add to cart" reloads the whole page instead of updating the drawer.', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! general.ajax_add_to_cart } onChange={ ( ajax_add_to_cart ) => updateGeneral( { ajax_add_to_cart } ) } /> }
			/>

			<SettingsRow
				label={ __( 'Auto-open on add to cart', 'ecomdrama-side-cart' ) }
				help={ __( 'Slide the drawer open automatically whenever a product is added to the cart.', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! general.auto_open } onChange={ ( auto_open ) => updateGeneral( { auto_open } ) } /> }
				isLast
			/>

			<SaveFooter settings={ settings } setSettings={ setSettings } keys={ { general: [ 'ajax_add_to_cart', 'auto_open' ] } } />
		</Card>
	);
}

/**
 * One way to open the cart: a titled panel with its own settings.
 *
 * @param {Object} props
 * @param {string} props.title
 * @param {string} props.intro
 * @param {*}      [props.styling] Where its look is set (shown under the intro).
 * @param {*}      props.children
 */
function Way( { title, intro, styling, children } ) {
	return (
		<section className="sc-way">
			<div className="sc-way__head">
				<div className="sc-way__title">{ title }</div>
				<div className="sc-way__intro">{ intro }</div>
				{ styling && <div className="sc-way__styling">{ styling }</div> }
			</div>
			{ children }
		</section>
	);
}

function OpenCartCard( { settings, setSettings, updateGeneral, updateIcon } ) {
	const general = settings.general;
	const icon = settings.cart_icon;
	const [ copied, setCopied ] = useState( false );

	const copyShortcode = () => {
		if ( ! window.navigator.clipboard ) {
			return;
		}

		window.navigator.clipboard
			.writeText( SHORTCODE )
			.then( () => {
				setCopied( true );
				setTimeout( () => setCopied( false ), 1500 );
			} )
			.catch( () => {} );
	};

	return (
		<Card className="sc-editor-card">
			<div className="sc-editor-card__title">{ __( 'Where shoppers open the cart', 'ecomdrama-side-cart' ) }</div>
			<div className="sc-editor-card__subtitle">{ __( 'These all work together — turn on as many as you need.', 'ecomdrama-side-cart' ) }</div>

			<Way
				title={ __( 'Floating button', 'ecomdrama-side-cart' ) }
				intro={ __( 'A cart button that stays in a corner of the screen.', 'ecomdrama-side-cart' ) }
				styling={ __( 'Its icon and what it shows: Styling → Floating button.', 'ecomdrama-side-cart' ) }
			>
				<SettingsRow
					label={ __( 'Show the floating button', 'ecomdrama-side-cart' ) }
					control={ <Toggle checked={ !! general.trigger } onChange={ ( trigger ) => updateGeneral( { trigger } ) } /> }
					isLast={ ! general.trigger }
				/>

				{ general.trigger && (
					<SettingsRow
						label={ __( 'Position', 'ecomdrama-side-cart' ) }
						control={
							<SelectField value={ general.trigger_position } onChange={ ( trigger_position ) => updateGeneral( { trigger_position } ) }>
								<option value="floating_right">{ __( 'Bottom right', 'ecomdrama-side-cart' ) }</option>
								<option value="floating_left">{ __( 'Bottom left', 'ecomdrama-side-cart' ) }</option>
							</SelectField>
						}
						isLast
					/>
				) }
			</Way>

			<Way
				title={ __( 'Your theme’s cart icon', 'ecomdrama-side-cart' ) }
				intro={ __( 'Clicks on the theme’s own cart icon and on links to the cart page open the drawer instead, and the theme’s own mini-cart stays closed. Works with Storefront, Astra, Kadence, Blocksy, Flatsome, Divi, OceanWP, Elementor and WooCommerce’s Mini-Cart block.', 'ecomdrama-side-cart' ) }
			>
				<SettingsRow
					label={ __( 'Open the drawer from the theme’s cart icon', 'ecomdrama-side-cart' ) }
					control={ <Toggle checked={ !! icon.theme_icon } onChange={ ( theme_icon ) => updateIcon( { theme_icon } ) } /> }
					isLast={ ! icon.theme_icon }
				/>

				{ icon.theme_icon && (
					<SettingsRow
						label={ __( 'Other cart icons', 'ecomdrama-side-cart' ) }
						help={ __( 'For a theme not listed above: the CSS selector of its cart icon, one per line — for example .my-header-cart', 'ecomdrama-side-cart' ) }
						control={ <TextareaField value={ icon.theme_selectors } rows={ 2 } onChange={ ( theme_selectors ) => updateIcon( { theme_selectors } ) } /> }
						isLast
					/>
				) }
			</Way>

			<p className="sc-settings-tip">
				{ __( 'Your theme shows a cart icon? Use the switch above. It doesn’t? Add the mini cart icon below — using both shows two cart icons.', 'ecomdrama-side-cart' ) }
			</p>

			<Way
				title={ __( 'Mini cart icon', 'ecomdrama-side-cart' ) }
				intro={ __( 'Side Cart’s own cart icon with the item count or total, for a header or menu without one.', 'ecomdrama-side-cart' ) }
				styling={ __( 'Its icon, what it shows and its text: Styling → Mini cart icon.', 'ecomdrama-side-cart' ) }
			>
				<SettingsRow
					label={ __( 'Add to a menu', 'ecomdrama-side-cart' ) }
					help={ __( 'At the end of the menu.', 'ecomdrama-side-cart' ) }
					control={
						<SelectField value={ icon.menu_location } onChange={ ( menu_location ) => updateIcon( { menu_location } ) }>
							<option value="">{ __( 'Don’t add', 'ecomdrama-side-cart' ) }</option>
							{ Object.entries( MENU_LOCATIONS ).map( ( [ location, name ] ) => (
								<option key={ location } value={ location }>
									{ name }
								</option>
							) ) }
							{ IS_BLOCK_THEME && <option value="navigation_block">{ __( 'Next to the header navigation', 'ecomdrama-side-cart' ) }</option> }
							{ icon.menu_location && 'navigation_block' !== icon.menu_location && ! MENU_LOCATIONS[ icon.menu_location ] && (
								<option value={ icon.menu_location }>{ __( 'A menu location of another theme', 'ecomdrama-side-cart' ) }</option>
							) }
						</SelectField>
					}
				/>

				<SettingsRow
					label={ __( 'Place it anywhere', 'ecomdrama-side-cart' ) }
					help={ __( 'The shortcode works wherever shortcodes do (classic widgets, page builders); in the block editor and Site Editor use the “Side Cart — Mini cart icon” block. Their icon, badge and label attributes or block settings change the look of one icon.', 'ecomdrama-side-cart' ) }
					control={
						<span className="sc-shortcode">
							<code>{ SHORTCODE }</code>
							<Button variant="secondary" onClick={ copyShortcode }>
								{ copied ? __( 'Copied', 'ecomdrama-side-cart' ) : __( 'Copy', 'ecomdrama-side-cart' ) }
							</Button>
						</span>
					}
					isLast
				/>
			</Way>

			<Way
				title={ __( 'Your own link or button', 'ecomdrama-side-cart' ) }
				intro={
					<>
						{ __( 'Always on, nothing to set: a menu item or link to', 'ecomdrama-side-cart' ) } <code>#side-cart</code>
						{ ', ' }
						{ __( 'or any element with the CSS class', 'ecomdrama-side-cart' ) } <code>sc-open-cart</code> { __( 'or the attribute', 'ecomdrama-side-cart' ) } <code>data-sc-open-cart</code>{ '.' }
					</>
				}
			/>

			<SaveFooter
				settings={ settings }
				setSettings={ setSettings }
				keys={ {
					general: [ 'trigger', 'trigger_position' ],
					cart_icon: [ 'theme_icon', 'theme_selectors', 'menu_location' ],
				} }
			/>
		</Card>
	);
}
