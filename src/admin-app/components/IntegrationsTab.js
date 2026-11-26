import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Card, CardBody } from '@ecom-drama-ui/Card';
import StatusPill from '@ecom-drama-ui/StatusPill';
import Toggle from '@ecom-drama-ui/Toggle';
import { useToast } from '@ecom-drama-ui/Toast';
import { getSettings, updateSettings } from '../api';
import './IntegrationsTab.css';
import errorMessage from '@ecom-drama-ui/errorMessage';

/**
 * Progressive Discount is the only real integration Side Cart has today —
 * it genuinely consumes PD's live campaign/progress data (see
 * templates/slots/progressive-discount.php), so "Installed" here means
 * "installed and actually working as a slot", not just "present on disk".
 *
 * The toggle on the card is the same on/off switch as that integration's row
 * on the Slots tab — reframed here as "is this integration offered at all"
 * rather than "where does it sit in the order". There's no separate schema
 * field for this because nothing yet distinguishes the two meanings.
 */
export default function IntegrationsTab() {
	const [ slots, setSlots ] = useState( null );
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
	const isInstalled = ( slug ) => installedPlugins.some( ( plugin ) => plugin.slug === slug );

	const toggleIntegration = ( key, on ) => {
		const next = slots.map( ( slot ) => ( slot.key === key ? { ...slot, enabled: on } : slot ) );
		setSlots( next );

		getSettings()
			.then( ( fresh ) => updateSettings( { ...fresh, slots: next } ) )
			.catch( ( err ) => {
				setSlots( slots );
				toast.error( errorMessage( err, __( 'Could not update this integration. Please try again.', 'ecomdrama-side-cart' ) ) );
			} );
	};

	const findSlot = ( key ) => slots.find( ( slot ) => slot.key === key );

	return (
		<>
			<Card className="sc-editor-card">
				<div className="sc-editor-card__title">{ __( 'Ecom drama ecosystem integrations', 'ecomdrama-side-cart' ) }</div>
				<div className="sc-editor-card__subtitle">
					{ __( 'Side Cart consumes data from other EcomDrama plugins.', 'ecomdrama-side-cart' ) }
				</div>

				<IntegrationCard
					name={ __( 'Progressive Discount', 'ecomdrama-side-cart' ) }
					description={ __( 'Cart-value reward campaigns: discounts, free shipping and gifts.', 'ecomdrama-side-cart' ) }
					installed={ isInstalled( 'progressive-discount' ) }
					enabled={ !! findSlot( 'pd' )?.enabled }
					onChange={ ( on ) => toggleIntegration( 'pd', on ) }
				/>

				<div className="sc-integrations-callout">
					{ __( 'If an integration returns invalid data, Side Cart hides that slot for the session, logs it once, and carries on — a broken integration never breaks the cart.', 'ecomdrama-side-cart' ) }
				</div>
			</Card>
		</>
	);
}

function IntegrationCard( { name, description, installed, enabled, onChange, disabled } ) {
	let statusLabel = __( 'Not installed', 'ecomdrama-side-cart' );

	if ( installed ) {
		statusLabel = enabled
			? __( 'Installed · Enabled', 'ecomdrama-side-cart' )
			: __( 'Installed · Disabled', 'ecomdrama-side-cart' );
	}

	return (
		<div className={ `sc-integration-card${ disabled ? ' is-disabled' : '' }` }>
			<div className="sc-integration-card__body">
				<div className="sc-integration-card__name">
					{ name }
					<StatusPill status={ installed && enabled ? 'pd-active' : 'not-installed' } label={ statusLabel } />
				</div>
				<p className="sc-integration-card__description">{ description }</p>
			</div>
			{ ! disabled && (
				<Toggle checked={ !! enabled } onChange={ onChange } ariaLabel={ name } disabled={ ! installed } />
			) }
		</div>
	);
}
