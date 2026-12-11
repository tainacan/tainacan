<template>
    <div class="tainacan-hierarchical-list-container">

        <b-loading
                v-model="isColumnLoading"
                :is-full-page="false" />

        <transition name="appear-from-top">
            <button
                    v-if="termColumns.length > 3"
                    type="button"
                    class="scroll-back-to-root-button"
                    @click="scrollBackToRoot()">
                {{ $i18n.get('label_root_terms') }}
            </button>
        </transition>

        <!-- Hierarchical lists -->
        <transition-group
                ref="tainacan-finder-scrolling-container"
                tag="div"
                class="tainacan-hierarchical-list-columns-container"
                name="page-left">
            <div 
                    v-for="(column, columnIndex) in termColumns"
                    :key="column.name + '-' + columnIndex"
                    class="tainacan-hierarchical-list-column">
                <div 
                        v-if="!searchString.length"
                        class="column-header">
                    <p class="column-name">
                        <span>{{ column.name ? $i18n.getWithVariables('info_children_of_%s', [ column.name ]) : $i18n.get('label_root_terms') }}</span>
                    </p>
                    <p class="column-subheader">
                        <label 
                                :style="!column.children.length ? 'opacity: 0; visibility: hidden;' : ''"
                                class="b-checkbox checkbox">
                            <input
                                    type="checkbox"
                                    :checked="selectedColumnIndex == columnIndex"
                                    :value="columnIndex"
                                    @input="selectColumn(columnIndex)"> 
                            <span class="check" /> 
                            <span 
                                    v-if="column.id"
                                    class="control-label">
                                {{ termColumns.length <= 2 ? $i18n.get('label_select_child_terms_long') : $i18n.get('label_select_child_terms_short') }}
                                &nbsp;({{ totalRemaining[columnIndex]['remaining'] }})
                            </span>
                            <span 
                                    v-else
                                    class="control-label">
                                {{ termColumns.length <= 2 ? $i18n.get('label_select_root_terms_long') : $i18n.get('label_select_root_terms_short') }}
                                &nbsp;({{ totalRemaining[columnIndex]['remaining'] }})
                            </span>
                        </label>
                        <a 
                                :style="!column.children.length ? 'opacity: 0; visibility: hidden;' : ''"
                                class="add-link"
                                role="button"
                                tabindex="0"
                                @click="onAddNewChildTerm(column.id)"
                                @keydown.enter.prevent="onAddNewChildTerm(column.id)"
                                @keydown.space.prevent="onAddNewChildTerm(column.id)">
                            <span 
                                    aria-hidden="true"
                                    class="icon is-small">
                                <i class="tainacan-icon has-text-secondary tainacan-icon-add" />
                            </span>
                            &nbsp;{{ $i18n.get('label_new_term') }}
                        </a>
                        <a 
                                :style="!column.children.length ? 'opacity: 0; visibility: hidden;' : 'position: relative;'"
                                class="add-link"
                                role="button"
                                tabindex="0"
                                @click="multipleInsertion({ parentId: column.id, parentName: column.name })"
                                @keydown.enter.prevent="multipleInsertion({ parentId: column.id, parentName: column.name })"
                                @keydown.space.prevent="multipleInsertion({ parentId: column.id, parentName: column.name })">
                            <span 
                                    style="position: absolute;margin-inline-start: -5px;margin-top: 5px;"
                                    aria-hidden="true"
                                    class="icon is-small">
                                <i class="tainacan-icon has-text-secondary tainacan-icon-add" />
                            </span>
                            <span 
                                    style="margin-top: -5px;"
                                    aria-hidden="true"
                                    class="icon is-small">
                                <i class="tainacan-icon has-text-secondary tainacan-icon-add" />
                            </span>
                            &nbsp;{{ termColumns.length <= 1 ? $i18n.get('label_multiple_terms') : $i18n.get('label_multiple') }}
                        </a>
                    </p>
                </div>
                <ul v-if="column.children.length">
                    <b-field
                            v-for="(term, index) in column.children"
                            :id="`${columnIndex}.${index}-tainacan-li-checkbox-model`"
                            :ref="`${columnIndex}.${index}-tainacan-li-checkbox-model`"
                            :key="term.id"
                            :addons="false"
                            class="tainacan-li-checkbox"
                            :class="{ 'tainacan-li-checkbox--parent-active': termColumns[columnIndex + 1] && termColumns[columnIndex + 1].id == term.id }">
                        <label class="b-checkbox checkbox">
                            <input 
                                    :checked="selectedColumnIndex >= 0 ? selectedColumnIndex == columnIndex : isTermSelected(term.id)"
                                    :disabled="selectedColumnIndex >= 0"
                                    :value="term.id"
                                    type="checkbox"
                                    @input="updateSelectedTerms(term)"> 
                            <span class="check" /> 
                            <span class="control-label">
                                <span
                                        v-if="!isHierarchical || (isHierarchical && !searchString.length)" 
                                        class="checkbox-name-text">
                                    {{ term.name }}
                                </span> 
                                <span
                                        v-else
                                        class="checkbox-name-text"
                                        v-html="renderTermHierarchyLabel(term)" /> 
                            </span>
                            <div class="actions-container">
                                <button 
                                        v-if="currentUserCanEditTaxonomy"
                                        type="button"
                                        :aria-label="$i18n.get('edit')"
                                        tabindex="0"
                                        @click.prevent="() => { onEditTerm(term); removeLevelsAfterTerm(term); }"
                                        @keydown.enter.prevent="() => { onEditTerm(term); removeLevelsAfterTerm(term); }"
                                        @keydown.space.prevent="() => { onEditTerm(term); removeLevelsAfterTerm(term); }">
                                    <span
                                            v-tooltip="{
                                                content: $i18n.get('edit'),
                                                autoHide: true,
                                                popperClass: ['tainacan-tooltip', 'tooltip', 'tainacan-repository-tooltip'],
                                                placement: 'bottom'
                                            }"
                                            class="icon"
                                            aria-hidden="true">
                                        <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-edit" />
                                    </span>
                                </button>
                                <button 
                                        v-if="currentUserCanEditTaxonomy"
                                        type="button"
                                        :aria-label="$i18n.get('delete')"
                                        @click.prevent="removeTerm(term)"
                                        @keydown.enter.prevent="removeTerm(term)"
                                        @keydown.space.prevent="removeTerm(term)">
                                    <span
                                            v-tooltip="{
                                                content: $i18n.get('delete'),
                                                autoHide: true,
                                                popperClass: ['tainacan-tooltip', 'tooltip', 'tainacan-repository-tooltip'],
                                                placement: 'bottom'
                                            }"
                                            aria-hidden="true"
                                            class="icon">
                                        <i class="tainacan-icon tainacan-icon-1-125em tainacan-icon-delete" />
                                    </span>
                                </button>
                                <a 
                                        target="_blank"
                                        :href="term.url"
                                        role="button"
                                        tabindex="0"
                                        :aria-label="$i18n.get('label_term_page_on_website')">
                                    <span
                                            v-tooltip="{
                                                content: $i18n.get('label_term_page_on_website'),
                                                autoHide: true,
                                                popperClass: ['tainacan-tooltip', 'tooltip', 'tainacan-repository-tooltip'],
                                                placement: 'bottom'
                                            }"
                                            class="icon"
                                            aria-hidden="true">
                                        <i class="tainacan-icon tainacan-icon-1-125em tainacan-icon-openurl" />
                                    </span>
                                </a>
                            </div>
                        </label>
                        <button
                                v-if="isHierarchical && !searchString.length"
                                class="load-children-button"
                                type="button"
                                @click="fetchTerms(term, columnIndex)"
                                @keydown.enter.prevent="fetchTerms(term, columnIndex)"
                                @keydown.space.prevent="fetchTerms(term, columnIndex)">
                            <span 
                                    style="margin-inline-end: 0.25rem; opacity: 1.0;"
                                    aria-hidden="true"
                                    class="icon">
                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-nextlevel tainacan-icon-is-rtl-mirrored" />
                            </span>
                            <span 
                                    v-if="termColumns.length <= 1"
                                    class="is-hidden-mobile">
                                {{ term.total_children + ' ' + $i18n.get('label_children_terms') }}
                            </span>
                            <span 
                                    v-else 
                                    v-tooltip="{
                                        content: term.total_children + ' ' + $i18n.get('label_children_terms'),
                                        autoHide: false,
                                        popperClass: ['tainacan-tooltip', 'tooltip']
                                    }">
                                {{ term.total_children }}
                            </span>
                        </button>
                    </b-field>
                    <li v-if="column.children.length">
                        <button
                                v-if="shouldShowMoreButton(columnIndex)"
                                :aria-label="$i18n.get('label_show_more_terms')"
                                class="tainacan-show-more"
                                type="button"
                                @click="fetchMoreTerms(column, columnIndex)"
                                @keydown.enter.prevent="fetchMoreTerms(column, columnIndex)"
                                @keydown.space.prevent="fetchMoreTerms(column, columnIndex)">
                            <span 
                                    aria-hidden="true"
                                    class="icon">
                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-showmore" />
                            </span>
                        </button>
                    </li>
                </ul>
                <div
                        v-else
                        class="warning-no-more-terms">
                    <p>
                        <span 
                                aria-hidden="true"
                                class="icon is-medium">
                            <i class="tainacan-icon tainacan-icon-30px tainacan-icon-terms" />
                        </span>
                    </p>
                    <p>{{ column.name ? $i18n.getWithVariables('info_no_child_term_of_%s_found', [ column.name ]) : $i18n.get('info_no_terms_found') }}</p>
                    <p>
                        <a 
                                class="add-link"
                                role="button"
                                tabindex="0"
                                @click="onAddNewChildTerm(column.id)"
                                @keydown.enter.prevent="onAddNewChildTerm(column.id)"
                                @keydown.space.prevent="onAddNewChildTerm(column.id)">
                            <span 
                                    aria-hidden="true"
                                    class="icon is-small">
                                <i class="tainacan-icon has-text-secondary tainacan-icon-add" />
                            </span>
                            &nbsp;{{ $i18n.get('label_new_term') }}
                        </a>
                    </p>
                    <p>
                        <a 
                                class="add-link"
                                role="button"
                                tabindex="0"
                                style="position: relative;"
                                @click="multipleInsertion({ parentId: column.id, parentName: column.name })"
                                @keydown.enter.prevent="multipleInsertion({ parentId: column.id, parentName: column.name })"
                                @keydown.space.prevent="multipleInsertion({ parentId: column.id, parentName: column.name })">
                            <span 
                                    style="position: absolute;margin-inline-start: -5px;margin-top: 5px;"
                                    aria-hidden="true"
                                    class="icon is-small">
                                <i class="tainacan-icon has-text-secondary tainacan-icon-add" />
                            </span>
                            <span 
                                    style="margin-top: -5px;"
                                    aria-hidden="true"
                                    class="icon is-small">
                                <i class="tainacan-icon has-text-secondary tainacan-icon-add" />
                            </span>
                            &nbsp;{{ $i18n.get('label_multiple_terms_insertion') }}
                        </a>
                    </p>
                </div>
            </div>
        </transition-group>

        <section 
                v-if="( termColumns instanceof Array ? termColumns.length <= 0 : !termColumns ) && !isColumnLoading"
                class="section">
            <div class="content has-text-dark has-text-centered">
                <p>
                    <span 
                            aria-hidden="true"
                            class="icon is-medium">
                        <i class="tainacan-icon tainacan-icon-30px tainacan-icon-terms" />
                    </span>
                </p>
                <p>{{ $i18n.get('info_no_terms_found') }}</p>
                <p>
                    <a 
                            class="add-link"
                            role="button"
                            tabindex="0"
                            @click="onAddNewChildTerm(0)"
                            @keydown.enter.prevent="onAddNewChildTerm(0)"
                            @keydown.space.prevent="onAddNewChildTerm(0)">
                        <span 
                                aria-hidden="true"
                                class="icon is-small">
                            <i class="tainacan-icon has-text-secondary tainacan-icon-add" />
                        </span>
                        &nbsp;{{ $i18n.get('label_new_term') }}
                    </a>
                </p>
            </div>
        </section>

        <b-modal
                v-model="isEditingTerm"
                :width="768"
                trap-focus
                aria-role="dialog"
                aria-modal
                :can-cancel="['outside', 'escape']"
                custom-class="tainacan-modal"
                :close-button-aria-label="$i18n.get('close')"
                @close="onTermEditionModalClose()">
            <term-edition-form
                    :is-hierarchical="isHierarchical"
                    :taxonomy-id="taxonomyId"
                    :is-modal="true"
                    :original-form="editTerm"
                    @on-edition-finished="onTermEditionFinished($event.term, $event.hasChangedParent, $event.initialParent)"
                    @before-close="restoreTermEditionFocus()"
                    @close="isEditingTerm = false" />
        </b-modal>
    </div>
</template>

<script>
import { nextTick, defineAsyncComponent } from 'vue';
import { mapActions } from 'vuex';

import TermDeletionDialog from '../other/term-deletion-dialog.vue';
import TermParentSelectionDialog from '../other/term-parent-selection-dialog.vue';
import TermMultipleInsertionDialog from '../other/term-multiple-insertion-dialog.vue';

import { tainacanApi } from '../../js/axios/axios';
export default {
    name: 'TermsListHierarchical',
    components: {
        TermEditionForm: defineAsyncComponent(() => import('../edition/term-edition-form.vue'))
    },
    props: {
        taxonomyId: [ String, Number ],
        currentUserCanEditTaxonomy: Boolean,
        selected: Array,
        selectedColumnIndex: Number,
        searchString: String,
        isHierarchical: Boolean
    },
    emits: [
        'on-update-selected-column-index',
        'on-update-selected-terms',
        'searching',
    ],
    data() {
        return {
            termColumns: [],
            isColumnLoading: false,
            maxTermsPerColumn: 100,
            totalRemaining: {},
            isEditingTerm: false,
            editTerm: null
        }
    },
    computed: {
        amountOfTermsSelected() {
            if ( this.selectedColumnIndex >= 0 )
                return this.termColumns[this.selectedColumnIndex].total_children ? Number(this.termColumns[this.selectedColumnIndex].total_children) : 0;
            else if ( this.selected.length )
                return this.selected.length;
            else
                return 0;
        }
    },
    watch: {
        searchString: {
            handler(newValue, oldValue) {
                if (newValue != oldValue) 
                    this.resetTermsListUI();

                this.emitSearchingState();
            },
            immediate: true
        },
        isHierarchical(newValue, oldValue) {
            if (newValue != oldValue)
                this.resetTermsListUI();
        },
        isColumnLoading: {
            handler() {
                this.emitSearchingState();
            },
            immediate: true
        }
    },
    created() {
        this.fetchTerms();
        this.$emitter.on('deleteSelectedTerms', this.deleteSelectedTerms);
        this.$emitter.on('updateSelectedTermsParent', this.updateSelectedTermsParent);
    },
    beforeUnmount() {
        this.$emitter.off('deleteSelectedTerms', this.deleteSelectedTerms);
        this.$emitter.off('updateSelectedTermsParent', this.updateSelectedTermsParent);
    },
    methods: {
        ...mapActions('taxonomy', [
            'updateTerm',
            'deleteTerm',
            'deleteTerms',
            'changeTermsParent',
            'multipleTermsInsertion'
        ]),
        emitSearchingState() {
            const hasSearch = this.searchString != null && String( this.searchString ).length > 0;
            this.$emit( 'searching', !! this.isColumnLoading && hasSearch );
        },
        renderTermHierarchyLabel(term) {
            if ( term.hierarchy_path ) 
                return '<span style="color: var(--tainacan-info-color);">' + term.hierarchy_path.replace(/>/g, '&nbsp;<span class="hierarchy-separator"> &gt; </span>&nbsp;') + '</span>' + term.name;

            return term.name;
        }, 
        isTermSelected(termId) {
            return this.selected.findIndex(aSelectedTerm => aSelectedTerm.id == termId) >= 0;
        },
        getTermIdAsNumber(termId) {
            return isNaN(Number(termId)) ? termId : Number(termId)
        },
        onEditTerm(term) {
            this.editTerm = term;
            this._modalTrigger = this.$modalFocusA11y.captureTrigger();
            this.isEditingTerm = true;
        },
        shouldShowMoreButton(columnIndex) {
            return this.totalRemaining[columnIndex].remaining === true || (this.termColumns[columnIndex].children.length < this.totalRemaining[columnIndex].remaining);
        },
        removeLevelsAfterIndex(parentColumnIndex){
            if (parentColumnIndex != undefined)
                this.termColumns.length = parentColumnIndex + 1;
            else
                this.termColumns.length = 0;
        },
        removeLevelsAfterTerm(term) {
            for (let i = 0; i < this.termColumns.length; i++) {
                if ( this.termColumns[i].id == term.id ) {
                    this.termColumns.splice(i, this.termColumns.length - i);
                    break;
                }
            }
        },
        createColumn(res, column, name, id) {
            let children = res.data;
            let first = undefined;

            if (children.length > 0) {
                for (let column in this.termColumns) {
                    if (this.termColumns[column].children[0].id == children[0].id) {
                        first = column;
                        break;
                    }
                }
            }
            
            if (first != undefined)
                this.termColumns.splice(first, 1, { name: name, id: id, children: children, total_children: res.headers['x-wp-total'] });
            else
                this.termColumns.push({ name: name, id: id, children: children, total_children: res.headers['x-wp-total'] });

            nextTick(() => {
                setTimeout(() => {
                    if (
                        this.$refs &&
                        this.$refs[`${column}.0-tainacan-li-checkbox-model`] &&
                        this.$refs[`${column}.0-tainacan-li-checkbox-model`][0] &&
                        this.$refs[`${column}.0-tainacan-li-checkbox-model`][0].$el &&
                        this.$refs['tainacan-finder-scrolling-container'] &&
                        this.$refs['tainacan-finder-scrolling-container'].$el
                    ) {
                        // Scroll Into does not solve as it would scroll vertically as well...
                        //this.$refs[`${column}.0-tainacan-li-checkbox-model`][0].$el.scrollIntoView({ behavior: "smooth", inline: "start" });

                        this.$refs['tainacan-finder-scrolling-container'].$el.scrollTo({
                            top: 0,
                            left: first != undefined ? 0 : this.$refs[`${column}.0-tainacan-li-checkbox-model`][0].$el.offsetLeft,
                            behavior: 'smooth'
                        });
                    }
                }, 500);
            }); 
        },
        scrollBackToRoot() {
            if (
                this.$refs &&
                this.$refs['tainacan-finder-scrolling-container'] &&
                this.$refs['tainacan-finder-scrolling-container'].$el
            ) {
                this.$refs['tainacan-finder-scrolling-container'].$el.scrollTo({
                    top: 0,
                    left: 0,
                    behavior: 'smooth'
                });
            }
        },
        appendMoreTermsToColumn(terms, columnIndex) {
            for (let term of terms)
                this.termColumns[columnIndex].children.push(term);
        },
        fetchTerms(parentTerm, parentColumnIndex) {

            this.isColumnLoading = true;

            const parentId = parentTerm ? parentTerm.id : 0;
            
            let route = `/taxonomy/${this.taxonomyId}/terms?order=asc&number=${this.maxTermsPerColumn}&offset=0&hideempty=0`;
            
            if ( this.isHierarchical && !this.searchString.length)
                route += '&parent=' + parentId;

            if ( this.searchString.length )
                route += '&searchterm=' + this.searchString;

            tainacanApi.get(route)
                .then(res => {
                    
                    this.totalRemaining = Object.assign({}, this.totalRemaining, {
                        [`${parentColumnIndex == undefined ? 0 : parentColumnIndex + 1}`]: {
                            remaining: res.headers['x-wp-total'],
                        }
                    });
                    
                    this.removeLevelsAfterIndex(parentColumnIndex);
                    this.createColumn(res, parentColumnIndex, parentTerm ? parentTerm.name : null, parentId);

                    this.isColumnLoading = false;
                })
                .catch(() => {
                    
                    this.isColumnLoading = false;
                });

        },
        fetchMoreTerms(column, parentColumnIndex) {
            if (column.children && column.children.length > 0) {

                const parentId = column.children[0].parent;
                const offset = column.children.length;

                this.isColumnLoading = true;

                let route = `/taxonomy/${this.taxonomyId}/terms/?order=asc&number=${this.maxTermsPerColumn}&offset=${offset}&hideempty=`;
                
                if ( this.isHierarchical && !this.searchString.length)
                    route += '&parent=' + parentId;

                if (this.searchString.length)
                    route += '&searchterm=' + this.searchString;

                tainacanApi.get(route)
                    .then(res => {

                        this.totalRemaining = Object.assign({}, this.totalRemaining, {
                            [`${parentColumnIndex}`]: {
                                remaining: res.headers['x-wp-total'],
                            }
                        });

                        this.appendMoreTermsToColumn(res.data, parentColumnIndex);
                        
                        this.isColumnLoading = false;
                    })
                    .catch(() => {
                        

                        this.isColumnLoading = false;
                    });
            }
        },
        selectColumn(index) {
            const newIndex = this.selectedColumnIndex != index ? index : -1;
            this.$emit('on-update-selected-column-index', { index: newIndex, object: this.termColumns[newIndex] ? this.termColumns[newIndex] : null });
        },
        removeTerm(term) {
            const modalTrigger = this.$modalFocusA11y.captureTrigger();
            this.$buefy.modal.open({
                component: TermDeletionDialog,
                props: {
                    message: term.total_children && term.total_children != '0' ?  this.$i18n.get('info_warning_term_with_child') : this.$i18n.get('info_warning_selected_term_delete'),
                    showDescendantsDeleteButton: term.total_children && term.total_children != '0',
                    amountOfTerms: 1,
                    onConfirm: (typeOfDelete) => { 

                        this.deleteTerm({
                            taxonomyId: this.taxonomyId, 
                            termId: term.id, 
                            parent: term.parent,
                            deleteChildTerms: typeOfDelete == 'descendants' || !this.isHierarchical
                        })
                        .then(() => {
                            this.onTermRemovalFinished(term);
                        })
                        .catch((error) => {
                            const data = error.response && error.response.data;
                            if (data && data.error_message)
                                this.$showApiError(error, data.error_message);
                        });
                    }
                },
                trapFocus: true,
                customClass: 'tainacan-modal',
                canCancel: ['escape', 'outside'],
                events: {
                    beforeClose: () => this.$modalFocusA11y.restoreFocus(modalTrigger, this)
                }
            });  
        },
        deleteSelectedTerms() {
            const modalTrigger = this.$modalFocusA11y.captureTrigger();
            this.$buefy.modal.open({
                component: TermDeletionDialog,
                props: {
                    message: this.$i18n.get('info_warning_some_terms_with_child'),
                    showDescendantsDeleteButton: true,
                    amountOfTerms: Number(this.amountOfTermsSelected),
                    onConfirm: (typeOfDelete) => { 
                        
                        this.deleteTerms({
                            taxonomyId: this.taxonomyId, 
                            terms: this.selectedColumnIndex >= 0 ? [] : this.selected.map((aTerm) => aTerm.id),
                            parent: this.selectedColumnIndex >= 0 ? this.termColumns[this.selectedColumnIndex].id : undefined,
                            deleteChildTerms: typeOfDelete === 'descendants' || !this.isHierarchical
                        })
                        .then(() => {
                            this.resetTermsListUI();
                        })
                        .catch((error) => {
                            const data = error.response && error.response.data;
                            if (data && data.error_message)
                                this.$showApiError(error, data.error_message);
                        });
                    }
                },
                trapFocus: true,
                customClass: 'tainacan-modal',
                canCancel: ['escape', 'outside'],
                events: {
                    beforeClose: () => this.$modalFocusA11y.restoreFocus(modalTrigger, this)
                }
            });  
        },
        updateSelectedTermsParent() {
            const modalTrigger = this.$modalFocusA11y.captureTrigger();
            this.$buefy.modal.open({
                component: TermParentSelectionDialog,
                props: {
                    amountOfTerms: Number(this.amountOfTermsSelected),
                    excludeTree: this.selectedColumnIndex >= 0 ? this.termColumns[this.selectedColumnIndex].id : this.selected.map((aTerm) => aTerm.id), 
                    taxonomyId: this.taxonomyId,
                    onConfirm: (selectedParentTerm) => {
                        this.changeTermsParent({
                            taxonomyId: this.taxonomyId,
                            newParentTerm: selectedParentTerm,
                            terms: this.selectedColumnIndex >= 0 ? [] : this.selected.map((aTerm) => aTerm.id),
                            parent: this.selectedColumnIndex >= 0 ? this.termColumns[this.selectedColumnIndex].id : undefined,
                        })
                        .then(() => {
                            this.resetTermsListUI();
                        })
                        .catch((error) => {
                            const data = error.response && error.response.data;
                            if (data && data.error_message)
                                this.$showApiError(error, data.error_message);
                        });
                    }
                },
                trapFocus: true,
                customClass: 'tainacan-modal',
                canCancel: ['escape', 'outside'],
                events: {
                    beforeClose: () => this.$modalFocusA11y.restoreFocus(modalTrigger, this)
                }
            });  
        },
        updateSelectedTerms(selectedTerm) {
            this.$emit('on-update-selected-column-index', { index: -1, object: null });

            let currentSelected = JSON.parse(JSON.stringify(this.selected));
            
            const existingValueIndex = this.selected.findIndex(aSelectedTerm => aSelectedTerm.id == selectedTerm.id);
            
            if (existingValueIndex >= 0)
                currentSelected.splice(existingValueIndex, 1);
            else
                currentSelected.push(selectedTerm);

            this.$emit('on-update-selected-terms', currentSelected);
        },
        onTermRemovalFinished(term) {
            const removedTermParentColumn = this.termColumns.findIndex((aFinderColumn) => aFinderColumn.id == term.parent);
            
            if ( removedTermParentColumn >= 0 ) {
                const removedTermIndex = this.termColumns[removedTermParentColumn].children.findIndex((aTerm) => aTerm.id == term.id);
                
                if ( removedTermIndex >= 0 ) {
                    this.totalRemaining[removedTermParentColumn].remaining = Number(this.totalRemaining[removedTermParentColumn].remaining) - 1;

                    this.termColumns[removedTermParentColumn].children.splice(removedTermIndex, 1);
                    this.termColumns[removedTermParentColumn].total_children = Number(this.termColumns[removedTermParentColumn].total_children) - 1;
                    
                    if ( this.termColumns[removedTermParentColumn - 1] ) {
                        const parentTermIndex = this.termColumns[removedTermParentColumn - 1].children.findIndex((aTerm) => aTerm.id== term.parent);
                        if ( parentTermIndex >= 0)
                            this.termColumns[removedTermParentColumn - 1].children[parentTermIndex].total_children = Number(this.termColumns[removedTermParentColumn].total_children);
                    }
                    
                    if (removedTermParentColumn > 1)
                        this.removeLevelsAfterIndex(removedTermParentColumn - 1);
                    else
                        this.resetTermsListUI();
                }
            }
        },
        onTermEditionModalClose() {
            this.isEditingTerm = false;
            this.$modalFocusA11y.restoreFocus(this._modalTrigger, this);
        },
        restoreTermEditionFocus() {
            this.$modalFocusA11y.restoreFocus(this._modalTrigger, this);
        },
        onTermEditionFinished(term, hasChangedParent, initialParent) {
            const updatedTermParentColumn = this.termColumns.findIndex((aFinderColumn) => aFinderColumn.id == term.parent);
            
            if ( updatedTermParentColumn >= 0 ) {
                const updatedTermIndex = this.termColumns[updatedTermParentColumn].children.findIndex((aTerm) => aTerm.id == term.id);
                
                if ( updatedTermIndex >= 0 ) {
                    this.termColumns[updatedTermParentColumn].children.splice(updatedTermIndex, 1, term);
                    
                    if ( term.total_children > 0 && this.termColumns[updatedTermParentColumn + 1] )
                        this.termColumns[updatedTermParentColumn + 1].name = term.name;

                } else {
                    const immediateFollowingTermNameIndex = this.termColumns[updatedTermParentColumn].children.findIndex((aTerm) => aTerm.name.toLowerCase() > term.name.toLowerCase());
                    if ( immediateFollowingTermNameIndex >= 0 )
                        this.termColumns[updatedTermParentColumn].children.splice(immediateFollowingTermNameIndex, 0, term);
                    else
                        this.termColumns[updatedTermParentColumn].children.push(term);

                    this.termColumns[updatedTermParentColumn].total_children = Number(this.termColumns[updatedTermParentColumn].total_children) + 1;
                    this.totalRemaining[updatedTermParentColumn].remaining = Number(this.totalRemaining[updatedTermParentColumn].remaining) + 1;
                    
                    if ( this.termColumns[updatedTermParentColumn - 1] ) {
                        const parentTermIndex = this.termColumns[updatedTermParentColumn - 1].children.findIndex((aTerm) => aTerm.id== term.parent);
                        if ( parentTermIndex >= 0)
                            this.termColumns[updatedTermParentColumn - 1].children[parentTermIndex].total_children = Number(this.termColumns[updatedTermParentColumn].total_children);
                    }
                }
            }
            
            if ( hasChangedParent ) {
                const previousTermParentColumn = this.termColumns.findIndex((aFinderColumn) => aFinderColumn.id == initialParent);
                
                if ( previousTermParentColumn >= updatedTermParentColumn ) {
                    if ( previousTermParentColumn >= 0 ) {
                        const previousTermIndex = this.termColumns[previousTermParentColumn].children.findIndex((aTerm) => aTerm.id == term.id);
                        
                        if ( previousTermIndex >= 0 ) {
                            this.termColumns[previousTermParentColumn].children.splice(previousTermIndex, 1);
                            this.totalRemaining[previousTermParentColumn].remaining = Number(this.totalRemaining[previousTermParentColumn].remaining) - 1;
                        }
                    }
                    
                    if ( this.termColumns[previousTermParentColumn - 1] ) {
                        
                        const newParentIndex = this.termColumns[previousTermParentColumn - 1].children.findIndex((aTerm) => aTerm.id == term.parent);
                        if ( newParentIndex >= 0 )
                            this.termColumns[previousTermParentColumn - 1].children[newParentIndex].total_children = Number(this.termColumns[previousTermParentColumn - 1].children[newParentIndex].total_children) + 1;

                        const oldParentIndex = this.termColumns[previousTermParentColumn - 1].children.findIndex((aTerm) => aTerm.id == initialParent);
                        if ( oldParentIndex >= 0 )
                            this.termColumns[previousTermParentColumn - 1].children[oldParentIndex].total_children = Number(this.termColumns[previousTermParentColumn - 1].children[oldParentIndex].total_children) - 1;
                    }

                } else {
                    
                    for (let i = 0; i < this.termColumns.length; i++) {
                        if ( this.termColumns[i].id == term.id ) {
                            this.removeLevelsAfterIndex(i);
                            break;
                        }
                    }
                }
            }
        },
        onAddNewChildTerm(parent) {
            let newTerm = {
                taxonomyId: this.taxonomyId,
                name: '',
                description: '',
                parent: parent,
                id: 'new',
                saved: false
            }
            this.onEditTerm(newTerm);
            this.removeLevelsAfterTerm(newTerm);
        },
        multipleInsertion({ parentId, parentName }) {
            const modalTrigger = this.$modalFocusA11y.captureTrigger();
            this.$buefy.modal.open({
                component: TermMultipleInsertionDialog,
                props: {
                    excludeTree: this.selectedColumnIndex >= 0 ? this.termColumns[this.selectedColumnIndex].id : false, 
                    taxonomyId: this.taxonomyId,
                    isHierarchical: this.isHierarchical,
                    initialTermParent: parentId,
                    initialTermParentName: parentName,
                    onConfirm: ({ parent, termNames }) => { 
                        this.multipleTermsInsertion({
                            taxonomyId: this.taxonomyId, 
                            parent: parent,
                            termNames: termNames
                        })
                        .then((createdTerms) => {
                            this.resetTermsListUI(); 

                            this.$buefy.snackbar.open({
                                message: this.$i18n.getWithVariables('info_%s_terms_created', [ createdTerms.length ]),
                                type: 'is-success',
                                position: 'is-bottom-right',
                                pauseOnHover: true,
                                queue: false
                            });
                        })
                        .catch((error) => {
                            const errors = error.response && error.response.data;
                            if (!Array.isArray(errors))
                                return;

                            const detail = errors[0]?.errors?.[0]?.name
                                || errors[0]?.error_message
                                || '';
                            const namedErrors = errors.filter(termError => termError && termError.term_name);

                            let errorMessage = detail;
                            if (namedErrors.length) {
                                const wrongValues = namedErrors.map(termError => termError.term_name).join(', ');
                                errorMessage = (namedErrors.length > 1
                                    ? this.$i18n.getWithVariables('info_terms_creation_failed_due_to_values_%s', [ wrongValues ])
                                    : this.$i18n.getWithVariables('info_terms_creation_failed_due_to_value_%s', [ wrongValues ]))
                                    + (detail ? ' ' + detail : '');
                            }

                            this.$showApiError(error, errorMessage);
                        }); 
                    }
                },
                trapFocus: true,
                customClass: 'tainacan-modal',
                canCancel: ['escape', 'outside'],
                events: {
                    beforeClose: () => this.$modalFocusA11y.restoreFocus(modalTrigger, this)
                }
            });      
        },
        resetTermsListUI() {
            this.$emit('on-update-selected-terms', []);
            this.$emit('on-update-selected-column-index', { index: -1, object: null });
            this.removeLevelsAfterIndex(-1);
        
            this.fetchTerms();
        }
    }
}
</script>

<style lang="scss" scoped>

    .tainacan-show-more {
        width: 100%;
        display: flex;
        justify-content: center;
        box-shadow: none;
        cursor: pointer;
        border: 1px solid var(--tainacan-gray1);
        margin-top: 10px;
        margin-bottom: -0.2em;

        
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

    .tainacan-li-checkbox {
        display: flex;
        justify-content: space-between;
        align-items: stretch;
        margin-inline-start: 0px !important;
        padding: 0 !important;

        :deep(.b-checkbox), :deep(.b-radio) {
            max-width: 100%;
            min-height: 1.875em;
            margin-inline-start: 0.7em;
            margin-bottom: 0px !important;
            height: auto;
            padding-top: 0px;
            padding-bottom: 0px;

            .control-label {
                white-space: normal;
                overflow: visible;
                padding-top: 0.125em;
                padding-bottom: 0.125em;
                word-break: break-word;
            }
            input:disabled+.check {
                cursor: not-allowed;
                opacity: 0.5;
            }
            @media screen and (max-width: 768px) {
                .control-label {
                    padding-top: 0.8125em;
                    padding-bottom: 0.8125em;
                    padding-inline-start: calc(0.875em - 1px);
                    width: 100%;
                    border-bottom: 1px solid var(--tainacan-gray1);
                }
            }

            input:disabled+.check {
                cursor: not-allowed;
                opacity: 0.5;
            }
        }

        button {
            cursor: pointer;
            .tainacan-icon {
                color: var(--tainacan-blue5);
            }
        }

        .actions-container {
            position: absolute;
            display: flex;
            inset-inline-end: -0.5em;
            opacity: 0.0;
            height: 100%;
        }

        &:hover,
        &:focus,
        &:focus-within,
        &:focus-visible {
            background-color: var(--tainacan-gray1);

            &>a:not(.add-link),
            &>button:not(.add-link),
            .actions-container {
                opacity: 1.0;
                background-color: var(--tainacan-gray2);
            }
        }

    }

    .tainacan-hierarchical-list-columns-container {
        background-color: var(--tainacan-background-color);
        border: 1px solid var(--tainacan-gray2);
        border-radius: var(--tainacan-dropdownmenu-border-radius);
        margin-top: 0px;
        display: flex;
        height: auto;
        overflow: auto;
        scroll-snap-type: x mandatory;
        scroll-snap-align: start;
        padding: 0 !important;
        //max-height: 42vh;
        transition: heigth 0.5s ease, min-height 0.5s ease;

        &:focus {
            outline: none;
        }
    }

    .tainacan-hierarchical-list-container {
        position: relative;

        .scroll-back-to-root-button {
            position: absolute;
            top: 0;
            inset-inline-start: 0;
            z-index: 9;
            background-color: var(--tainacan-background-color);
            border: 1px solid var(--tainacan-gray2);
            border-start-start-radius: 0;
            border-end-start-radius: 0;
            border-start-end-radius: 0;
            border-end-end-radius: 4px;
            padding: 0.55rem 0.8rem;
            white-space: nowrap;
            display: block;
            font-weight: bold;
            color: var(--tainacan-label-color);
            font-size: 0.8rem;
        }
    }

    .tainacan-hierarchical-list-column {
        border-inline-end: solid 1px var(--tainacan-gray2);        
        flex-basis: auto;
        flex-grow: 1;
        min-width: 290px;
        margin: 0;
        padding: 0em;
        transition: width 0.2s ease;

        &:only-child {
            max-width: 100%;
            border-inline-end: none;
        }

        &:last-child {
            border-inline-end: none;
        }

        ul {
            max-height: calc(50vh - 20px - 0.7em);
            min-height: inherit;
            overflow-y: auto;
            overflow-x: hidden;
            list-style: none;
            margin: 0;
            padding-inline-start: 0;
            box-shadow: inset 0px 4px 10px -12px #000;
        }
        a:not(.add-link),
        button:not(.add-link) {
            border: none;
            background: transparent;
            font-size: 0.75em;
            white-space: nowrap;
            display: flex;
            align-items: center;
            padding: 8px 0.5rem;
            transition: opacity 0.2s ease;     

            .tainacan-icon {
                font-size: 1.5em;
            }
        }
        button.load-children-button {
            opacity: 0.95;
            border-inline-start: 1px dashed var(--tainacan-gray2);
        }

        .column-header {
            color: var(--tainacan-label-color);
            padding: 0.45em 0.75em;
            margin: 0;
            position: relative;
            border-bottom: 1px solid var(--tainacan-gray2);
            display: flex;
            flex-direction: column;

            .column-name {
                display: flex;
                font-weight: bold;
                flex-wrap: nowrap;
                justify-content: space-between;
                align-items: baseline;
                margin-bottom: 0.5em;
            }

            .add-link {
                font-weight: normal;
                margin: 0 0 auto 0;
                white-space: nowrap;
                font-size: 0.9375em;
                overflow: initial;

                &:not(:last-child) {
                    margin-inline-start: auto;
                    margin-inline-end: 1em;
                }
            }

            .column-subheader {
                display: flex;
                flex-wrap: nowrap;
                justify-content: space-between;

                .checkbox {
                    margin-bottom: 0;
                    margin-top: 0.25;
                    font-size: 1.25em;
                    width: auto;
                }
            }
        }

        &:not(:first-child) .column-header {

            .column-name {
                padding-inline-start: calc(0.75em + 12px);
            }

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
                border-top-width: calc(1em + 1px);
                border-bottom-width: calc(1em + 0px);
                inset-inline-start: -2px;
            }
            &::before {
                top: 0px;
                border-color: transparent transparent transparent var(--tainacan-gray2);
                border-inline-start-width: 12px;
                border-top-width: calc(1em + 1px);
                border-bottom-width: calc(1em + 0px);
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

    .tainacan-li-checkbox--parent-active {
        background-color: var(--tainacan-gray0);
        position: sticky;
        top: 0px;
        bottom: 0px;
        z-index: 1;
        border-bottom: 1px solid var(--tainacan-gray1);
        border-top: 1px solid var(--tainacan-gray1);

        .load-children-button {
            background-color: var(--tainacan-blue1) !important;
        }
    }

    .b-checkbox .control-label {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        width: 100%;
        overflow: visible !important;
        white-space: normal !important;

        .checkbox-name-text {
            line-height: 1.25em;
            padding-right: 3px;
            break-inside: avoid;
        }
    }

    .warning-no-more-terms {
        margin: 1.5rem 0;
        color: var(--tainacan-info-color);
        font-size: 0.75em;
        padding: 0.5em;
        text-align: center;
    }

    @media screen and (max-width: 768px) {

        .tainacan-hierarchical-list-columns-container {
            max-height: calc(100vh - 184px - 56px);
            max-height: calc(100dvh - 184px - 56px);

            .tainacan-hierarchical-list-column,
            .tainacan-hierarchical-list-column ul {
                max-height: 100%;
            }
            .tainacan-hierarchical-list-column {
                max-width: calc(99vw -  var(--tainacan-one-column) - 0.75em - 0.75em - 2px);
                min-width: calc(99vw -  var(--tainacan-one-column) - 0.75em - 0.75em - 24px);
            }
            .tainacan-hierarchical-list-column .column-header+ul {
                max-height: calc(100% - 0.75em - 0.45em - 0.45em - 5px);
            }
            .tainacan-hierarchical-list-column .column-subheader {
                flex-wrap: wrap;
            }
            .tainacan-hierarchical-list-column ul a {
                width: 4.5em;
                border-inline-start: 1px solid var(--tainacan-gray1);
                border-bottom: 1px solid var(--tainacan-gray1);
                display: flex;
                justify-content: center;
                align-items: center;
            }
        }
    }

</style>


 
