<template>
    <div 
            ref="CheckboxRadioFilterInput"
            :role="isModal ? 'dialog' : ''"
            :class="{ 'tainacan-modal-content': isModal }"
            :tabindex="isModal ? -1 : 0"
            :aria-modal="isModal"
            :aria-labelledby="'checkbox-radio-filter--title-' + filter.id">
        <header 
                v-if="isModal"
                class="tainacan-modal-title">
            <h2 :id="'checkbox-radio-filter--title-' + filter.id">
                {{ $i18n.get('filter') }} <em>{{ filter.name }}</em>
            </h2>
        </header>

        <div 
                :style="isModal ? '' : 'margin-top: 12px'"
                class="tainacan-form">
            <div 
                    :class="{ 'hidden-tabs-section': !shouldShowTabs }"
                    class="b-tabs is-small">
                <nav
                        v-if="shouldShowTabs"
                        class="tabs is-small">
                    <ul
                            v-a11y-tabs
                            aria-orientation="horizontal"
                            role="tablist">
                        <li
                                v-for="(tab, tabIndex) in tabs"
                                :key="tabIndex"
                                tabindex="-1"
                                :class="{ 'is-active': activeTab === tabIndex }">
                            <a
                                    :id="`${tab.id}-label`"
                                    role="tab"
                                    :aria-controls="`${tab.id}-content`"
                                    :aria-selected="activeTab === tabIndex"
                                    :tabindex="activeTab === tabIndex ? 0 : -1"
                                    @click="setActiveTab(tabIndex)"
                                    @keydown.enter.prevent="setActiveTab(tabIndex)"
                                    @keydown.space.prevent="setActiveTab(tabIndex)">
                                <span>{{ tab.label }}</span>
                            </a>
                        </li>
                    </ul>
                </nav>
                <section class="tab-content">
                    <div
                            v-if="activeTab === 0"
                            id="all-items-content"
                            class="tab-item"
                            :role="shouldShowTabs ? 'tabpanel' : undefined"
                            :aria-labelledby="shouldShowTabs ? 'all-items-label' : undefined"
                            :style="{ margin: isModal ? '0' : '0 0 1rem 0' }">
                    
                        <!-- Search input -->
                        <b-field 
                                v-if="hasToDisplaySearchBar"
                                class="is-clearfix tainacan-checkbox-search-section">
                            <b-input
                                    v-model="optionName"
                                    expanded
                                    autocomplete="on"
                                    :placeholder="$i18n.get('instruction_search')"
                                    :aria-label="$i18n.get('instruction_search')"
                                    icon-right="magnify"
                                    type="search"
                                    @update:model-value="autoComplete" />
                        </b-field>

                        <!-- Search Results -->
                        <div
                                v-if="isSearching"
                                class="modal-card-body tainacan-checkbox-list-container">
                            <a
                                    v-if="isUsingElasticSearch ? previousLastTerms.length && previousLastTerms[0] != checkboxListOffset : checkboxListOffset"
                                    role="button"
                                    tabindex="0"
                                    :aria-label="$i18n.get('previous')"
                                    class="tainacan-checkbox-list-page-changer"
                                    @click="previousSearchPage"
                                    @keydown.enter.prevent="previousSearchPage"
                                    @keydown.space.prevent="previousSearchPage">
                                <span 
                                        aria-hidden="true"
                                        class="icon">
                                    <i class="tainacan-icon tainacan-icon-previous tainacan-icon-is-rtl-mirrored" />
                                </span>
                            </a>
                            <ul class="tainacan-modal-checkbox-list-body">
                                <template v-if="searchResults.length">
                                    <li
                                            v-for="(option, key) in searchResults"
                                            :key="key"
                                            class="tainacan-li-checkbox-list">
                                        <label class="b-checkbox checkbox">
                                            <input                                     
                                                    :value="option.id ? (isNaN(Number(option.id)) ? option.id : Number(option.id)) : (isNaN(Number(option.value)) ? option.value : Number(option.value))"
                                                    :checked="isOptionSelected(option.value)"
                                                    type="checkbox"
                                                    @input="toggleOption($event.target.value)">
                                            <span class="check" /> 
                                            <span class="control-label">
                                                <span 
                                                        class="checkbox-label-text"
                                                        v-html="`${ option.name ? option.name : (option.label ? (option.hierarchy_path ? renderHierarchicalPath(option.hierarchy_path, option.label) : option.label) : '') }`" /> 
                                                <span 
                                                        v-if="option.total_items != undefined"
                                                        class="has-text-dark">
                                                    &nbsp;{{ "(" + option.total_items + ")" }}
                                                </span>
                                            </span>
                                        </label>
                                    </li>
                                </template>
                                <template v-if="!isLoadingSearch && !searchResults.length">
                                    <li class="tainacan-li-checkbox-list result-info">
                                        {{ $i18n.get('info_no_terms_found') }}
                                    </li>
                                </template>
                                <b-loading
                                        v-model="isLoadingSearch"
                                        :is-full-page="false" />
                            </ul>
                            <a
                                    v-if="!noMoreSearchPage"
                                    role="button"
                                    tabindex="0"
                                    :aria-label="$i18n.get('next')"
                                    class="tainacan-checkbox-list-page-changer"
                                    @click="nextSearchPage"
                                    @keydown.enter.prevent="nextSearchPage"
                                    @keydown.space.prevent="nextSearchPage">
                                <span 
                                        aria-hidden="true"
                                        class="icon">
                                    <i class="tainacan-icon tainacan-icon-next tainacan-icon-is-rtl-mirrored" />
                                </span>
                            </a>
                        </div>

                        <!-- Non-hierarchical lists -->
                        <div
                                v-if="!isSearching && !isTaxonomy"
                                class="modal-card-body tainacan-checkbox-list-container">
                            <a
                                    v-if="isUsingElasticSearch ? previousLastTerms.length && previousLastTerms[0] != checkboxListOffset : checkboxListOffset"
                                    role="button"   
                                    tabindex="0"
                                    :aria-label="$i18n.get('previous')"
                                    class="tainacan-checkbox-list-page-changer"
                                    @click="previousPage"
                                    @keydown.enter.prevent="previousPage"
                                    @keydown.space.prevent="previousPage">
                                <span 
                                        aria-hidden="true"
                                        class="icon">
                                    <i class="tainacan-icon tainacan-icon-previous tainacan-icon-is-rtl-mirrored" />
                                </span>
                            </a>
                            <ul 
                                    :style="isCheckboxListLoading ? 'min-height: 84px' : ''"
                                    class="tainacan-modal-checkbox-list-body"
                                    role="listbox">
                                <template v-if="options.length">
                                    <li
                                            v-for="(option, key) in options"
                                            :key="key"
                                            class="tainacan-li-checkbox-list">
                                        <label class="b-checkbox checkbox">
                                            <input 
                                                    :value="option.value"
                                                    :checked="isOptionSelected(option.value)"
                                                    type="checkbox"
                                                    @input="toggleOption($event.target.value)">
                                            <span class="check" /> 
                                            <span class="control-label">
                                                <span 
                                                        v-tooltip="{
                                                            content: option.label + (option.total_items != undefined ? ('(' + option.total_items + ' ' + $i18n.get('items') + ')') : ''),
                                                            autoHide: false,
                                                            popperClass: ['tainacan-tooltip', 'tooltip']
                                                        }" 
                                                        class="checkbox-label-text">{{ `${ (option.label ? option.label : '') }` }}</span> 
                                                <span 
                                                        v-if="option.total_items != undefined"
                                                        class="has-text-dark">&nbsp;{{ "(" + option.total_items + ")" }}</span>
                                            </span>
                                        </label>
                                    </li>
                                </template>
                                <template v-if="!isCheckboxListLoading && !options.length">
                                    <li class="tainacan-li-checkbox-list result-info warning-no-more-terms">
                                        {{ $i18n.get('info_no_terms_found') }}
                                    </li>
                                </template>
                                <b-loading
                                        v-model="isCheckboxListLoading"
                                        :is-full-page="false" />
                            </ul>
                            <a
                                    v-if="!noMorePage"
                                    role="button"
                                    tabindex="0"
                                    :aria-label="$i18n.get('next')"
                                    class="tainacan-checkbox-list-page-changer"
                                    @click="nextPage"
                                    @keydown.enter.prevent="nextPage"
                                    @keydown.space.prevent="nextPage">
                                <span 
                                        aria-hidden="true"
                                        class="icon">
                                    <i class="tainacan-icon tainacan-icon-next tainacan-icon-is-rtl-mirrored" />
                                </span>
                            </a>
                        </div>

                        <!-- Hierarchical lists -->
                        <transition-group
                                v-if="!isSearching && isTaxonomy"
                                class="modal-card-body tainacan-finder-columns-container"
                                name="page-left"
                                tag="div">
                            <div 
                                    v-for="(finderColumn, key) in finderColumns"
                                    :key="finderColumn.label + '-' + key"
                                    class="tainacan-finder-column"
                                    :class="!hasToDisplaySearchBar ? 'has-only-one-column' : ''"
                                    :aria-label="finderColumn.label ? finderColumn.label : $i18n.get('label_root_terms')"
                                    role="group">
                                <p 
                                        v-if="hasToDisplaySearchBar"
                                        :id="`column-label-${key}`"
                                        class="column-label">
                                    {{ finderColumn.label ? finderColumn.label : $i18n.get('label_root_terms') }}
                                </p>
                                <label
                                        v-if="Number(finderColumn.parentId) > 0 && (finderColumn.totalChildren > 0 || finderColumn.children.length > 0 || finderColumn.hasMoreChildren)"
                                        class="b-checkbox checkbox is-small column-select-all">
                                    <input
                                            type="checkbox"
                                            :checked="isColumnFullySelected(finderColumn)"
                                            :indeterminate="isColumnPartiallySelected(finderColumn)"
                                            :disabled="finderColumn.isLoadingMore || finderColumn.isSelectingAll"
                                            @change="toggleColumnSelection(finderColumn, key)">
                                    <span class="check" />
                                    <span class="control-label">
                                        <span
                                                v-if="finderColumn.isSelectingAll"
                                                class="column-select-all-spinner"
                                                aria-hidden="true" />
                                        {{ isColumnFullySelected(finderColumn) ? $i18n.get('label_clear_selection') : $i18n.get('label_select_all') }}
                                    </span>
                                </label>
                                <ul v-if="finderColumn.children.length">
                                    <b-field
                                            v-for="(option, index) in finderColumn.children"
                                            :id="`${key}.${index}-tainacan-li-checkbox-model`"
                                            :ref="`${key}.${index}-tainacan-li-checkbox-model`"
                                            :key="index"
                                            :addons="false"
                                            class="tainacan-li-checkbox-modal">
                                        <label  
                                                class="b-checkbox checkbox"
                                                @click="handleTaxonomyOptionClick($event, option, key, index)">
                                            <input 
                                                    :value="(isNaN(Number(option.value)) ? option.value : Number(option.value))"
                                                    :checked="isOptionSelected(option.value)"
                                                    :disabled="!(Number(option.total_items) > 0) && !isOptionSelected(option.value)"
                                                    type="checkbox"
                                                    @click.stop="getOptionChildren(option, key, index)"
                                                    @input="toggleOption($event.target.value)">
                                            <span class="check" /> 
                                            <span class="control-label">
                                                <span 
                                                        v-tooltip="{
                                                            content: option.label + (option.total_items != undefined ? ('(' + option.total_items + ' ' + $i18n.get('items') + ')') : ''),
                                                            autoHide: false,
                                                            popperClass: ['tainacan-tooltip', 'tooltip']
                                                        }" 
                                                        class="checkbox-label-text">{{ `${option.label}` }}</span> 
                                                <span 
                                                        v-if="option.total_items != undefined"
                                                        class="has-text-dark">
                                                    &nbsp;{{ "(" + option.total_items + ")" }}
                                                </span>
                                            </span>
                                        </label>
                                        <a
                                                v-if="option.total_children > 0"
                                                :tabindex="0"
                                                role="button"
                                                @click="getOptionChildren(option, key, index)"
                                                @keydown.enter.prevent="getOptionChildren(option, key, index)"
                                                @keydown.space.prevent="getOptionChildren(option, key, index)">
                                            <span 
                                                    v-if="finderColumns.length <= 1 "
                                                    class="is-hidden-mobile">
                                                {{ option.total_children + ' ' + $i18n.get('label_children_terms') }}
                                            </span>
                                            <span 
                                                    v-else 
                                                    v-tooltip="{
                                                        content: option.total_children + ' ' + $i18n.get('label_children_terms'),
                                                        autoHide: false,
                                                        popperClass: ['tainacan-tooltip', 'tooltip']
                                                    }">
                                                {{ option.total_children }}
                                                <span class="sr-only">{{ $i18n.get('label_children_terms') }}</span>
                                            </span>
                                            <span 
                                                    aria-hidden="true"
                                                    class="icon is-pulled-right">
                                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-arrowright tainacan-icon-is-rtl-mirrored" />
                                            </span>
                                        </a>
                                    </b-field>
                                    <li v-if="finderColumn.children.length">
                                        <button
                                                v-if="shouldShowMoreButton(key)"
                                                :aria-label="$i18n.get('label_show_more_options')"
                                                class="tainacan-show-more"
                                                type="button"
                                                @click="getMoreOptions(finderColumn, key)">
                                            <span 
                                                    aria-hidden="true"
                                                    class="icon">
                                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-showmore" />
                                            </span>
                                        </button>
                                        <div 
                                                v-else
                                                class="warning-no-more-terms">
                                            {{ isUsingElasticSearch ? $i18n.get('info_no_more_terms_found') : '' }}
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </transition-group>

                        <b-loading
                                v-model="isColumnLoading"
                                :is-full-page="false" />

                    </div>
                    
                    <div
                            v-if="activeTab === 1"
                            id="selected-items-content"
                            class="tab-item"
                            :role="shouldShowTabs ? 'tabpanel' : undefined"
                            :aria-labelledby="shouldShowTabs ? 'selected-items-label' : undefined"
                            style="min-height: 56px;">
                        <div 
                                v-if="selectedTerms.length > 0 && !isSelectedTermsLoading"
                                class="modal-card-body tainacan-tags-container">    
                            <div class="tainacan-tags-container--list">
                                <template
                                        v-for="(term, index) in selectedTerms"
                                        :key="index">
                                    <b-tag
                                            attached
                                            closable
                                            :class="isModal ? '' : 'is-small'"
                                            @close="toggleOption(term)">
                                        <span v-html="(isTaxonomy || metadatumType === 'Tainacan\\Metadata_Types\\Relationship') ? selectedTagsName[term] : term" />
                                    </b-tag>
                                </template>
                            </div>
                            
                            <section 
                                    v-if="selectedTerms.length <= 0 && !isSelectedTermsLoading"
                                    class="section">
                                <div class="content has-text-dark has-text-centered">
                                    <p>
                                        <span class="icon is-medium">
                                            <i  
                                                    class="tainacan-icon tainacan-icon-30px"
                                                    :class="{ 'tainacan-icon-terms': isTaxonomy, 'tainacan-icon-metadata': !isTaxonomy }" />
                                        </span>
                                    </p>
                                    <p>{{ isTaxonomy ? $i18n.get('label_no_terms_selected') : $i18n.get('label_nothing_selected') }}</p>
                                </div>
                            </section>
                            <b-loading
                                    v-model="isSelectedTermsLoading"
                                    :is-full-page="false" />
                        </div>
                    </div>
                </section>
            </div>
            
            <footer 
                    class="field is-grouped"
                    :class="{ 'form-submit': isModal }">
                <div 
                        v-if="isModal"
                        class="control">
                    <button
                            class="button is-outlined"
                            type="button"
                            @click="closeModal">{{ $i18n.get('cancel') }}
                    </button>
                </div>
                <div class="control">
                    <button
                            type="button"
                            class="button is-success"
                            @click="applyFilter">{{ $i18n.get('apply') }}
                    </button>
                </div>
            </footer>
        </div>
    </div>
</template>

<script>
    import qs from 'qs';
    import { tainacanApi, isCancel } from '../../js/axios/axios';
    import { dynamicFilterTypeMixin } from '../../js/filter-types-mixin';

    export default {
        name: 'CheckboxRadioFilterInput',
        mixins: [ dynamicFilterTypeMixin ],
        props: {
            filter: '',
            taxonomyId: [Number, String],
            taxonomy: String,
            collectionId: [String, Number],
            metadatumId: [Number, String],
            metadatum: Object,
            selected: Array,
            selectedRef: {
                type: Object,
                default: null
            },
            currentCollectionId: [Number, String],
            isTaxonomy: {
                type: Boolean,
                default: false,
            },
            metadatumType: String,
            query: Object,
            isRepositoryLevel: Boolean,
            isModal: {
                type: Boolean,
                default: true,
            }
        },
        emits: [
            'input',
            'close',
            'appliedCheckBoxModal',
            'beforeClose',
            'selectAll'
        ],
        data() {
            return {
                finderColumns: [],
                columnRequestVersions: {},
                pendingColumnRequests: {},
                itemActive: false,
                isColumnLoading: false,
                loadingComponent: undefined,
                hierarchicalPath: [],
                searchResults: [],
                optionName: '',
                isSearching: false,
                options: [],
                maxNumSearchResultsShow: 20,
                maxNumOptionsCheckboxList: 20,
                maxNumOptionsCheckboxFinderColumns: 100,
                checkboxListOffset: 0,
                isCheckboxListLoading: false,
                isLoadingSearch: false,
                noMorePage: false,
                noMoreSearchPage: false,
                activeTab: 0,
                selectedTagsName: {},
                isSelectedTermsLoading: false,
                isUsingElasticSearch: tainacan_plugin.wp_elasticpress == "1" ? true : false,
                previousLastTerms: [],
                hasToDisplaySearchBar: false
            }
        },
        computed: {
            selectedTerms() {
                return this.selectedRef ? this.selectedRef.value : (this.selected || []);
            },
            shouldShowTabs() {
                return this.isModal && this.hasToDisplaySearchBar;
            },
            tabs() {
                return [
                    {
                        label: this.isTaxonomy ? this.$i18n.get('label_all_terms') : this.$i18n.get('label_all_metadatum_values'),
                        id: 'all-items'
                    },
                    {
                        label: (this.isTaxonomy ? this.$i18n.get('label_selected_terms') : this.$i18n.get('label_selected_metadatum_values')) + (this.selectedTerms.length ? (' (' + this.selectedTerms.length + ')') : ''),
                        id: 'selected-items'
                    }
                ];
            }
        },
        watch: {
            optionName(newValue, oldValue) {
                if (newValue != oldValue) {
                    this.noMoreSearchPage = false;
                    this.checkboxListOffset = this.isUsingElasticSearch ? '' : 0;
                    this.previousLastTerms = [];
                }
            },
        },
        updated(){
            if (!this.isSearching && this.isTaxonomy)
                this.highlightHierarchyPath();
        },
        created() {
            this.initializeValues();
            
            this.$emitter.on('updateTaxonomyInputs', this.onUpdateTaxonomyInputs);
        },
        mounted() {
            if (this.isModal && this.$refs.CheckboxRadioFilterInput)
                this.$refs.CheckboxRadioFilterInput.focus();
        },
        beforeUnmount() {
            this.$emitter.off('updateTaxonomyInputs', this.onUpdateTaxonomyInputs);
            if (this.isModal)
                this.$emit('beforeClose');
            // Cancels previous Request
            if (this.getOptionsValuesCancel != undefined)
                this.getOptionsValuesCancel.cancel('Get options request canceled.');
        },
        methods: {
            onUpdateTaxonomyInputs($event) {
                if ($event.taxonomyId == this.taxonomyId && $event.metadatumId == this.metadatumId) {
                    this.finderColumns = [];
                    this.optionName = '';
                    this.hierarchicalPath = [];
                    this.isSearching = false;
                    this.searchResults = [];
                    this.initializeValues();
                }
            },
            setActiveTab(index) {
                this.activeTab = index;
                this.fetchSelectedLabels();
            },
            initializeValues() {
                if (!this.isModal)
                    this.maxNumOptionsCheckboxFinderColumns = 24;

                if (this.isTaxonomy) {
                    this.getOptionChildren();
                } else {
                    this.isCheckboxListLoading = true;
                    this.getOptions(0);
                }
            },
            shouldShowMoreButton(key) {
                return !!(this.finderColumns[key] && this.finderColumns[key].hasMoreChildren && !this.finderColumns[key].isLoadingMore);
            },
            fetchSelectedLabels() {
                
                let selected = this.selectedTerms;

                if (this.taxonomyId && selected.length) {

                    this.isSelectedTermsLoading = true;

                    tainacanApi.get(`/taxonomy/${this.taxonomyId}/terms/?${qs.stringify({ hideempty: 0, include: selected})}`)
                        .then((res) => {
                            for (const term of res.data)
                                this.saveSelectedTagName(
                                    term.id,
                                    term.name,
                                    term.url
                                );

                            this.isSelectedTermsLoading = false;
                        })
                        .catch(() => {
                            
                            this.isSelectedTermsLoading = false;
                        });
                    
                } else if (this.metadatumType === 'Tainacan\\Metadata_Types\\Relationship' && selected.length) {
                    this.isSelectedTermsLoading = true;

                    tainacanApi.get(`/items/?${qs.stringify({ fetch_only: 'title', postin: selected})}`)
                        .then((res) => {
                            for (const item of res.data.items)
                                this.saveSelectedTagName(item.id, item.title, item.url);

                            this.isSelectedTermsLoading = false;
                        })
                        .catch(() => {
                            
                            this.isSelectedTermsLoading = false;
                        });
                }
            },
            saveSelectedTagName(value, label, link){
                if (!this.selectedTagsName[value])
                    Object.assign( this.selectedTagsName, { [`${value}`]: (link ? ('<a href="' + link + '" target="_blank">' + label + '</a>') : label) });
            },
            previousPage() {

                this.noMorePage = false;
                this.isCheckboxListLoading = true;

                if (this.isUsingElasticSearch) {
                    this.previousLastTerms.pop();

                    if (this.previousLastTerms.length > 0)
                        this.getOptions(this.previousLastTerms[this.previousLastTerms.length - 1]);
                    else
                        this.getOptions(0);
                } else {
                    this.checkboxListOffset -= this.maxNumOptionsCheckboxList;
                    if (this.checkboxListOffset < 0)
                        this.checkboxListOffset = 0;

                    this.getOptions(this.checkboxListOffset);
                }
            },
            previousSearchPage() {
                this.noMoreSearchPage = false;

                if (this.isUsingElasticSearch) {
                    this.previousLastTerms.pop();

                    if (this.previousLastTerms.length > 0)
                        this.checkboxListOffset = this.previousLastTerms[this.previousLastTerms.length - 1];
                    else
                        this.checkboxListOffset = '';

                } else {
                    this.checkboxListOffset -= this.maxNumSearchResultsShow;
                    
                    if (this.checkboxListOffset < 0)
                        this.checkboxListOffset = 0;
                }
                this.autoComplete();
            },
            nextPage() {
    
                if (this.isUsingElasticSearch && this.checkboxListOffset)
                    this.previousLastTerms.push(this.checkboxListOffset);

                if (!this.noMorePage && !this.isUsingElasticSearch) {
                    // LIMIT 0, 20 / LIMIT 19, 20 / LIMIT 39, 20 / LIMIT 59, 20
                    if (this.checkboxListOffset === this.maxNumOptionsCheckboxList)
                        this.checkboxListOffset += this.maxNumOptionsCheckboxList - 1;
                    else
                        this.checkboxListOffset += this.maxNumOptionsCheckboxList;
                }

                this.isCheckboxListLoading = true;
                this.getOptions(this.checkboxListOffset);
            },
            nextSearchPage() {
    
                if (this.isUsingElasticSearch && this.checkboxListOffset)
                    this.previousLastTerms.push(this.checkboxListOffset);

                if (!this.noMoreSearchPage && !this.isUsingElasticSearch) {
                    // LIMIT 0, 20 / LIMIT 19, 20 / LIMIT 39, 20 / LIMIT 59, 20
                    if (this.checkboxListOffset === this.maxNumSearchResultsShow)
                        this.checkboxListOffset += this.maxNumSearchResultsShow - 1;
                    else
                        this.checkboxListOffset += this.maxNumSearchResultsShow;
                }
                
                this.autoComplete();
            },
            getOptions(offset) {
                // Cancels previous Request
                if (this.getOptionsValuesCancel != undefined)
                    this.getOptionsValuesCancel.cancel('Facet search Canceled.');

                const promise = ( this.metadatumType === 'Tainacan\\Metadata_Types\\Relationship' )
                    ? this.getValuesRelationship({
                        search: this.optionName,
                        isRepositoryLevel: this.isRepositoryLevel,
                        valuesToIgnore: [],
                        offset: offset,
                        number: this.maxNumOptionsCheckboxList,
                        isInCheckboxModal: true
                    })
                    : this.getValuesPlainText({
                        metadatumId: this.metadatumId,
                        search: this.optionName,
                        isRepositoryLevel: this.isRepositoryLevel,
                        valuesToIgnore: [],
                        offset: offset, 
                        number: this.maxNumOptionsCheckboxList,
                        isInCheckboxModal: true
                    });
                
                promise.request
                    .then((res) => {
                        this.isCheckboxListLoading = false;
                        this.isLoadingSearch = false;
                        
                        this.hasToDisplaySearchBar = !this.isSearching && (this.isUsingElasticSearch || this.hasToDisplaySearchBar || res.headers['x-wp-totalpages'] > 1);
                        
                        if (!this.isUsingElasticSearch && res.headers && res.headers['x-wp-total'])
                            this.noMorePage = res.headers['x-wp-total'] <= (this.checkboxListOffset + res.data.values.length);

                        if (this.isUsingElasticSearch) {
                            this.checkboxListOffset = res.data.last_term.es_term;
                            
                            this.noMorePage = !res.data.last_term || !res.data.last_term.es_term;

                        }
                    })
                    .catch(error => {
                        if (!isCancel(error))
                            this.$console.error( error );
                    })

                // Search Request Token for cancelling
                this.getOptionsValuesCancel = promise.source;
            },
            autoComplete: _.debounce( function () {
                
                this.isSearching = !!this.optionName.length;
                
                if (!this.isSearching)
                    return;

                this.isLoadingSearch = true;

                let query_items = { 'current_query': this.query };
                let query = `?order=asc&number=${this.maxNumSearchResultsShow}&search=${this.optionName}&${qs.stringify(query_items)}&${this.isUsingElasticSearch ? 'last_term' : 'offset'}=${this.checkboxListOffset}`;

                let route = `/collection/${this.collectionId}/facets/${this.metadatumId}${query}`;
                
                if (this.collectionId == 'default')
                    route = `/facets/${this.metadatumId}${query}`;
                    
                tainacanApi.get(route)
                    .then((res) => {
                        this.searchResults = res.data.values;
                        this.isLoadingSearch = false;

                        if (!this.isUsingElasticSearch && res.headers && res.headers['x-wp-total'])
                            this.noMoreSearchPage = res.headers['x-wp-total'] <= this.checkboxListOffset + this.searchResults.length;
                        
                        if (this.isUsingElasticSearch) {                            
                            this.checkboxListOffset = res.data.last_term.es_term;

                            this.noMoreSearchPage = !res.data.last_term || !res.data.last_term.es_term;
                        }

                    }).catch(() => undefined);
                
            }, 500),
            highlightHierarchyPath(){
                for (let [index, el] of this.hierarchicalPath.entries()) {
                    const ref = this.$refs[`${el.column}.${el.element}-tainacan-li-checkbox-model`];
                    if (!ref || !ref[0] || !ref[0].$el) {
                        continue;
                    }
                    let htmlEl = ref[0].$el;

                    if(index == this.hierarchicalPath.length-1){
                        htmlEl.classList.add('tainacan-li-checkbox-last-active')
                    } else {
                        htmlEl.classList.add('tainacan-li-checkbox-parent-active')
                    }
                }
            },
            addToHierarchicalPath(column, element, option){

                let found = undefined;
                let toBeAdded = {
                    column: column,
                    element: element,
                    option: option,
                };

                for (let f in this.hierarchicalPath) {
                    if (this.hierarchicalPath[f].column == column) {
                        found = f;
                        break;
                    }
                }

                if (found != undefined) {
                    this.removeHighlightNotSelectedLevels();

                    this.hierarchicalPath.splice(found);
                    this.hierarchicalPath.splice(found, 1, toBeAdded);
                } else {
                    this.hierarchicalPath.push(toBeAdded);
                }

                this.highlightHierarchyPath();
            },
            removeHighlightNotSelectedLevels(){
                for (let el of this.hierarchicalPath) {
                    if (this.$refs[`${el.column}.${el.element}-tainacan-li-checkbox-model`][0]) {
                        let htmlEl = this.$refs[`${el.column}.${el.element}-tainacan-li-checkbox-model`][0].$el;

                        htmlEl.classList.remove('tainacan-li-checkbox-last-active');
                        htmlEl.classList.remove('tainacan-li-checkbox-parent-active');
                    }
                }
            },
            removeLevelsAfter(key){
                if (key != undefined)
                    this.finderColumns.length = key + 1;
            },
            createColumn(res, column, label, parentId) {
                const children = Array.isArray(res.data.values) ? res.data.values : [];
                const responseTotal = Number(res.headers && res.headers['x-wp-total']);
                const totalChildren = this.isUsingElasticSearch
                    ? null
                    : Number.isFinite(responseTotal) ? responseTotal : null;
                const hasMoreChildren = this.isUsingElasticSearch
                    ? !!(res.data.last_term && res.data.last_term.es_term)
                    : Number.isFinite(totalChildren)
                        ? children.length < totalChildren
                        : children.length >= this.maxNumOptionsCheckboxFinderColumns;
                const lastTerm = res.data.last_term && res.data.last_term.es_term ? res.data.last_term.es_term : '';
                const columnIndex = column === undefined ? 0 : column + 1;
                const isNewColumn = !this.finderColumns[columnIndex] || this.finderColumns[columnIndex].isLoading;
                const nextColumn = {
                    label: label,
                    children: children,
                    parentId: Number(parentId) || 0,
                    lastTerm: lastTerm,
                    totalChildren: totalChildren,
                    hasMoreChildren: hasMoreChildren,
                    isLoadingMore: false,
                    isSelectingAll: false
                };
                this.finderColumns.splice(columnIndex, this.finderColumns.length - columnIndex, nextColumn);
                
                // Accessibility: Focus new column only on user interaction, not initial load
                // No announcement needed - the button already shows child count, focus movement and aria-label provide context
                // Only auto-focus if this is a user interaction (column is defined) and not the initial load
                const isUserInteraction = column !== undefined;
                if (isNewColumn && children.length > 0 && isUserInteraction) {
                    this.$nextTick(() => {
                        // Focus the first checkbox in the new column
                        const firstCheckboxRef = `${columnIndex}.0-tainacan-li-checkbox-model`;
                        if (this.$refs[firstCheckboxRef] && this.$refs[firstCheckboxRef][0]) {
                            const firstInput = this.$refs[firstCheckboxRef][0].$el.querySelector('input[type="checkbox"]');
                            if (firstInput) {
                                setTimeout(() => {
                                    firstInput.focus();
                                }, 100);
                            }
                        }
                    });
                }
            },
            appendMore(options, key, lastTerm, hasMoreChildren, totalChildren) {
                for (let option of options)
                    this.finderColumns[key].children.push(option);
                
                this.finderColumns[key].lastTerm = lastTerm;
                this.finderColumns[key].hasMoreChildren = hasMoreChildren;
                this.finderColumns[key].totalChildren = totalChildren;
            },
            isColumnFullySelected(column) {
                const selectableChildren = column.children.filter(option => Number(option.total_items) > 0);
                return !column.hasMoreChildren && selectableChildren.length > 0 && selectableChildren.every(option => this.isOptionSelected(option.value));
            },
            isColumnPartiallySelected(column) {
                return column.children.some(option => Number(option.total_items) > 0 && this.isOptionSelected(option.value)) && !this.isColumnFullySelected(column);
            },
            async toggleColumnSelection(column, key) {
                if (column.isLoadingMore || column.isSelectingAll) {
                    return;
                }

                column.isSelectingAll = true;
                try {
                    while (column.hasMoreChildren) {
                        const childrenCountBeforeLoad = column.children.length;
                        if (!await this.loadNextColumnPage(column, key))
                            return;
                        if (column.children.length <= childrenCountBeforeLoad)
                            return;
                    }

                    const columnValues = column.children
                        .filter(option => Number(option.total_items) > 0)
                        .map(option => isNaN(Number(option.value)) ? option.value : Number(option.value));
                    const allColumnValueSet = new Set(column.children.map(option => String(option.value)));
                    const selectedValues = this.selectedTerms.slice();
                    const isFullySelected = this.isColumnFullySelected(column);
                    const updatedSelection = selectedValues.filter(value => !allColumnValueSet.has(String(value)));

                    if (!isFullySelected) {
                        const selectedValueSet = new Set(updatedSelection.map(value => String(value)));
                        for (const value of columnValues) {
                            if (!selectedValueSet.has(String(value)))
                                updatedSelection.push(value);
                        }
                    }

                    const uniqueSelection = Array.from(new Map(updatedSelection.map(value => [String(value), value])).values());
                    this.$emit('selectAll', {
                        terms: uniqueSelection,
                        parentId: column.parentId,
                        selectingAll: !isFullySelected
                    });
                } finally {
                    column.isSelectingAll = false;
                }
            },
            async loadNextColumnPage(column, key) {
                if (!column.hasMoreChildren || column.isLoadingMore)
                    return !column.hasMoreChildren;

                const parent = column.parentId;
                const offset = column.children.length;
                const requestKey = `${key}|${parent}|${offset}|${column.lastTerm || ''}`;
                const requestVersion = this.columnRequestVersions[key] || 0;
                if (this.pendingColumnRequests[requestKey])
                    return false;

                column.isLoadingMore = true;
                this.isColumnLoading = true;
                this.pendingColumnRequests[requestKey] = true;

                const queryItems = { current_query: this.query };
                const hideEmpty = Number(parent) > 0 ? 'hideempty=0&' : '';
                let query = `?order=asc&parent=${parent}&number=${this.maxNumOptionsCheckboxFinderColumns}&offset=${offset}&${hideEmpty}${qs.stringify(queryItems)}`;
                if (column.lastTerm)
                    query += '&last_term=' + encodeURIComponent(column.lastTerm);

                let route = `/collection/${this.collectionId}/facets/${this.metadatumId}${query}`;
                if (this.collectionId == 'default')
                    route = `/facets/${this.metadatumId}${query}`;

                try {
                    const res = await tainacanApi.get(route);
                    if (this.finderColumns[key] !== column || this.columnRequestVersions[key] !== requestVersion)
                        return false;

                    const responseTotal = Number(res.headers && res.headers['x-wp-total']);
                    const totalChildren = this.isUsingElasticSearch
                        ? null
                        : Number.isFinite(responseTotal) ? responseTotal : null;
                    const lastTerm = res.data.last_term && res.data.last_term.es_term ? res.data.last_term.es_term : '';
                    const loadedChildren = column.children.length + res.data.values.length;
                    const hasMoreChildren = this.isUsingElasticSearch
                        ? !!lastTerm
                        : Number.isFinite(totalChildren)
                            ? loadedChildren < totalChildren
                            : res.data.values.length >= this.maxNumOptionsCheckboxFinderColumns;
                    this.appendMore(res.data.values, key, lastTerm, hasMoreChildren, totalChildren);
                    this.hasToDisplaySearchBar = !this.isSearching && (this.isUsingElasticSearch || this.hasToDisplaySearchBar || res.headers['x-wp-totalpages'] > 1 || res.data.values.some(value => value.total_children != undefined && value.total_children != 0));
                    return true;
                } catch (error) {
                    this.$console.error(error);
                    return false;
                } finally {
                    delete this.pendingColumnRequests[requestKey];
                    if (this.finderColumns[key] === column && this.columnRequestVersions[key] === requestVersion) {
                        column.isLoadingMore = false;
                        this.isColumnLoading = false;
                    }
                }
            },

            getOptionChildren(option, key, index) {
                const parent = option ? option.value : 0;
                const columnIndex = key === undefined ? 0 : key + 1;

                if (key != undefined)
                    this.addToHierarchicalPath(key, index, option);

                if (option && option.total_children != undefined && Number(option.total_children) === 0) {
                    this.removeLevelsAfter(columnIndex - 1);
                    this.isColumnLoading = false;
                    return;
                }

                const currentColumn = this.finderColumns[columnIndex];


                if (currentColumn &&
                        String(currentColumn.parentId) === String(parent) &&
                        (currentColumn.isLoading || !currentColumn.hasMoreChildren)) {
                    this.removeLevelsAfter(columnIndex);
                    return;
                }

                const requestVersion = (this.columnRequestVersions[columnIndex] || 0) + 1;
                this.columnRequestVersions[columnIndex] = requestVersion;


                this.removeLevelsAfter(columnIndex - 1);

                const loadingColumn = {
                    label: option ? option.label : null,
                    children: [],
                    parentId: Number(parent) || 0,
                    lastTerm: '',
                    totalChildren: 0,
                    hasMoreChildren: false,
                    isLoading: true,
                    isLoadingMore: false,
                    isSelectingAll: false
                };

                this.finderColumns.splice(
                    columnIndex,
                    this.finderColumns.length - columnIndex,
                    loadingColumn
                );

                const query_items = { 'current_query': this.query };
                const requestKey = `${columnIndex}|${parent}|0`;
                this.pendingColumnRequests[requestKey] = true;

                let query = `?order=asc&parent=${parent}&number=${this.maxNumOptionsCheckboxFinderColumns}&offset=0&${Number(parent) > 0 ? 'hideempty=0&' : ''}${qs.stringify(query_items)}`;

                this.isColumnLoading = true;

                let route = `/collection/${this.collectionId}/facets/${this.metadatumId}${query}`;

                if (this.collectionId == 'default')
                    route = `/facets/${this.metadatumId}${query}`;

                tainacanApi.get(route)
                    .then(res => {
                        const responseColumn = this.finderColumns[columnIndex];

                        if (
                            this.columnRequestVersions[columnIndex] !== requestVersion ||
                            !responseColumn ||
                            String(responseColumn.parentId) !== String(Number(parent) || 0) ||
                            !responseColumn.isLoading
                        ) {
                            return;
                        }

                        const values = Array.isArray(res.data.values) ? res.data.values : [];

                        this.hasToDisplaySearchBar = !this.isSearching &&
                            (this.isUsingElasticSearch ||
                            this.hasToDisplaySearchBar ||
                            res.headers['x-wp-totalpages'] > 1 ||
                            values.some((aValue) =>
                                aValue.total_children != undefined &&
                                aValue.total_children != 0
                            ));

                        this.createColumn(
                            res,
                            key,
                            option ? option.label : null,
                            parent
                        );

                        this.isColumnLoading = false;
                    })
                    .catch(error => {
                        if (!isCancel(error))
                            this.$console.error(error);
                    })
                    .finally(() => {
                        delete this.pendingColumnRequests[requestKey];

                        if (this.columnRequestVersions[columnIndex] === requestVersion) {
                            const loadedColumn = this.finderColumns[columnIndex];

                            if (loadedColumn)
                                loadedColumn.isLoading = false;

                            this.isColumnLoading = false;
                        }
                    });
            },

            handleTaxonomyOptionClick(event, option, key, index) {
                if (event.target.closest && event.target.closest('input[type="checkbox"]'))
                    return;

                this.getOptionChildren(option, key, index);
            },
            getMoreOptions(finderColumn, key) {
                return this.loadNextColumnPage(finderColumn, key);
            },
            toggleOption(value) {
                const normalizedValue = isNaN(Number(value)) ? value : Number(value);
                this.$emit('input', normalizedValue);
            },
            isOptionSelected(optionValue) {
                if (Array.isArray(this.selectedTerms))
                    return this.selectedTerms.some(aSelected => String(aSelected) === String(optionValue))
                else
                    return optionValue == this.selectedTerms;
            },
            closeModal() {
                this.$emit('close');
            },
            applyFilter() {
                if (this.isModal)
                    this.$emit('close');
                else
                    this.initializeValues();

                this.$eventBusSearch.resetPageOnStore();

                if (this.isTaxonomy) {
                    this.$eventBusSearchEmitter.emit('input', {
                        filter: 'checkbox',
                        taxonomy: this.taxonomy,
                        compare: 'IN',
                        metadatum_id: this.metadatumId ? this.metadatumId : this.filter.metatadum_id,
                        collection_id: this.collectionId ? this.collectionId : this.filter.collection_id,
                        terms: this.selectedTerms
                    });         
                } else {
                    this.$eventBusSearchEmitter.emit('input', {
                        filter: 'checkbox',
                        compare: 'IN',
                        metadatum_id: this.metadatumId ? this.metadatumId : this.filter.metatadum_id,
                        collection_id: this.collectionId ? this.collectionId : this.filter.collection_id,
                        value: this.selectedTerms,
                    });
                }

                this.$emit('appliedCheckBoxModal');
            },
            renderHierarchicalPath(hierarchyPath, label) {
                return '<span style="color: var(--tainacan-info-color);">' + hierarchyPath.replace(/>/g, '&nbsp;<span class="hierarchy-separator"> &gt; </span>&nbsp;') + '</span>' + label;
            }
        }
    }
</script>

<style lang="scss" scoped>

    .column-select-all-spinner {
        animation: spinAround 500ms infinite linear;
        border: 2px solid var(--tainacan-gray2);
        border-radius: 50%;
        border-inline-end-color: transparent;
        border-top-color: transparent;
        display: inline-block;
        height: 1em;
        margin-inline-end: 0.25em;
        vertical-align: middle;
        width: 1em;
    }

    .tainacan-modal-content {
        width: auto;
    }

    :deep(.tabs) {
        margin-bottom: 0 !important;

        ul {
            padding: 0;
        }
    }
    .hidden-tabs-section .tab-content {
        display: block;
    }
 
    .tab-content {
        transition: height 0.2s ease;
        padding: 0px !important;
        min-height: 86px;
    }

    .tainacan-modal-title {
        align-self: baseline;
        margin-bottom: 1rem;
        width: 100%;
    }

    .tainacan-form {
        max-width: 100%;
        .form-submit {
            padding-top: 16px !important;
        }
    }

    .tainacan-show-more {
        width: 100%;
        display: flex;
        justify-content: center;
        cursor: pointer;
        border: 1px solid var(--tainacan-input-border-color);
        box-shadow: none;
        margin-top: 10px;
        margin-bottom: 0.1em;

        &:hover,
        &:focus {
            outline: none;
            box-shadow: none;
            background-color: var(--tainacan-item-hover-background-color);
        }
        &:focus-visible {
            outline: 2px solid var(--tainacan-secondary);
            outline-offset: 2px;
            box-shadow: none;
        }
    }

    .tainacan-li-checkbox-modal {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0;
        -webkit-break-inside: avoid;
        break-inside: avoid;

        .b-checkbox {
            break-inside: avoid;
            max-width: 100%;
            min-height: 1.75em;
            margin-inline-start: 0.7em;
            margin-inline-end: 2em !important;
            margin-bottom: 0px !important;
        }

        @media screen and (max-width: 768px) {
            .control-label {
                padding-top: 0.45em;
                padding-bottom: 0.45em;
            }
        }

        &:hover {
            background-color: var(--tainacan-item-hover-background-color);
        }

    }

    .tainacan-li-checkbox-list {
        flex-grow: 0;
        flex-shrink: 1;
        max-width: calc(100% - 0.5em);
        padding-inline-start: 0.5em;
        margin: 0;
        -webkit-break-inside: avoid;
        break-inside: avoid;

        .b-checkbox {
            -webkit-break-inside: avoid;
            break-inside: avoid;
            margin-inline-end: 0px;
            margin-bottom: 0;
        }

        &:hover {
            background-color: var(--tainacan-item-hover-background-color);
        }
        &.result-info {
            padding: 0.5rem 0.25rem 0.25rem 0.25rem;
            width: 100%;
            max-width: 100%;
            column-span: all;
            font-size: 0.75em;
            color: var(--tainacan-info-color);
            text-align: center;
        }
    }

    .tainacan-finder-columns-container {
        background-color: var(--tainacan-background-color);
        border: 1px solid var(--tainacan-input-border-color);
        border-bottom-left-radius: var(--tainacan-dropdownmenu-border-radius);
        border-bottom-right-radius: var(--tainacan-dropdownmenu-border-radius);
        border-top-right-radius: 0px;
        border-top-left-radius: 0px;
        border-top: 0px;
        margin-top: -1px;
        height: auto;
        display: flex;
        overflow: auto;
        padding: 0 !important;
        max-height: 40vh;
        transition: heigth 0.5s ease, min-height 0.5s ease;

        &:focus {
            outline: none;
        }
    }

    .tainacan-finder-column {
        border-right: solid 1px var(--tainacan-input-border-color);
        flex: 1 1 0;
        max-width: none;
        min-width: 200px;
        box-sizing: border-box;
        margin: 0;
        padding: 0em;
        transition: width 0.2s ease;

        &.has-only-one-column {
            max-width: 100%;

            ul {
                -moz-column-count: 3;
                -moz-column-gap: 0;
                -moz-column-rule: none;
                -webkit-column-count: 3;
                -webkit-column-gap: 0;
                -webkit-column-rule: none;
                column-count: 3;
                column-gap: 2em;
                column-rule: none;
                overflow-y: hidden;
                overflow-x: auto;
            }
            @media screen and (max-width: 1366px) {
                ul {
                    -moz-column-count: 2;
                    -webkit-column-count: 2;
                    column-count: 2;
                }
            }
        }

        ul {
            max-height: calc(253px - 20px - 0.7em);
            min-height: inherit;
            overflow-y: auto;
            overflow-x: hidden;
            list-style: none;
            margin: 0;
            padding-inline-start: 0;
        }
        a {
            font-size: 0.75em;
            white-space: nowrap;
            display: flex;
            align-items: center;
            .tainacan-icon {
                font-size: 1.5em;
            }
        }

        .column-label {
            color: var(--tainacan-label-color);
            display: block;
            font-size: 0.75em;
            font-weight: bold;
            padding: 0.45em 0.75em;
            margin: 0;
            position: relative;
            border-bottom: 1px solid var(--tainacan-input-border-color);
        }

        &:not(:first-child) .column-label {
            padding-left: calc(0.75em + 12px);

            &::after,
            &::before {
                content: '';
                display: block;
                position: absolute;
                inset-inline-end: 100%;
                width: 0;
                height: 0;
                border-style: solid;
            }
            &::after {
                top: 0px;
                border-color: transparent transparent transparent white;
                border-inline-start-width: 12px;
                border-top-width: calc(1.2em + 1px);
                border-bottom-width: calc(1.2em + 0px);
                inset-inline-start: -3px;
            }
            &::before {
                top: 0px;
                border-color: transparent transparent transparent var(--tainacan-input-border-color);
                border-inline-start-width: 12px;
                border-top-width: calc(1.2em + 1px);
                border-bottom-width: calc(1.2em + 0px);
                inset-inline-start: -1px;
            }
        }
        
    }

    ul {
        // For Safari
        -webkit-margin-after: 0;
        -webkit-margin-start: 0;
        -webkit-margin-end: 0;
        -webkit-padding-start: 0;
        -webkit-margin-before: 0;
    }


    .field:not(:last-child) {
        margin-bottom: 0 !important;
    }

    .tainacan-checkbox-search-section {
        margin-bottom: 0;

        .control {
            margin: 0;
        }
        .input .icon .mdi::before {
            color: var(--tainacan-input-color);
        }
        .button {
            border-radius: 0 !important;
            min-height: 100%;
            border: 1px solid var(--tainacan-input-border-color);
            background-color: var(--tainacan-input-background-color);
            transition: background 0.2s ease;
        }
        .button.is-active {
            background-color: var(--tainacan-primary);

            .tainacan-icon::before {
                color: var(--tainacan-secondary)
            }
        } 
    }

    .tainacan-checkbox-list-container {
        height: auto;
        display: flex;
        align-items: center;
        position: relative;
        padding: 6px 20px !important;

        &>ul+.tainacan-checkbox-list-page-changer {
            inset-inline-end: 0;
            inset-inline-start: auto;
        }
    }

    .tainacan-finder-columns-container,
    .tainacan-checkbox-list-container {
        :deep(.b-checkbox.checkbox) {
            font-size: 1em;
        }
    }

    .tainacan-checkbox-list-page-changer {
        height: 100%;
        position: absolute;
        inset-inline-start: 0;
        inset-inline-end: auto;
        align-items: center;
        display: flex;
        background-color: var(--tainacan-item-hover-background-color);

        &:hover {
            background-color: var(--tainacan-primary);
        }
    }

    .tainacan-modal-checkbox-list-body {
        -moz-column-count: 2;
        -moz-column-gap: 0;
        -moz-column-rule: none;
        -webkit-column-count: 2;
        -webkit-column-gap: 0;
        -webkit-column-rule: none;
        column-count: 2;
        column-gap: 2em;
        column-rule: none;
        list-style: none;
        width: 100%;
        max-height: 253px;
        padding: 0 !important;
        margin: 0;
        overflow: auto;
    }

    .tainacan-search-results-container {
        padding: 0.25em !important;
    }

    .tainacan-tags-container {
        min-height: 64px;
        padding: 6px 20px !important;
        display: block;

        .tainacan-tags-container--list {
            display: flex;
            flex-wrap: wrap;
            gap: 0;
        }

        .tags {
            font-size: 0.875em;
        }

        section p {
            font-size: 0.875em;
        }
    }

    .tainacan-modal-checkbox-search-results-body {
        list-style: none;
        -moz-column-count: 2;
        -moz-column-gap: 0;
        -moz-column-rule: none;
        -webkit-column-count: 2;
        -webkit-column-gap: 0;
        -webkit-column-rule: none;
        column-count: 2;
        column-gap: 2em;
        column-rule: none;
    }

    .tainacan-li-no-children {
        padding: 3em 1.5em 3em 0.5em;
    }

    .tainacan-li-checkbox-last-active {
        background-color: var(--tainacan-primary);
    }

    .tainacan-li-checkbox-parent-active {
        background-color: var(--tainacan-primary);
    }

    .b-checkbox .control-label {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        width: 100%;
        overflow: visible !important;
        white-space: normal !important;

        .checkbox-label-text {
            line-height: 1.25em;
            padding-right: 3px;
            break-inside: avoid;
        }
    }

    .warning-no-more-terms {
        color: var(--tainacan-info-color);
        font-size: 0.75em;
        padding: 0.5em;
        text-align: center;
    }

    @media screen and (max-width: 768px) {
        .tainacan-modal-content {
            flex-direction: column;
            display: flex;
            align-items: center;
            justify-content: space-around;
        }

        .tainacan-modal-checkbox-list-body,
        .tainacan-finder-column.has-only-one-column,
        .tainacan-modal-checkbox-search-results-body {
            -moz-column-count: auto !important;
            -webkit-column-count: auto !important;
            column-count: auto !important;
        }

        .tainacan-modal-checkbox-search-results-body,
        .tainacan-checkbox-list-container,
        .tainacan-finder-columns-container {
            font-size: 1.125em;
        }

        .tainacan-finder-columns-container {
            max-height: 48vh;
            .tainacan-finder-column,
            .tainacan-finder-column ul {
                max-height: 100%;
            }
            .tainacan-finder-column .column-label+ul {
                max-height: calc(100% - 0.75em - 0.45em - 0.45em);
            }
        }

        .tainacan-li-checkbox-list {
            max-width: calc(100% - (2 * var(--tainacan-one-column))) !important;
        }
    }

</style>
