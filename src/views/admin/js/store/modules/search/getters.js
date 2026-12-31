/**
 * Reads derived state from `search/getPostQuery`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getPostQuery = state => {
    return state.postquery;
};

/**
 * Reads derived state from `search/getAdvancedSearchQuery`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getAdvancedSearchQuery = state => {
    return state.advancedSearchQuery;
};

/**
 * Reads derived state from `search/getMetaQuery`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getMetaQuery = state => {
    return state.metaquery;
};

/**
 * Reads derived state from `search/getTaxQuery`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getTaxQuery = state => {
    return state.taxquery;
};

/**
 * Reads derived state from `search/getSearchTerms`.
 * @param {Object} state - Module state.
 * @returns {Object|null} Words of the last search (`terms`, `excluded`, `ignored`), or null when unknown.
 */
export const getSearchTerms = state => {
    return state.searchTerms;
};

/**
 * Reads derived state from `search/getTotalItems`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getTotalItems = state => {
    return state.totalItems;
};

/**
 * Reads derived state from `search/getTotalPages`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getTotalPages = state => {
    return state.totalPages;
};

/**
 * Reads derived state from `search/getPage`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getPage = state => {
    if (state.postquery.paged == undefined)
        return 1;
    else
        return Number(state.postquery.paged);
};

/**
 * Reads derived state from `search/getItemsPerPage`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getItemsPerPage = state => {
    if (state.itemsPerPage == undefined)
        return 12;
    else {
        return Number(state.itemsPerPage);
    }
};

/**
 * Reads derived state from `search/getOrder`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getOrder = state => {
    return state.postquery.order;
};

/**
 * Reads derived state from `search/getOrderBy`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getOrderBy = state => {
    return state.postquery.orderby;
};

/**
 * Reads derived state from `search/getSearchQuery`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getSearchQuery = state => {
    return state.postquery.search || state.postquery.s;
};

const SEARCH_MATCH_MODES = [ 'phrase', 'all', 'any' ];

/**
 * Reads the configured default matching mode.
 * @returns {string} Getter result.
 */
export const getDefaultSearchMode = () => {
    if ( typeof tainacan_plugin !== 'undefined' && SEARCH_MATCH_MODES.indexOf( tainacan_plugin.default_search_mode ) !== -1 )
        return tainacan_plugin.default_search_mode;

    if ( typeof tainacan_plugin !== 'undefined' && tainacan_plugin.default_search_sentence !== undefined ) {
        const sentence = tainacan_plugin.default_search_sentence === true || tainacan_plugin.default_search_sentence === 'true' || tainacan_plugin.default_search_sentence === '1' || tainacan_plugin.default_search_sentence === 1;
        return sentence ? 'phrase' : 'any';
    }

    return 'all';
};

/**
 * Reads derived state from `search/getEffectiveSearchMode`.
 * @param {Object} state - Module state.
 * @returns {string} Getter result.
 */
export const getEffectiveSearchMode = state => {
    if ( SEARCH_MATCH_MODES.indexOf( state.postquery.search_mode ) !== -1 )
        return state.postquery.search_mode;

    if ( state.postquery.sentence !== undefined && state.postquery.sentence !== null && state.postquery.sentence !== '' )
        return ( state.postquery.sentence === true || state.postquery.sentence === 'true' ) ? 'phrase' : 'any';

    return getDefaultSearchMode();
};

/**
 * Matching mode used by the current result set and by facets.
 * The visitor's requested mode stays in getEffectiveSearchMode.
 * The fallback flag comes from the last items response, so it only applies
 * while the visitor still asks for all words and has not opted out.
 * @param {Object} state - Module state.
 * @returns {string} Getter result.
 */
export const getFacetSearchMode = state => {
    const searchMode = getEffectiveSearchMode(state);

    if ( state.searchFallback === 'any' && searchMode === 'all' && !getIsSearchFallbackDisabled(state) )
        return 'any';

    return searchMode;
};

/**
 * Whether the last items response fell back from all-words to any-word.
 * @param {Object} state - Module state.
 * @returns {boolean} Getter result.
 */
export const getSearchFallback = state => {
    return state.searchFallback === 'any';
};

/**
 * Whether this search asked to keep empty all-words results empty.
 * @param {Object} state - Module state.
 * @returns {boolean} Getter result.
 */
export const getIsSearchFallbackDisabled = state => {
    const value = state.postquery.search_fallback;
    return value === 0 || value === '0' || value === false || value === 'false';
};

/**
 * Reads derived state from `search/getEffectiveSentence`.
 * @param {Object} state - Module state.
 * @returns {boolean} Getter result.
 */
export const getEffectiveSentence = state => {
    return getEffectiveSearchMode(state) === 'phrase';
};

/**
 * Reads derived state from `search/getIsPerWordSearchMode`.
 * @param {Object} state - Module state.
 * @returns {boolean} Getter result.
 */
export const getIsPerWordSearchMode = state => {
    return getEffectiveSearchMode(state) !== 'phrase';
};

/**
 * Reads whether per-word search is the site default.
 * @returns {boolean} Getter result.
 */
export const getIsPerWordSearchByDefault = () => {
    return getDefaultSearchMode() !== 'phrase';
};

/**
 * Reads derived state from `search/getStatus`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getStatus = state => {
    return state.postquery.status;
};

/**
 * Reads derived state from `search/getViewMode`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getViewMode = state => {
    return state.postquery.view_mode;
};

/**
 * Reads derived state from `search/getAdminViewMode`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getAdminViewMode = state => {
    return state.postquery.admin_view_mode;
};
/**
 * Reads derived state from `search/getFetchOnly`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getFetchOnly = state => {
    return state.postquery.fetch_only;
};

/**
 * Reads derived state from `search/getMetaKey`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getMetaKey = state => {
    return state.postquery.metakey;
};

/**
 * Reads derived state from `search/getFetchOnlyMeta`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getFetchOnlyMeta = state => {
    return ( ! state.postquery.fetch_only_meta ) ? '' : state.postquery.fetch_only_meta;
};

/**
 * Reads derived state from `search/getFilterTags`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getFilterTags = state => {
    return state.filter_tags;
};

/**
 * Reads derived state from `search/getFacets`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getFacets = state => {
    return state.facets;
};

/**
 * Reads derived state from `search/getSelectedItems`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getSelectedItems = state => {
    return state.selecteditems;
};

/**
 * Reads derived state from `search/getHighlightedItem`.
 * @param {Object} state - Module state.
 * @returns {*} Getter result.
 */
export const getHighlightedItem = state => {
    return state.highlightedItem;
};
