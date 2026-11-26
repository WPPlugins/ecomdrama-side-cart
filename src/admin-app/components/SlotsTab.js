import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Button from '@ecom-drama-ui/Button';
import { Card, CardBody, CardFooter } from '@ecom-drama-ui/Card';
import Toggle from '@ecom-drama-ui/Toggle';
import { useToast } from '@ecom-drama-ui/Toast';
import { getSettings, updateSettings } from '../api';
import './SlotsTab.css';
import errorMessage from '@ecom-drama-ui/errorMessage';

const SLOT_LABELS = {
	items: __( 'Cart Items', 'ecomdrama-side-cart' ),
	ship: __( 'Free Shipping Progress', 'ecomdrama-side-cart' ),
	pd: __( 'Progressive Discount', 'ecomdrama-side-cart' ),
	coupon: __( 'Coupon', 'ecomdrama-side-cart' ),
	cross_sell: __( 'Cross-sell section', 'ecomdrama-side-cart' ),
};

// Slots backed by another EcomDrama plugin only make sense to show/reorder
// here when that plugin is actually installed and active — otherwise the
// slot template itself already renders nothing on the storefront (see
// templates/slots/progressive-discount.php's class_exists() guard), so a
// row here would just be dead weight with no effect either way.
const SLOT_REQUIRED_PLUGIN = { pd: 'progressive-discount' };

// Mirrors Sidecart_Settings::SYSTEM_SLOTS on the PHP side — display-only here,
// since the server enforces the actual always-enabled invariant regardless
// of what this tab sends.
const REQUIRED_SLOTS = [ 'items' ];

// Header and Checkout & Totals are structurally fixed at the very top/bottom
// of the drawer (see Sidecart_Drawer_Renderer::render_body()) — never part of the
// `slots` array, never draggable, never toggleable. Shown here as plain,
// non-interactive rows purely so the merchant can see where the reorderable
// slots below actually sit relative to them, not because there's anything
// to configure.
const PINNED_TOP_LABEL = __( 'Header', 'ecomdrama-side-cart' );
const PINNED_BOTTOM_LABEL = __( 'Checkout & Totals', 'ecomdrama-side-cart' );

export default function SlotsTab() {
	const [ slots, setSlots ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ dragIndex, setDragIndex ] = useState( null );
	const toast = useToast();

	useEffect( () => {
		getSettings().then( ( settings ) => setSlots( settings.slots ) );
	}, [] );

	if ( ! slots ) {
		return (
			<Card>
				<CardBody>
					<p>{ __( 'Loading…', 'ecomdrama-side-cart' ) }</p>
				</CardBody>
			</Card>
		);
	}

	const installedPlugins = window.sidecartAdminApp?.installedPlugins || [];
	const isPluginInstalled = ( slug ) => installedPlugins.some( ( plugin ) => plugin.slug === slug );
	const isSlotAvailable = ( key ) => ! SLOT_REQUIRED_PLUGIN[ key ] || isPluginInstalled( SLOT_REQUIRED_PLUGIN[ key ] );

	const toggleSlot = ( key, on ) => {
		setSlots( ( current ) => current.map( ( slot ) => ( slot.key === key ? { ...slot, enabled: on } : slot ) ) );
	};

	const moveSlot = ( fromIndex, toIndex ) => {
		setSlots( ( current ) => {
			const next = current.slice();
			const [ moved ] = next.splice( fromIndex, 1 );
			next.splice( toIndex, 0, moved );
			return next;
		} );
	};

	const handleSave = () => {
		setSaving( true );

		getSettings()
			.then( ( fresh ) => updateSettings( { ...fresh, slots } ) )
			.then( ( saved ) => {
				setSlots( saved.slots );
				setSaving( false );
				toast.success( __( 'Saved.', 'ecomdrama-side-cart' ) );
			} )
			.catch( ( err ) => {
				setSaving( false );
				toast.error( errorMessage( err, __( 'Could not save settings. Please try again.', 'ecomdrama-side-cart' ) ) );
			} );
	};

	// Pairs each slot with its real index in the underlying `slots` array
	// (not the filtered display position) so drag-and-drop reordering keeps
	// operating on correct indices even while an unavailable slot's row is
	// hidden from view — see moveSlot(), which splices by index.
	const displaySlots = slots
		.map( ( slot, index ) => ( { slot, index } ) )
		.filter( ( { slot } ) => isSlotAvailable( slot.key ) );

	return (
		<Card className="sc-editor-card">
			<div className="sc-editor-card__title">{ __( 'Cart content slots', 'ecomdrama-side-cart' ) }</div>
			<div className="sc-editor-card__subtitle">
				{ __( 'Drag to reorder. Cart Items is always shown; optional slots can be turned off. Header and Checkout & Totals are shown for orientation only — they\'re fixed at the top/bottom of the drawer and can\'t be moved.', 'ecomdrama-side-cart' ) }
			</div>

			<ul className="sc-slots-list">
				<li className="sc-slots-list__item sc-slots-list__item--pinned">
					<span className="sc-slots-list__handle" aria-hidden="true" />
					<span className="sc-slots-list__label">{ PINNED_TOP_LABEL }</span>
					<span className="sc-slots-list__required">{ __( 'Required', 'ecomdrama-side-cart' ) }</span>
				</li>

				{ displaySlots.map( ( { slot, index } ) => (
					<li
						key={ slot.key }
						className={ `sc-slots-list__item${ dragIndex === index ? ' is-dragging' : '' }` }
						draggable
						onDragStart={ () => setDragIndex( index ) }
						onDragEnter={ () => {
							if ( null !== dragIndex && dragIndex !== index ) {
								moveSlot( dragIndex, index );
								setDragIndex( index );
							}
						} }
						onDragOver={ ( event ) => event.preventDefault() }
						onDragEnd={ () => setDragIndex( null ) }
					>
						<span className="sc-slots-list__handle" aria-hidden="true">
							⠿
						</span>
						<span className="sc-slots-list__label">{ SLOT_LABELS[ slot.key ] || slot.key }</span>
						{ REQUIRED_SLOTS.includes( slot.key ) ? (
							<span className="sc-slots-list__required">{ __( 'Required', 'ecomdrama-side-cart' ) }</span>
						) : (
							<Toggle
								checked={ !! slot.enabled }
								onChange={ ( on ) => toggleSlot( slot.key, on ) }
								ariaLabel={ SLOT_LABELS[ slot.key ] || slot.key }
							/>
						) }
					</li>
				) ) }

				<li className="sc-slots-list__item sc-slots-list__item--pinned">
					<span className="sc-slots-list__handle" aria-hidden="true" />
					<span className="sc-slots-list__label">{ PINNED_BOTTOM_LABEL }</span>
					<span className="sc-slots-list__required">{ __( 'Required', 'ecomdrama-side-cart' ) }</span>
				</li>
			</ul>

			<CardFooter>
				<Button variant="primary" isBusy={ saving } disabled={ saving } onClick={ handleSave }>
					{ __( 'Save settings', 'ecomdrama-side-cart' ) }
				</Button>
			</CardFooter>
		</Card>
	);
}
