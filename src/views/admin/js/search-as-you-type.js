import debounce from 'lodash/debounce';

export const SEARCH_AS_YOU_TYPE_DEBOUNCE_MS = 400;
export const SEARCH_AS_YOU_TYPE_MIN_CHARS = 2;

/**
 * Whether the repository option to search while typing is enabled.
 *
 * @return {boolean}
 */
export function isSearchAsYouTypeEnabled() {
	if ( typeof tainacan_plugin === 'undefined' || tainacan_plugin.search_as_you_type_enabled === undefined )
		return false;

	const value = tainacan_plugin.search_as_you_type_enabled;
	return value === true || value === 'true' || value === '1' || value === 1;
}

/**
 * Whether a typed query should be committed under search-as-you-type.
 * Empty queries always commit (clear). Non-empty queries need the minimum length.
 *
 * @param {string} query
 * @return {boolean}
 */
export function shouldCommitSearchQuery( query ) {
	if ( query === undefined || query === null )
		return true;

	const value = String( query );
	if ( value === '' )
		return true;

	return value.length >= SEARCH_AS_YOU_TYPE_MIN_CHARS;
}

/**
 * Debounced function that can be cancelled, using the project debounce timeout.
 *
 * @param {Function} fn
 * @return {Function}
 */
export function createSearchAsYouTypeDebounce( fn ) {
	return debounce( fn, SEARCH_AS_YOU_TYPE_DEBOUNCE_MS );
}
