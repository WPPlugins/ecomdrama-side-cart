import { useEffect, useRef, useState } from '@wordpress/element';
import Button from './Button';
import './AppHeader.css';

// Hardcoded on purpose (SRS "Same shell in all EcomDrama plugins" — one
// fixed Docs link, not a per-plugin setting).
const DOCS_URL = 'https://ecomdrama.com/documentation';

/**
 * Top bar shared by every EcomDrama plugin screen: logo + plugin name (with
 * an optional plugin-switcher dropdown when 2+ EcomDrama plugins are
 * active) on the left, extra controls + a "Docs" link on the right. Sits
 * above PluginTabs.
 *
 * Shared across every EcomDrama plugin (wp-content/ecom-drama-shared/ui-src)
 * — each plugin's own webpack config aliases `@ecom-drama-ui` to this
 * folder, so this file is bundled into each plugin's own compiled output,
 * not loaded across plugins at runtime. This file has no text domain of its
 * own, so its two user-facing strings are passed in as props rather than
 * wrapped in __() here — see switchLabel/docsLabel below.
 *
 * @param {Object} props
 * @param {string} props.pluginName
 * @param {string} props.logoUrl
 * @param {Array<{slug:string,name:string,url:string}>} [props.installedPlugins]
 *        Every active EcomDrama plugin, from the shared 'ecomdrama_installed_plugins'
 *        filter (see e.g. SCS_Ecosystem_Menu::get_plugins_for_header()) — the
 *        current plugin is filtered out of the dropdown automatically.
 * @param {string} [props.currentPluginSlug]
 * @param {string} [props.switchLabel] Accessible label for the "▾" plugin-switcher toggle.
 * @param {string} [props.docsLabel] Label for the "Docs" link.
 * @param {{active:boolean,label:string,url?:string}} [props.licenseBadge]
 *        Optional license status pill for the current plugin.
 * @param {import('@wordpress/element').ReactNode} [props.children]  Optional
 *        extra controls (e.g. a plugin-wide on/off switch) rendered between
 *        the brand and the Docs button — a generic slot so this stays a
 *        shared, plugin-agnostic component rather than hard-coding any one
 *        plugin's own feature here.
 */
export default function AppHeader( {
	pluginName,
	logoUrl,
	installedPlugins = [],
	currentPluginSlug,
	switchLabel = 'Switch EcomDrama plugin',
	docsLabel = 'Docs',
	licenseBadge = null,
	children,
} ) {
	const [ switcherOpen, setSwitcherOpen ] = useState( false );
	const switcherRef = useRef();

	const otherPlugins = installedPlugins.filter( ( plugin ) => plugin.slug !== currentPluginSlug );

	useEffect( () => {
		if ( ! switcherOpen ) {
			return;
		}

		const handleClickOutside = ( event ) => {
			if ( switcherRef.current && ! switcherRef.current.contains( event.target ) ) {
				setSwitcherOpen( false );
			}
		};

		document.addEventListener( 'mousedown', handleClickOutside );
		return () => document.removeEventListener( 'mousedown', handleClickOutside );
	}, [ switcherOpen ] );

	return (
		<div className="pd-app-header">
			<div className="pd-app-header__brand">
				<img className="pd-app-header__logo" src={ logoUrl } alt="" />
				<span className="pd-app-header__name">{ pluginName }</span>
				
				{ otherPlugins.length > 0 && (
					<div className="pd-app-header__switcher" ref={ switcherRef }>
						<button
							type="button"
							className="pd-app-header__switcher-toggle"
							aria-label={ switchLabel }
							aria-expanded={ switcherOpen }
							onClick={ () => setSwitcherOpen( ! switcherOpen ) }
						>
							<span>▾</span>
						</button>
						{ switcherOpen && (
							<div className="pd-app-header__switcher-menu">
								{ otherPlugins.map( ( plugin ) => (
									<a key={ plugin.slug } href={ plugin.url } className="pd-app-header__switcher-item">
										{ plugin.name }
									</a>
								) ) }
							</div>
						) }
					</div>
				) }
				{ licenseBadge?.label && (
					licenseBadge.url ? (
						<a
							href={ licenseBadge.url }
							className={ `pd-app-header__license ${ licenseBadge.active ? 'is-active' : 'is-inactive' }` }
							title={ licenseBadge.label }
						>
							<span className="pd-app-header__license-dot" aria-hidden="true" />
							{ licenseBadge.label }
						</a>
					) : (
						<span
							className={ `pd-app-header__license ${ licenseBadge.active ? 'is-active' : 'is-inactive' }` }
							title={ licenseBadge.label }
						>
							<span className="pd-app-header__license-dot" aria-hidden="true" />
							{ licenseBadge.label }
						</span>
					)
				) }
			</div>
			<div className="pd-app-header__actions">
				{ children }
				<Button variant="secondary" size="sm" href={ DOCS_URL } target="_blank" rel="noopener noreferrer">
					{ docsLabel }
				</Button>
			</div>
		</div>
	);
}
