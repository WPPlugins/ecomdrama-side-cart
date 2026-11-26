import apiFetch from '@wordpress/api-fetch';

const NAMESPACE = window.sidecartAdminApp?.restNamespace || 'side-cart/v1';
const SETTINGS_PATH = `/${ NAMESPACE }/settings`;
const STATUS_PATH = `/${ NAMESPACE }/status`;

export function getSettings() {
	return apiFetch( { path: SETTINGS_PATH } );
}

export function updateSettings( data ) {
	return apiFetch( { path: SETTINGS_PATH, method: 'PUT', data } );
}

export function getStatus() {
	return apiFetch( { path: STATUS_PATH } );
}

export function updateStatus( enabled ) {
	return apiFetch( { path: STATUS_PATH, method: 'PUT', data: { enabled } } );
}

/**
 * WooCommerce's own admin-ajax product search (the same endpoint the
 * classic select2 product picker uses) rather than a new REST route for
 * something WooCommerce already provides.
 *
 * @param {string} term
 * @return {Promise<Array<{id: number, text: string}>>}
 */
export function searchProducts( term ) {
	const { ajaxUrl, productSearchNonce } = window.sidecartAdminApp || {};

	if ( ! ajaxUrl ) {
		return Promise.resolve( [] );
	}

	const url = new URL( ajaxUrl );
	url.searchParams.set( 'action', 'woocommerce_json_search_products_and_variations' );
	url.searchParams.set( 'term', term );
	url.searchParams.set( 'security', productSearchNonce );

	return fetch( url.toString(), { credentials: 'same-origin' } )
		.then( ( res ) => res.json() )
		.then( ( results ) => Object.entries( results || {} ).map( ( [ id, text ] ) => ( { id: Number( id ), text } ) ) );
}

/**
 * WordPress core's own taxonomy REST search (product_cat/product_tag are
 * both publicly REST-exposed by default) — no custom endpoint needed.
 *
 * @param {'product_cat'|'product_tag'} taxonomy
 * @param {string}                      term
 * @return {Promise<Array<{id: number, text: string}>>}
 */
export function searchTerms( taxonomy, term ) {
	return apiFetch( { path: `/wp/v2/${ taxonomy }?search=${ encodeURIComponent( term ) }&per_page=20` } )
		.then( ( results ) => ( results || [] ).map( ( term ) => ( { id: term.id, text: term.name } ) ) )
		.catch( () => [] );
}
