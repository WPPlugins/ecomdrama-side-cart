/**
 * The text to show for a failed admin request: the server's own message
 * when it sent one — above all the licensing client's "A valid EcomDrama
 * license is required to save changes…" (code `edl_license_required`),
 * which is the real reason a save fails without a license — otherwise the
 * caller's generic fallback.
 *
 * Shared across every EcomDrama plugin (wp-content/ecom-drama-shared/ui-src)
 * — each plugin's own webpack config aliases `@ecom-drama-ui` to this
 * folder, so this file is bundled into each plugin's own compiled output.
 *
 * @param {*}      error    What apiFetch rejected with ({ code, message } for a REST error).
 * @param {string} fallback Translated generic message, e.g. "Could not save settings."
 * @return {string}
 */
export default function errorMessage( error, fallback ) {
	if ( error && 'string' === typeof error.message && '' !== error.message ) {
		return error.message;
	}

	return fallback;
}
