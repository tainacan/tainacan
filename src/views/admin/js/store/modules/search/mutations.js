

/**
 * Commits `search/setPostQueryAttribute` state changes.
 * @param {Object} state - Module state.
 * @returns {void} No return value.
 */
export const setPostQueryAttribute = ( state, { attr, value }) => {
    Object.assign(state.postquery, { [attr]: value });
};

/**
 * Commits `search/removePostQueryAttribute` state changes.
 * @param {Object} state - Module state.
 * @param {*} attr - Mutation payload.
 * @returns {void} No return value.
 */
export const removePostQueryAttribute = ( state, attr) => {
    delete state.postquery[`${attr}`];
};

/**
 * Commits `search/setPostQuery` state changes.
 * @param {Object} state - Module state.
 * @param {*} postquery - Mutation payload.
 * @returns {void} No return value.
 */
export const setPostQuery = ( state, postquery ) => {
    state.postquery = postquery;
};

/**
 * Commits `search/setAdvancedSearchQuery` state changes.
 * @param {Object} state - Module state.
 * @param {*} advancedSearchQuery - Mutation payload.
 * @returns {void} No return value.
 */
export const setAdvancedSearchQuery = (state, advancedSearchQuery) => {
    state.postquery.advancedSearch = advancedSearchQuery.advancedSearch;
    state.postquery.metaquery = Object.assign({}, advancedSearchQuery.metaquery);
    state.postquery.taxquery = Object.assign({}, advancedSearchQuery.taxquery);
};

/**
 * Returns a meta/tax query group as an array of clauses.
 * qs parses `metaquery[0][key]=...&metaquery[relation]=OR` as a plain object keyed by index,
 * so a group may arrive either as an array or as such an object. The group `relation`, when
 * present, is kept as a non-index property of the returned array.
 * @param {Array|Object} group - Query group as stored in postquery.
 * @returns {Array} Array of clauses.
 */
const normalizeQueryGroup = ( group ) => {
    if ( Array.isArray( group ) )
        return group;

    if ( ! group || typeof group !== 'object' )
        return [];

    const normalized = Object.keys( group )
        .filter( ( key ) => key !== 'relation' && group[ key ] && typeof group[ key ] === 'object' )
        .map( ( key ) => group[ key ] );

    if ( typeof group.relation === 'string' )
        normalized.relation = group.relation;

    return normalized;
};

/**
 * Converts a group back to a shape that survives JSON serialization: an array loses extra
 * properties on JSON.stringify, so a group with a `relation` is stored as an object keyed by index.
 * @param {Array} group - Normalized query group.
 * @returns {Array|Object} Group ready to be stored in postquery.
 */
const denormalizeQueryGroup = ( group ) => {
    return ( typeof group.relation === 'string' ) ? Object.assign( {}, group ) : group;
};

/**
 * Facet filters narrow the results. When the current clauses are joined by OR (an OR advanced
 * search), they are wrapped into a nested OR group so the new clause is ANDed to the whole group.
 * AND is WP_Query's default relation, so no outer `relation` is written and the outer group
 * stays a plain array, which is the shape the filter components read.
 * @param {Array} group - Normalized query group.
 * @returns {Array} Group whose top level is joined by AND.
 */
const nestOrGroup = ( group ) => {
    if ( typeof group.relation !== 'string' || group.relation.toUpperCase() !== 'OR' )
        return group;

    // Already nested once: never wrap a group inside another group
    if ( group.some( ( clause ) => isQueryGroup( clause ) ) )
        return group;

    return [ Object.assign( {}, group, { relation: 'OR' } ) ];
};

/**
 * A nested group is an entry without its own key/taxonomy whose entries are clauses,
 * e.g. { relation: 'OR', 0: { key, compare, value }, 1: { ... } }.
 * @param {*} clause - Query group entry.
 * @returns {boolean} Whether the entry is a nested group.
 */
const isQueryGroup = ( clause ) => {
    return !!(
        clause &&
        typeof clause === 'object' &&
        clause.key === undefined &&
        clause.taxonomy === undefined &&
        Object.keys( clause ).some( ( key ) => key !== 'relation' && clause[ key ] && typeof clause[ key ] === 'object' )
    );
};

/**
 * Finds the first clause that matches `predicate` and lets `change` edit the group that holds it.
 * The top level is searched first, then the nested groups (an OR advanced search under a facet),
 * whose clauses the items API also lists as filter tags. A nested group left without clauses is
 * removed from its parent.
 * @param {Array} group - Normalized query group, changed in place.
 * @param {Function} predicate - Receives a clause and tells whether it is the one to change.
 * @param {Function} change - Receives the group (an array) and the index of the clause.
 * @returns {boolean} Whether a clause was found.
 */
const changeQueryClause = ( group, predicate, change ) => {
    const index = group.findIndex( ( clause ) => clause && typeof clause === 'object' && ! isQueryGroup( clause ) && predicate( clause ) );

    if ( index >= 0 ) {
        change( group, index );
        return true;
    }

    for ( let groupIndex = 0; groupIndex < group.length; groupIndex++ ) {
        if ( ! isQueryGroup( group[ groupIndex ] ) )
            continue;

        const nestedGroup = normalizeQueryGroup( group[ groupIndex ] );

        if ( changeQueryClause( nestedGroup, predicate, change ) ) {
            if ( nestedGroup.length )
                group[ groupIndex ] = denormalizeQueryGroup( nestedGroup );
            else
                group.splice( groupIndex, 1 );

            return true;
        }
    }

    return false;
};

/**
 * Commits `search/addMetaQuery` state changes.
 * @param {Object} state - Module state.
 * @param {*} filter - Mutation payload.
 * @returns {void} No return value.
 */
export const addMetaQuery = ( state, filter ) => {
    state.postquery.metaquery = nestOrGroup( normalizeQueryGroup( state.postquery.metaquery ) );

    let metaquery = {
        key: filter.metadatum_id,
        value: filter.value
    }
    if ( filter.compare )
        metaquery.compare = filter.compare;
    if ( filter.type )
        metaquery.type = filter.type;
    if ( filter.secondary )
        metaquery.secondary = filter.secondary;

    let index = state.postquery.metaquery.findIndex( item => item.key === filter.metadatum_id);
    if ( index >= 0 )
        Object.assign( state.postquery.metaquery, { [index]: metaquery } );
    else
        state.postquery.metaquery.push(metaquery);

    state.postquery.metaquery = denormalizeQueryGroup( state.postquery.metaquery );
};

/**
 * Commits `search/addTaxQuery` state changes.
 * @param {Object} state - Module state.
 * @param {*} filter - Mutation payload.
 * @returns {void} No return value.
 */
export const addTaxQuery = ( state, filter ) => {
    state.postquery.taxquery = nestOrGroup( normalizeQueryGroup( state.postquery.taxquery ) );

    let taxquery = {
        taxonomy: filter.taxonomy,
        terms: filter.terms
    }
    if ( filter.compare )
        taxquery.compare = filter.compare;

    let index = state.postquery.taxquery.findIndex( item => item.taxonomy === filter.taxonomy);
    if ( index >= 0 )
        Object.assign( state.postquery.taxquery, { [index]: taxquery } );
    else
        state.postquery.taxquery.push(taxquery);

    state.postquery.taxquery = denormalizeQueryGroup( state.postquery.taxquery );
};

/**
 * Commits `search/addFetchOnly` state changes.
 * @param {Object} state - Module state.
 * @param {*} metadatum - Mutation payload.
 * @returns {void} No return value.
 */
export const addFetchOnly = ( state, metadatum ) => {
    state.postquery.fetch_only = metadatum
};
/**
 * Commits `search/addFetchOnlyMeta` state changes.
 * @param {Object} state - Module state.
 * @param {*} metadatum - Mutation payload.
 * @returns {void} No return value.
 */
export const addFetchOnlyMeta = ( state, metadatum ) => {
    state.postquery.fetch_only_meta = metadatum;
};

/**
 * Commits `search/removeFetchOnly` state changes.
 * @param {Object} state - Module state.
 * @param {*} metadatum - Mutation payload.
 * @returns {void} No return value.
 */
export const removeFetchOnly = ( state, metadatum ) => {

    let fetch = state.postquery.fetch_only.split(',');

    for (let key in metadatum) {
        fetch.splice(key, 1);
    }

    state.postquery.fetch_only = fetch.toString();
};

/**
 * Commits `search/removeFetchOnlyMeta` state changes.
 * @param {Object} state - Module state.
 * @param {*} metadatum - Mutation payload.
 * @returns {void} No return value.
 */
export const removeFetchOnlyMeta = ( state, metadatum ) => {
    if(state.postquery.fetch_only_meta != undefined) {
        let fetch_meta = state.postquery.fetch_only_meta.split(',');

        let index = fetch_meta.findIndex((item) => item == metadatum);

        fetch_meta.splice(index, 1);

        state.postquery.fetch_only_meta = fetch_meta.toString();
    }
};

/**
 * Commits `search/removeMetaQuery` state changes.
 * @param {Object} state - Module state.
 * @param {*} filter - Mutation payload.
 * @returns {void} No return value.
 */
export const removeMetaQuery = ( state, filter ) => {
    // The clause may sit inside a nested group (an OR advanced search under a facet)
    state.postquery.metaquery = normalizeQueryGroup( state.postquery.metaquery );

    // Removes the tag value from a multi-value clause, or else the whole clause
    const removeValueOrClause = ( group, index ) => {
        if (!filter.isMultiValue && Array.isArray(group[index].value) && group[index].value.length > 1) {
            let otherIndex = group[index].value.findIndex(item => item == filter.value);
            if ( otherIndex >= 0 )
                group[index].value.splice(otherIndex, 1)
        } else
            group.splice(index, 1);
    };

    const removed = changeQueryClause( state.postquery.metaquery, item => item.key == filter.metadatum_id, removeValueOrClause );

    // Handles removing metaqueries from secondary filter metadata
    if ( removed && filter.secondaryMetadatumId )
        changeQueryClause( state.postquery.metaquery, item => item.key == filter.secondaryMetadatumId, removeValueOrClause );

    state.postquery.metaquery = denormalizeQueryGroup( state.postquery.metaquery );
};

/**
 * Commits `search/removeTaxQuery` state changes.
 * @param {Object} state - Module state.
 * @param {*} filter - Mutation payload.
 * @returns {void} No return value.
 */
export const removeTaxQuery = ( state, filter ) => {
    // The clause may sit inside a nested group (an OR advanced search under a facet)
    state.postquery.taxquery = normalizeQueryGroup( state.postquery.taxquery );

    changeQueryClause( state.postquery.taxquery, item => item.taxonomy == filter.taxonomy, ( group, index ) => {
        if (Array.isArray(group[index].terms) && group[index].terms.length > 1) {
            let otherIndex = group[index].terms.findIndex(item => item == filter.value);

            if (otherIndex >= 0)
                group[index].terms.splice(otherIndex, 1)
        } else
            group.splice(index, 1);
    });

    state.postquery.taxquery = denormalizeQueryGroup( state.postquery.taxquery );
};

/**
 * Commits `search/removePostIn` state changes.
 * @param {Object} state - Module state.
 * @returns {void} No return value.
 */
export const removePostIn = ( state ) => {
    delete state.postquery.postin;
};

/**
 * Commits `search/setTotalItems` state changes.
 * @param {Object} state - Module state.
 * @param {*} total - Mutation payload.
 * @returns {void} No return value.
 */
export const setTotalItems = ( state, total ) => {
    state.totalItems = total;
};

/**
 * Commits `search/setTotalPages` state changes.
 * @param {Object} state - Module state.
 * @param {*} totalPages - Mutation payload.
 * @returns {void} No return value.
 */
export const setTotalPages = ( state, totalPages ) => {
    state.totalPages = totalPages;
};

/**
 * Commits `search/setItemsPerPage` state changes.
 * @param {Object} state - Module state.
 * @param {*} itemsPerPage - Mutation payload.
 * @returns {void} No return value.
 */
export const setItemsPerPage = ( state, itemsPerPage ) => {
    state.itemsPerPage = itemsPerPage;
};

/**
 * Commits `search/setSearchQuery` state changes.
 * @param {Object} state - Module state.
 * @param {*} searchQuery - Mutation payload.
 * @returns {void} No return value.
 */
export const setSearchQuery = ( state, searchQuery ) => {
    
    if (searchQuery != '')
        state.postquery.search = searchQuery;
    else
        delete state.postquery.search;

    // In case a s parameter was passed
    delete state.postquery.s;
};

/**
 * Commits `search/setPerWordSearchMode` state changes.
 * @param {Object} state - Module state.
 * @param {boolean} perWordSearchMode - Whether to search each word separately.
 * @returns {void} No return value.
 */
export const setPerWordSearchMode = ( state, perWordSearchMode ) => {
    Object.assign(state.postquery, { 'sentence': !perWordSearchMode });
};

/**
 * Commits `search/setStatus` state changes.
 * @param {Object} state - Module state.
 * @param {*} status - Mutation payload.
 * @returns {void} No return value.
 */
export const setStatus = ( state, status ) => {
    state.postquery.status = status;
};

/**
 * Commits `search/setViewMode` state changes.
 * @param {Object} state - Module state.
 * @param {*} viewMode - Mutation payload.
 * @returns {void} No return value.
 */
export const setViewMode = ( state, viewMode ) => {
    state.postquery.view_mode = viewMode;
};

/**
 * Commits `search/setAdminViewMode` state changes.
 * @param {Object} state - Module state.
 * @param {*} adminViewMode - Mutation payload.
 * @returns {void} No return value.
 */
export const setAdminViewMode = ( state, adminViewMode ) => {
    state.postquery.admin_view_mode = adminViewMode;
};

/**
 * Commits `search/addFilterTag` state changes.
 * @param {Object} state - Module state.
 * @param {*} filterTag - Mutation payload.
 * @returns {void} No return value.
 */
export const addFilterTag = ( state, filterTag ) => {
    state.filter_tags = ( ! state.filter_tags) ? [] : state.filter_tags;
    let index = state.filter_tags.findIndex( tag => tag.filterId == filterTag.filterId);

    if (index >= 0)
        Object.assign(state.filter_tags, { [index]: filterTag });
    else
        state.filter_tags.push(filterTag);
};

/**
 * Commits `search/setFilterTags` state changes.
 * @param {Object} state - Module state.
 * @param {*} filterArguments - Mutation payload.
 * @returns {void} No return value.
 */
export const setFilterTags = ( state, filterArguments ) => {
    let filterTags = filterArguments.map((aFilterArgument) => {
        return {
            filterId: aFilterArgument.filter ? aFilterArgument.filter.id : null,
            label: aFilterArgument.label,
            value:  aFilterArgument.value,
            taxonomy: (aFilterArgument.metadatum &&
                        aFilterArgument.metadatum.metadata_type_object &&
                        aFilterArgument.metadatum.metadata_type_object.options &&
                        aFilterArgument.metadatum.metadata_type_object.options.taxonomy
                    ) ? aFilterArgument.metadatum.metadata_type_object.options.taxonomy : '',
            argType: aFilterArgument.arg_type ? aFilterArgument.arg_type : '',
            metadatumId: (aFilterArgument.filter && aFilterArgument.metadatum.metadatum_id) ? aFilterArgument.metadatum.metadatum_id : (aFilterArgument.metadatum.id || ''),
            metadatumName: (aFilterArgument.filter && aFilterArgument.filter.name) ? aFilterArgument.filter.name : (aFilterArgument.metadatum.name || ''),
            secondaryMetadatumId: (aFilterArgument.filter && aFilterArgument.filter.filter_type_options && aFilterArgument.filter.filter_type_options.secondary_filter_metadatum_id) ? aFilterArgument.filter.filter_type_options.secondary_filter_metadatum_id : '',
        }
    });
    state.filter_tags = filterTags;
};

/**
 * Commits `search/removeFilterTag` state changes.
 * @param {Object} state - Module state.
 * @param {*} filterTag - Mutation payload.
 * @returns {void} No return value.
 */
export const removeFilterTag = ( state, filterTag ) => {
    state.filter_tags = ( ! state.filter_tags ) ? [] : state.filter_tags;
    let index = state.filter_tags.findIndex( tag => tag.filterId == filterTag.filterId);

    if (index >= 0)
        state.filter_tags.splice(index, 1);
};

/**
 * Commits `search/cleanFilterTags` state changes.
 * @param {Object} state - Module state.
 * @returns {void} No return value.
 */
export const cleanFilterTags = ( state ) => {
    state.filter_tags = [];
};

/**
 * Commits `search/cleanMetaQueries` state changes.
 * @param {Object} state - Module state.
 * @returns {void} No return value.
 */
export const cleanMetaQueries = (state, { keepCollections }) => {
    if (keepCollections === true && Array.isArray(state.postquery.metaquery) )
        state.postquery.metaquery = state.postquery.metaquery.filter(aMetaQuery => aMetaQuery.key === 'collection_id');
    else
        state.postquery.metaquery = [];
};

/**
 * Commits `search/cleanTaxQueries` state changes.
 * @param {Object} state - Module state.
 * @returns {void} No return value.
 */
export const cleanTaxQueries = (state) => {
    state.postquery.taxquery = [];
};

/**
 * Commits `search/cleanFetchOnly` state changes.
 * @param {Object} state - Module state.
 * @returns {void} No return value.
 */
export const cleanFetchOnly = (state) => {
    delete state.postquery.fetch_only;
};

/**
 * Commits `search/setFacets` state changes.
 * @param {Object} state - Module state.
 * @param {*} facets - Mutation payload.
 * @returns {void} No return value.
 */
export const setFacets = (state, facets) => {
    state.facets = facets;
}

/**
 * Commits `search/setSelectedItems` state changes.
 * @param {Object} state - Module state.
 * @param {*} selectedItems - Mutation payload.
 * @returns {void} No return value.
 */
export const setSelectedItems = (state, selectedItems) => {
    for (let selecteditem of selectedItems) {
        let index = state.selecteditems.findIndex( item => item == selecteditem);
        if ( index < 0 )
            state.selecteditems.push(selecteditem);
    }
}

/**
 * Commits `search/cleanSelectedItems` state changes.
 * @param {Object} state - Module state.
 * @returns {void} No return value.
 */
export const cleanSelectedItems = (state) => {
    state.selecteditems = [];
}

/**
 * Commits `search/addSelectedItem` state changes.
 * @param {Object} state - Module state.
 * @param {*} selectedItem - Mutation payload.
 * @returns {void} No return value.
 */
export const addSelectedItem = (state, selectedItem) => {
    let index = state.selecteditems.findIndex( item => item == selectedItem);
    if ( index < 0 )
        state.selecteditems.push(selectedItem);
}

/**
 * Commits `search/removeSelectedItem` state changes.
 * @param {Object} state - Module state.
 * @param {*} selectedItem - Mutation payload.
 * @returns {void} No return value.
 */
export const removeSelectedItem = (state, selectedItem) => {
    let index = state.selecteditems.findIndex( item => item == selectedItem);
    if ( index >= 0 )
        state.selecteditems.splice(index, 1);
}

/**
 * Commits `search/setHighlightedItem` state changes.
 * @param {Object} state - Module state.
 * @param {*} itemId - Mutation payload.
 * @returns {void} No return value.
 */
export const setHighlightedItem = (state, itemId) => {
    state.highlightedItem = itemId;
}
