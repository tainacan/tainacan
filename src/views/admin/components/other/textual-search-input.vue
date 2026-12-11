<template>
    <b-input
            :model-value="modelValue"
            :placeholder="placeholder"
            type="search"
            :size="size"
            :aria-label="placeholder"
            :disabled="disabled"
            autocomplete="on"
            :loading="showSearchingIndicator"
            :icon="searchAsYouTypeEnabled ? 'magnify' : undefined"
            :icon-right="searchAsYouTypeEnabled ? undefined : 'magnify'"
            :icon-right-clickable="!searchAsYouTypeEnabled"
            @update:model-value="onInput"
            @keyup.enter="commitNow"
            @icon-right-click="commitNow" />
</template>

<script>
import {
    isSearchAsYouTypeEnabled,
    shouldCommitSearchQuery,
    createSearchAsYouTypeDebounce
} from '../../js/search-as-you-type.js';

export default {
    name: 'TextualSearchInput',
    props: {
        modelValue: {
            type: String,
            default: ''
        },
        disabled: {
            type: Boolean,
            default: false
        },
        size: {
            type: String,
            default: 'is-small'
        },
        /**
         * Parent reports an in-flight search request. The right-side spinner
         * only appears when search-as-you-type is on (Enter mode keeps the magnify icon).
         */
        searching: {
            type: Boolean,
            default: false
        }
    },
    emits: [ 'update:modelValue', 'search' ],
    data() {
        return {
            searchAsYouTypeEnabled: isSearchAsYouTypeEnabled(),
            debouncedSearch: null
        }
    },
    computed: {
        placeholder() {
            return this.searchAsYouTypeEnabled
                ? this.$i18n.get( 'instruction_type_to_search' )
                : this.$i18n.get( 'instruction_search_and_press_enter' );
        },
        showSearchingIndicator() {
            const hasQuery = this.modelValue != null && String( this.modelValue ).length > 0;
            return this.searchAsYouTypeEnabled && this.searching && hasQuery;
        }
    },
    created() {
        this.debouncedSearch = createSearchAsYouTypeDebounce( ( query ) => {
            this.emitSearch( query );
        } );
    },
    beforeUnmount() {
        this.cancelDebouncedSearch();
    },
    methods: {
        onInput( value ) {
            const query = value == null ? '' : String( value );
            this.$emit( 'update:modelValue', query );

            if ( ! this.searchAsYouTypeEnabled )
                return;

            if ( query === '' ) {
                this.cancelDebouncedSearch();
                this.emitSearch( '' );
                return;
            }

            if ( ! shouldCommitSearchQuery( query ) ) {
                this.cancelDebouncedSearch();
                return;
            }

            this.debouncedSearch( query );
        },
        commitNow() {
            this.cancelDebouncedSearch();
            this.emitSearch( this.modelValue == null ? '' : String( this.modelValue ) );
        },
        emitSearch( query ) {
            this.$emit( 'search', query );
        },
        cancelDebouncedSearch() {
            if ( this.debouncedSearch && this.debouncedSearch.cancel )
                this.debouncedSearch.cancel();
        }
    }
}
</script>
