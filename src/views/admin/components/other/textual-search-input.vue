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
            if ( this.searchAsYouTypeEnabled )
                return this.getInstruction( 'instruction_type_to_search', 'Type to search...' );

            return this.getInstruction( 'instruction_search_and_press_enter', 'Type and press Enter...' );
        },
        showSearchingIndicator() {
            return this.searchAsYouTypeEnabled && this.searching;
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
        getInstruction( key, fallback ) {
            if ( this.$i18n && typeof this.$i18n.get === 'function' )
                return this.$i18n.get( key );

            if ( typeof this.__ === 'function' )
                return this.__( fallback, 'tainacan' );

            return fallback;
        },
        onInput( value ) {
            const query = value == null ? '' : String( value );
            this.$emit( 'update:modelValue', query );

            if ( query === '' ) {
                this.cancelDebouncedSearch();
                this.emitSearch( '' );
                return;
            }

            if ( ! this.searchAsYouTypeEnabled )
                return;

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
