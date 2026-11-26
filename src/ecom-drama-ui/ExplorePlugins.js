import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import Button from './Button';
import './ExplorePlugins.css';

const FALLBACK_CTA_URL = 'https://ecomdrama.com/#ecosystem';

/**
 * "Explore more" view — the other EcomDrama plugins as cards, plus a call
 * to action to the full ecosystem on ecomdrama.com. Shared by every
 * EcomDrama plugin; each one renders it as its own "explore" tab view.
 *
 * Data comes from the shared licensing SDK's admin-only route
 * (`ecomdrama/v1/explore`, see EDL_Catalog), which already drops the
 * requesting plugin and adds UTM params. Installed plugins are marked here,
 * from the same `installedPlugins` list AppHeader gets — the REST route
 * can't see it. If the route is missing (an older SDK copy won
 * the load race) or fails, the CTA still renders, so the page is never a
 * dead end.
 *
 * Every visible string comes in through `labels` — same convention as
 * AppHeader/Toast, so each plugin translates with its own text domain.
 *
 * @param {Object} props
 * @param {string} props.currentPluginSlug
 * @param {Array}  props.installedPlugins {slug, url} entries, as passed to AppHeader.
 * @param {Object} props.labels
 * @param {string} props.labels.title
 * @param {string} props.labels.intro
 * @param {string} props.labels.learnMore
 * @param {string} props.labels.installed
 * @param {string} props.labels.open
 * @param {string} props.labels.allInstalled
 * @param {string} props.labels.loadError
 * @param {string} props.labels.ctaTitle
 * @param {string} props.labels.ctaText
 * @param {string} props.labels.ctaButton
 * @param {string} props.labels.newTab Screen-reader suffix for links opening a new tab.
 */
export default function ExplorePlugins( { currentPluginSlug, installedPlugins = [], labels } ) {
	const [ data, setData ] = useState( null );
	const [ failed, setFailed ] = useState( false );

	useEffect( () => {
		apiFetch( { path: `/ecomdrama/v1/explore?from=${ encodeURIComponent( currentPluginSlug ) }` } )
			.then( setData )
			.catch( () => setFailed( true ) );
	}, [ currentPluginSlug ] );

	const loading = ! data && ! failed;
	const adminUrls = {};
	installedPlugins.forEach( ( plugin ) => {
		adminUrls[ plugin.slug ] = plugin.url;
	} );

	// Keep the server's order as-is — it's curated by drag & drop in
	// EcomDrama Admin → Catalog.
	const items = ( data?.items || [] ).map( ( item ) => ( {
		...item,
		installed: item.slug in adminUrls,
		admin_url: adminUrls[ item.slug ],
	} ) );
	const ctaUrl = data?.cta_url || FALLBACK_CTA_URL;

	return (
		<div className="ed-explore">
			<div className="ed-explore__intro">
				<h2 className="ed-explore__title">{ labels.title }</h2>
				<p className="ed-explore__text">{ labels.intro }</p>
			</div>

			{ loading && (
				<div className="ed-explore__grid" aria-busy="true">
					<div className="ed-explore__card is-skeleton" />
					<div className="ed-explore__card is-skeleton" />
				</div>
			) }

			{ failed && <p className="ed-explore__notice">{ labels.loadError }</p> }

			{ data && ! items.length && <p className="ed-explore__notice">{ labels.allInstalled }</p> }

			{ items.length > 0 && (
				<div className="ed-explore__grid">
					{ items.map( ( item ) => (
						<div key={ item.slug } className={ `ed-explore__card${ item.installed ? ' is-installed' : '' }` }>
							<div className="ed-explore__card-head">
								{ item.icon ? (
									<img className="ed-explore__icon" src={ item.icon } alt="" width="48" height="48" />
								) : (
									<span className="ed-explore__icon is-empty" aria-hidden="true" />
								) }
								<div className="ed-explore__card-title">
									<span className="ed-explore__name">{ item.name }</span>
									{ item.badge && <span className="ed-explore__badge">{ item.badge }</span> }
									{ item.installed && <span className="ed-explore__badge is-installed">{ labels.installed }</span> }
								</div>
							</div>
							{ item.tagline && <p className="ed-explore__tagline">{ item.tagline }</p> }
							<div className="ed-explore__card-actions">
								{ item.installed ? (
									<Button variant="secondary" href={ item.admin_url }>
										{ labels.open }
									</Button>
								) : (
									<Button variant="secondary" href={ item.url } target="_blank" rel="noopener noreferrer">
										{ labels.learnMore }
										<span className="screen-reader-text"> { labels.newTab }</span>
									</Button>
								) }
							</div>
						</div>
					) ) }
				</div>
			) }

			<div className="ed-explore__cta">
				<div>
					<div className="ed-explore__cta-title">{ labels.ctaTitle }</div>
					<p className="ed-explore__cta-text">{ labels.ctaText }</p>
				</div>
				<Button variant="primary" size="lg" href={ ctaUrl } target="_blank" rel="noopener noreferrer">
					{ labels.ctaButton } <span aria-hidden="true">&#8599;</span>
					<span className="screen-reader-text"> { labels.newTab }</span>
				</Button>
			</div>
		</div>
	);
}
