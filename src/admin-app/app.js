import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';
import AppHeader from '@ecom-drama-ui/AppHeader';
import PluginTabs from '@ecom-drama-ui/PluginTabs';
import { ToastProvider, useToast } from '@ecom-drama-ui/Toast';
import ExplorePlugins from '@ecom-drama-ui/ExplorePlugins';
import MasterToggle from './components/MasterToggle';
import GeneralTab from './components/GeneralTab';
import SlotsTab from './components/SlotsTab';
import StylingTab from './components/StylingTab';
import CrossSellTab from './components/CrossSellTab';
import IntegrationsTab from './components/IntegrationsTab';
import { getStatus, updateStatus } from './api';
import errorMessage from '@ecom-drama-ui/errorMessage';

const TABS = [
	{ id: 'general', label: __( 'General', 'ecomdrama-side-cart' ), url: 'admin.php?page=side-cart' },
	{ id: 'slots', label: __( 'Slots', 'ecomdrama-side-cart' ), url: 'admin.php?page=side-cart&view=slots' },
	{ id: 'styling', label: __( 'Styling', 'ecomdrama-side-cart' ), url: 'admin.php?page=side-cart&view=styling' },
	{ id: 'cross_sell', label: __( 'Cross-sell', 'ecomdrama-side-cart' ), url: 'admin.php?page=side-cart&view=cross_sell' },
	{ id: 'integrations', label: __( 'Integrations', 'ecomdrama-side-cart' ), url: 'admin.php?page=side-cart&view=integrations' },
	{ id: 'explore', label: __( 'Explore more', 'ecomdrama-side-cart' ), url: 'admin.php?page=side-cart&view=explore' },
];

// Strings for the shared ExplorePlugins view (translated with this plugin's own text domain).
const EXPLORE_LABELS = {
	title: __( 'More from EcomDrama', 'ecomdrama-side-cart' ),
	intro: __( 'Other WooCommerce tools from the same team — built to look, feel and work together.', 'ecomdrama-side-cart' ),
	learnMore: __( 'Learn more', 'ecomdrama-side-cart' ),
	installed: __( 'Installed', 'ecomdrama-side-cart' ),
	open: __( 'Open', 'ecomdrama-side-cart' ),
	allInstalled: __( 'You already have every EcomDrama plugin. Thank you!', 'ecomdrama-side-cart' ),
	loadError: __( 'The plugin list could not be loaded right now.', 'ecomdrama-side-cart' ),
	ctaTitle: __( 'See the whole EcomDrama ecosystem', 'ecomdrama-side-cart' ),
	ctaText: __( 'Pricing, live demos and what is coming next — all on ecomdrama.com.', 'ecomdrama-side-cart' ),
	ctaButton: __( 'Visit ecomdrama.com', 'ecomdrama-side-cart' ),
	newTab: __( '(opens in a new tab)', 'ecomdrama-side-cart' ),
};

export default function App() {
	return (
		<ToastProvider dismissLabel={ __( 'Dismiss', 'ecomdrama-side-cart' ) }>
			<AdminApp />
		</ToastProvider>
	);
}

function AdminApp() {
	const params = new URLSearchParams( window.location.search );
	const requestedView = params.get( 'view' );
	const view = TABS.some( ( tab ) => tab.id === requestedView ) ? requestedView : 'general';

	const [ enabled, setEnabled ] = useState( null );
	const toast = useToast();

	useEffect( () => {
		getStatus().then( ( status ) => setEnabled( status.enabled ) );
	}, [] );

	const handleToggle = ( next ) => {
		// Optimistic: the switch flips at once and rolls back on an error.
		setEnabled( next );
		updateStatus( next ).catch( ( err ) => {
			setEnabled( ! next );
			toast.error( errorMessage( err, __( 'Could not update the status. Please try again.', 'ecomdrama-side-cart' ) ) );
		} );
	};

	return (
		<>
			<AppHeader
				pluginName={ __( 'Side Cart', 'ecomdrama-side-cart' ) }
				logoUrl={ window.sidecartAdminApp?.logoUrl }
				installedPlugins={ window.sidecartAdminApp?.installedPlugins }
				currentPluginSlug={ window.sidecartAdminApp?.currentPluginSlug }
				switchLabel={ __( 'Switch EcomDrama plugin', 'ecomdrama-side-cart' ) }
				docsLabel={ __( 'Docs', 'ecomdrama-side-cart' ) }
			>
				{ null !== enabled && <MasterToggle enabled={ enabled } onChange={ handleToggle } /> }
			</AppHeader>
			<PluginTabs tabs={ TABS } active={ view } ariaLabel={ __( 'Side Cart sections', 'ecomdrama-side-cart' ) } />

			{ 'general' === view && <GeneralTab /> }
			{ 'slots' === view && <SlotsTab /> }
			{ 'styling' === view && <StylingTab /> }
			{ 'cross_sell' === view && <CrossSellTab /> }
			{ 'integrations' === view && <IntegrationsTab /> }
			{ 'explore' === view && <ExplorePlugins currentPluginSlug="side-cart" installedPlugins={ window.sidecartAdminApp?.installedPlugins } labels={ EXPLORE_LABELS } /> }
		</>
	);
}
