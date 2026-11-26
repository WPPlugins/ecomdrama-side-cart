import './PluginTabs.css';

/**
 * Top-level navigation between one plugin's own admin sub-pages. Each tab is
 * a real link (full navigation) since every tab is a separate admin
 * page/app, not a client-side view.
 *
 * Shared across every EcomDrama plugin (wp-content/ecom-drama-shared/ui-src)
 * — each plugin's own webpack config aliases `@ecom-drama-ui` to this
 * folder, so this file is bundled into each plugin's own compiled output,
 * not loaded across plugins at runtime. Unlike the plugin-specific version
 * this replaced, the tab list itself is no longer hardcoded here — every
 * plugin's tabs differ (Progressive Discount: Campaigns/Settings; Smart
 * Cross Sell: Bundles/Global Settings/Styling; Side Cart:
 * General/Slots/Styling/Integrations), so each plugin builds its own `tabs`
 * array (with its own translated labels) and passes it in.
 *
 * @param {Object} props
 * @param {Array<{id:string,label:string,url:string}>} props.tabs
 * @param {string} props.active
 * @param {string} [props.ariaLabel] Accessible label for the <nav> landmark.
 */
export default function PluginTabs( { tabs, active, ariaLabel } ) {
	return (
		<nav className="pd-plugin-tabs" aria-label={ ariaLabel }>
			{ tabs.map( ( tab ) => (
				<a
					key={ tab.id }
					href={ tab.url }
					className={ `pd-plugin-tabs__tab${ active === tab.id ? ' is-active' : '' }` }
					aria-current={ active === tab.id ? 'page' : undefined }
				>
					{ tab.label }
				</a>
			) ) }
		</nav>
	);
}
