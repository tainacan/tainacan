<template>
    <div class="tainacan-repository-level-colors page-container">
        <tainacan-title :is-sticky="true">
            <h1>
                {{ $i18n.get('title_importer_mapping_page') }} 
                <span 
                        v-if="importerName"
                        class="is-italic has-text-weight-semibold">
                    {{ importerName }}
                </span>
            </h1>
        </tainacan-title>

        <b-loading 
                v-model="isLoading" 
                :can-cancel="false" />

        <form 
                v-if="importer != undefined && importer != null" 
                class="tainacan-form tainacan-importer-mapping-form"
                label-width="120px">
            <p>{{ $i18n.get('info_metadata_mapping_helper') }}</p>
            <br>

            <b-loading 
                    v-model="isLoadingSourceInfo"
                    :is-full-page="false" 
                    :can-cancel="false" />
            
            <!-- Metadata Mapping -->
            <div 
                    v-if="importerSourceInfo != undefined && 
                        importerSourceInfo != null &&
                        !isLoading">
                <div class="mapping-control">
                    <a
                            v-if="importerSourceInfo.source_metadata && importerSourceInfo.source_metadata.length > 0"
                            style="margin-left: 2rem; font-size: 0.875em;"
                            class="is-inline is-pulled-right add-link has-text-secondary"
                            role="button"
                            tabindex="0"
                            @click="createAllMetadata()"
                            @keydown.enter.prevent="createAllMetadata()"
                            @keydown.space.prevent="createAllMetadata()">
                        <span 
                                aria-hidden="true"
                                class="icon">
                            <i class="tainacan-icon tainacan-icon-approvedcircle" />
                        </span>
                        {{ $i18n.get('label_set_all_create_metadata') }}
                    </a>
                    <a
                            v-if="collectionId != null && collectionId != undefined && importerSourceInfo.source_metadata &&importerSourceInfo.source_metadata.length > 0 && collection && collection.current_user_can_edit_metadata"
                            style="font-size: 0.875em;"
                            class="is-inline is-pulled-right add-link has-text-secondary"
                            role="button"
                            tabindex="0"
                            @click="createNewMetadatum()"
                            @keydown.enter.prevent="createNewMetadatum()"
                            @keydown.space.prevent="createNewMetadatum()">
                        <span 
                                aria-hidden="true"
                                class="icon">
                            <i class="tainacan-icon tainacan-icon-add" />
                        </span>
                        {{ $i18n.get('label_add_more_metadata') }}
                    </a>
                </div>
                <div 
                        v-if="importerSourceInfo.source_metadata.length > 0 || (importerSourceInfo.source_special_fields && importerSourceInfo.source_special_fields.length > 0)"
                        class="mapping-header">
                    <p>
                        {{ $i18n.get('label_from_source_collection') }}
                        <template v-if="importerSourceInfo.source_file_name">
                            <br><em>{{ importerSourceInfo.source_file_name }}</em>
                        </template>
                    </p>
                    <hr>
                    <span 
                            aria-hidden="true"
                            class="icon">
                        <i class="tainacan-icon tainacan-icon-pointer tainacan-icon-1-25em" />
                    </span>
                    <hr>
                    <p style="text-align: end;">
                        {{ $i18n.get('label_to_target_collection') }}
                        <template v-if="collection && collection.name">
                            <br><em>{{ collection.name }}</em>
                        </template>
                    </p>
                </div>

                <div
                        v-for="(sourceMetadatum, index) of importerSourceInfo.source_metadata"
                        :key="index"
                        class="source-metadatum"
                        :class="{ 'has-children': typeof sourceMetadatum == 'object' && Object.entries(sourceMetadatum)[0] }">
                    <template v-if="typeof sourceMetadatum == 'string'">
                        <p>{{ sourceMetadatum }}</p>
                        <b-select
                                v-if="collectionMetadata != undefined &&
                                    collectionMetadata.length > 0 &&
                                    !isFetchingCollectionMetadata"
                                :model-value="checkCurrentSelectedCollectionMetadatum(sourceMetadatum)"
                                :placeholder="$i18n.get('label_select_metadatum')"
                                @update:model-value="onSelectCollectionMetadata($event, sourceMetadatum)">
                            <option :value="null">
                                {{ $i18n.get('label_select_metadatum') }}
                            </option>
                            <option
                                    v-if="collection && collection.current_user_can_edit_metadata"
                                    :value="'create_metadata' + index">
                                {{ $i18n.get('label_create_metadatum') }}
                            </option>
                            <option
                                    v-if="collection && collection.current_user_can_edit_metadata"
                                    :value="'create_repository_metadata' + index">
                                {{ $i18n.get('label_create_repository_metadata') }}
                            </option>
                            <option
                                    v-for="(collectionMetadatum, metadatumIndex) of collectionNonChildMetadata"
                                    :key="metadatumIndex"
                                    :value="collectionMetadatum.id"
                                    :disabled="checkIfMetadatumIsAvailable(collectionMetadatum.id) || ( checkIfMetadatumIsCompound(collectionMetadatum) && sourceMetadatum.indexOf('compound|(') < 0 )">
                                {{ collectionMetadatum.name }} ({{ collectionMetadatum.metadata_type_object.name }}) {{ (collectionMetadatum.collection_id != collectionId) ? $i18n.get('label_inherited') : '' }}
                            </option>
                        </b-select>
                    </template>
                    <template v-else-if="typeof sourceMetadatum == 'object' && Object.entries(sourceMetadatum)[0]">
                        <p>{{ Object.entries(sourceMetadatum)[0][0] }}</p>
                        <b-select
                                v-if="collectionMetadata != undefined &&
                                    collectionMetadata.length > 0 &&
                                    !isFetchingCollectionMetadata"
                                :model-value="checkCurrentSelectedCollectionMetadatum(Object.entries(sourceMetadatum)[0][0], true)"
                                :placeholder="$i18n.get('label_select_metadatum')"
                                @update:model-value="onSelectCollectionMetadata($event, Object.entries(sourceMetadatum)[0][0], true, Object.entries(sourceMetadatum)[0][1])">
                            <option :value="null">
                                {{ $i18n.get('label_select_metadatum') }}
                            </option>
                            <option
                                    v-if="collection && collection.current_user_can_edit_metadata"
                                    :value="'create_metadata' + index">
                                {{ $i18n.get('label_create_metadatum') }}
                            </option>
                            <option
                                    v-for="(collectionMetadatum, metadatumIndex) of collectionNonChildMetadata"
                                    :key="metadatumIndex"
                                    :value="collectionMetadatum.id"
                                    :disabled="!checkIfMetadatumIsCompound(collectionMetadatum) || checkIfMetadatumIsAvailable(collectionMetadatum.id) || typeof sourceMetadatum != 'object' || !Object.entries(sourceMetadatum)[0]">
                                {{ collectionMetadatum.name }} ({{ collectionMetadatum.metadata_type_object.name }}) {{ (collectionMetadatum.collection_id != collectionId) ? $i18n.get('label_inherited') : '' }}
                            </option>
                        </b-select>
                        <div 
                                :class="{ 'disabled-child-source-metadatum': [undefined, null, false, 'create_metadata' + index].includes(checkCurrentSelectedCollectionMetadatum(Object.entries(sourceMetadatum)[0][0], true)) }"
                                class="child-source-metadatum">
                            <div
                                    v-for="(childSourceMetadatum, childIndex) of Object.entries(sourceMetadatum)[0][1]"
                                    :key="childIndex"
                                    class="source-metadatum">
                                <p>{{ childSourceMetadatum }}</p>
                                <b-select
                                        v-if="collectionMetadata != undefined &&
                                            collectionMetadata.length > 0 &&
                                            !isFetchingCollectionMetadata"
                                        :disabled="[undefined, null, false, 'create_metadata' + index].includes(checkCurrentSelectedCollectionMetadatum(Object.entries(sourceMetadatum)[0][0], true))"
                                        :model-value="checkCurrentSelectedCollectionChildMetadatum(childSourceMetadatum, checkCurrentSelectedCollectionMetadatum(Object.entries(sourceMetadatum)[0][0], true))"
                                        :placeholder="$i18n.get('label_select_metadatum')"
                                        @update:model-value="onSelectCollectionChildMetadata($event, childSourceMetadatum, checkCurrentSelectedCollectionMetadatum(Object.entries(sourceMetadatum)[0][0], true), Object.entries(sourceMetadatum)[0][0])">
                                    <option :value="null">
                                        {{ $i18n.get('label_select_metadatum') }}
                                    </option>
                                    <option
                                            v-for="(collectionMetadatum, metadatumIndex) of getChildOfSelectedCompoundMetadata(sourceMetadatum)"
                                            :key="metadatumIndex"
                                            :value="collectionMetadatum.id"
                                            :disabled="checkIfChildMetadatumIsAvailable(collectionMetadatum.id, checkCurrentSelectedCollectionMetadatum(Object.entries(sourceMetadatum)[0][0], true), Object.entries(sourceMetadatum)[0][0])">
                                        {{ collectionMetadatum.name }} ({{ collectionMetadatum.metadata_type_object.name }}) {{ (collectionMetadatum.collection_id != collectionId) ? $i18n.get('label_inherited') : '' }}
                                    </option>
                                </b-select>
                            </div>
                        </div>
                    </template>
                    <p v-if="collectionMetadata == undefined || collectionMetadata.length <= 0">
                        {{ $i18n.get('info_select_collection_to_list_metadata') }}
                    </p>
                </div>
                <template v-if="importerSourceInfo.source_special_fields">
                    <div
                            v-for="(specialField, specialFieldIndex) of importerSourceInfo.source_special_fields"
                            :key="specialFieldIndex"
                            class="source-metadatum">
                        <p style="font-style: italic">
                            {{ specialField }}
                        </p>
                        <p>{{ $i18n.get('info_special_fields_mapped_default') }}</p>
                    </div>
                </template>                
                <p v-if="importerSourceInfo.source_metadata.length <= 0">
                    {{ $i18n.get('info_no_metadata_source_file') }}<br>
                </p>
                
                <p v-if="(!importerSourceInfo.source_special_fields || importerSourceInfo.source_special_fields.length <= 0)">
                    {{ $i18n.get('info_no_special_fields_available') }}<br>
                </p>
                
            </div>
            <div 
                    v-if="importerSourceInfo == undefined || 
                        importerSourceInfo == null">
                <p>{{ $i18n.get('info_upload_a_source_to_see_metadata') }}</p>
            </div>

            <!-- Form submit -------------------------------- --> 
            <div class="field is-grouped form-submit">
                <div class="control">
                    <button
                            id="button-cancel-importer-mapping"
                            class="button is-outlined"
                            type="button"
                            @click="cancelBack">{{ $i18n.get('cancel') }}</button>
                </div>
                <span class="help is-danger">
                    {{ formErrorMessage }}
                </span>
                <div class="control">
                    <button
                            id="button-submit-importer-mapping"
                            :disabled="!canRunImporter"
                            :class="{ 'is-loading': isLoadingRun, 'is-success': !isLoadingRun }"
                            class="button"
                            @click.prevent="onRunImporter">{{ $i18n.get('run') }}</button>
                </div>
            </div>
        </form>

        <b-modal 
                v-if="selectedMetadatumType == undefined && !isEditingMetadatum"
                v-model="isNewMetadatumModalActive"
                trap-focus
                aria-modal
                aria-role="dialog"
                width="420px"
                :can-cancel="['escape', 'outside']"
                custom-class="tainacan-modal"
                @close="onMetadatumEditionCanceled()">
            <div 
                    autofocus="true"
                    tabindex="-1"
                    role="dialog"
                    aria-modal>
                <b-loading 
                        v-model="isLoadingMetadatumTypes" 
                        :is-full-page="false" />
                <div 
                        
                        class="tainacan-modal-content">
                    <div class="tainacan-modal-title tainacan-page-title tainacan-page-title--sticky">
                        <h2>{{ $i18n.get('instruction_select_metadatum_type') }}</h2>
                    </div>
                    <section class="tainacan-form">
                        <div 
                                role="listbox"
                                class="metadata-types-container">
                            <button
                                    v-for="(metadatumType, index) of metadatumTypes"
                                    :key="index"
                                    role="option"
                                    class="metadata-type"
                                    @click="onSelectMetadatumType(metadatumType)"
                                    @keydown.enter.prevent="onSelectMetadatumType(metadatumType)"
                                    @keydown.space.prevent="onSelectMetadatumType(metadatumType)">
                                <h4>{{ metadatumType.name }}</h4>
                            </button>
                        </div>
                        <div class="field is-grouped form-submit">
                            <div class="control">
                                <button
                                        id="button-cancel-importer-edition"
                                        class="button is-outlined"
                                        type="button"
                                        @click="onMetadatumEditionCanceled(); isNewMetadatumModalActive = false">
                                    {{ $i18n.get('cancel') }}</button>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </b-modal>

        <b-modal 
                v-if="selectedMetadatumType && isEditingMetadatum"
                v-model="isNewMetadatumModalActive"
                trap-focus
                aria-modal
                aria-role="dialog"
                width="860px"
                :can-cancel="['escape', 'outside']"
                custom-class="tainacan-modal"
                @close="onMetadatumEditionCanceled()">
            <metadatum-edition-form
                    :collection-id="collectionId"
                    :is-repository-level="false"
                    :index="0"
                    :original-metadatum="metadatum"
                    :is-inside-importer-flow="true"
                    @on-edition-finished="onMetadatumEditionFinished()"
                    @on-edition-canceled="onMetadatumEditionCanceled()" />
        </b-modal>

        <!-- Prompt to show title -->
        <b-modal 
                v-if="importerSourceInfo"
                v-model="showTitlePromptModal"
                :can-cancel="false"
                :width="820"
                scroll="keep"
                trap-focus
                autofocus
                role="dialog"
                tabindex="-1"
                aria-modal
                custom-class="tainacan-modal"
                @close="onTitlePromptModalClose()">
            <form class="tainacan-modal-content tainacan-form">
                <div class="tainacan-modal-title tainacan-page-title">
                    <h2>{{ $i18n.get('instruction_select_title_mapping') }}</h2>
                </div>
                <div class="columns">
                    <div class="column">
                        <p style="margin: 12px 0px 24px 0px">
                            {{ $i18n.get('info_title_mapping') }}
                        </p>
                        <b-field>
                            <b-select
                                    v-model="selectedTitle"
                                    expanded
                                    :placeholder="$i18n.get('label_select_metadatum')">
                                <option
                                        v-for="(sourceMetadatum, index) of importerSourceInfo.source_metadata"
                                        :key="index"
                                        :value="index">
                                    {{ sourceMetadatum }}
                                </option>
                            </b-select>
                        </b-field>
                    </div>
                    <div 
                            style="text-align: right"
                            class="column">
                        <div 
                                v-for="item in 4"
                                :key="item"
                                class="item-demo">
                            <p>{{ selectedTitle == '' || selectedTitle == undefined ? $i18n.get('label_title') : importerSourceInfo.source_metadata[selectedTitle] }}</p>
                            <div />
                        </div>
                    </div>   
                </div>
                <div 
                        style="margin-top: -24px"
                        class="field is-grouped form-submit">
                    <div class="control">
                        <button 
                                class="button is-outlined" 
                                type="button"
                                @click="selectedTitle = ''; showTitlePromptModal = false; onTitlePromptModalClose();">
                            {{ $i18n.get('cancel') }}
                        </button>
                    </div>
                    <div 
                            style="margin-left: auto"
                            class="control">
                        <button 
                                class="button is-secondary" 
                                type="button"
                                @click="selectedTitle = ''; showTitlePromptModal = false; onRunImporter(true)">
                            {{ $i18n.get('skip') }}
                        </button>
                    </div>
                    <div class="control">
                        <button 
                                type="submit"
                                class="button is-success"
                                :disabled="selectedTitle === '' || selectedTitle == undefined"
                                @click="onConfirmTitleSelection">
                            {{ $i18n.get('apply') }}
                        </button>
                    </div>
                </div>
            </form>
        </b-modal>
    </div>
</template>

<script>
import { mapActions, mapGetters } from 'vuex';
import MetadatumEditionForm from './../edition/metadatum-edition-form.vue';
export default {
    name: 'ImporterEditionForm',
    components: {
        MetadatumEditionForm
    },
    data(){
        return {
            importerId: Number,
            importer: null,
            isLoading: false,
            isLoadingSourceInfo: false,
            isFetchingCollectionMetadata: false,
            mappingLoaded: false,
            isLoadingRun: false,
            mappedCollection: {
                'id': Number,
                'mapping': {},
                'total_items': Number
            },
            importerType: '',
            importerName: '',
            collection: undefined,
            importerSourceInfo: null,
            collections: [],
            collectionMetadata: [],
            collectionId: undefined,
            isNewMetadatumModalActive: false,
            isLoadingMetadatumTypes: false,
            selectedMetadatumType: undefined,
            isEditingMetadatum: false,
            metadatum: {},
            backgroundProcess: undefined,
            metadataSearchCancel: undefined,
            showTitlePromptModal: false,
            selectedTitle: undefined,
            formErrorMessage: '',
        }
    },
    computed: {
        ...mapGetters('metadata', {
            'metadatumTypes': 'getMetadatumTypes'
        }),
        collectionNonChildMetadata() {
            return Array.isArray(this.collectionMetadata) ? this.collectionMetadata.filter((metadatum) => !this.checkIfMetadatumIsChild(metadatum)) : [];
        },
        canRunImporter() {
            return this.sessionId != undefined
                && this.importer != undefined
                && this.importerSourceInfo != null
                && this.mappingLoaded
                && !this.isLoadingSourceInfo
                && !this.isFetchingCollectionMetadata;
        }
    },
    created() {
        this.importerType = this.$route.params.importerSlug;
        this.sessionId = this.$route.params.sessionId;
        this.collectionId = this.$route.params.collectionId;
        this.mappedCollection['id'] = this.collectionId;

        // Set importer's name
        this.fetchAvailableImporters().then((importerTypes) => {
           if (importerTypes[this.importerType]) 
            this.importerName = importerTypes[this.importerType].name;
            this.$routerHelper.appendToPageTitle(this.importerName);
            wp.hooks.doAction(
                'tainacan_navigation_path_updated', 
                { 
                    currentRoute: this.$route,
                    adminOptions: this.$adminOptions,
                    parentEntity: {
                        rootLink: 'importers',
                        name: this.importerName,
                        defaultLink: `importers/${this.importerType}/edit`,
                        label: this.$i18n.get('importers')
                    }
                }
            );
        }).catch(() => {});

        this.loadImporter();

        this.fetchCollectionBasics({ collectionId: this.collectionId, isContextEdit: true })
            .then((collection) => {
                this.collection = collection;
            });
    },
    beforeUnmount() {
        // Cancels previous Request
        if (this.metadataSearchCancel != undefined)
            this.metadataSearchCancel.cancel('Metadata search Canceled.');
    },
    methods: {
        ...mapActions('importer', [
            'fetchAvailableImporters',
            'fetchImporter',
            'sendImporter',
            'updateImporter',
            'updateImporterFile',
            'updateImporterURL',
            'updateImporterOptions',
            'fetchImporterSourceInfo',
            'updateImporterCollection',
            'runImporter',
            'fetchMappingImporter'
        ]),
        ...mapActions('bgprocess', [
            'fetchProcess'
        ]),
        ...mapActions('metadata', [
            'fetchMetadata',
            'fetchMetadatumTypes',
            'sendMetadatum'
        ]),
        ...mapActions('collection', [
            'fetchCollectionBasics'
        ]),
        applyApiFormError(error) {
            const data = error && error.response && error.response.data;
            const message = data && typeof data.error_message === 'string' ? data.error_message : '';
            if (message)
                this.$claimApiError(error);
            this.formErrorMessage = message;
        },
        loadImporter() {
            
            // Puts loading on Draft Importer creation
            this.isLoading = true;
            this.formErrorMessage = '';

            // Creates draft Importer
            this.fetchImporter(this.sessionId)
                .then(res => {

                    this.sessionId = res.id;
                    this.importer = JSON.parse(JSON.stringify(res));

                    this.isLoading = false;
                    this.isLoadingSourceInfo = true;
                    this.formErrorMessage = '';

                    this.fetchImporterSourceInfo(this.sessionId)
                        .then(importerSourceInfo => {    
                            this.importerSourceInfo = importerSourceInfo;
                            this.mappedCollection['total_items'] = this.importerSourceInfo.source_total_items;
                            
                            this.isLoadingSourceInfo = false;
                            this.loadMetadata();
                        })
                        .catch((error) => {
                            this.isLoadingSourceInfo = false;
                            this.applyApiFormError(error);
                        });
                    
                })
                .catch(error => {
                    this.isLoading = false;
                    this.$console.error(error);
                });
        },
        loadMetadata() {
            // Generates options for metadata listing
            this.isFetchingCollectionMetadata = true;

            // Cancels previous Request
            if (this.metadataSearchCancel != undefined)
                this.metadataSearchCancel.cancel('Metadata search Canceled.');

            this.fetchMetadata({
                collectionId: this.collectionId, 
                isRepositoryLevel: false, 
                isContextEdit: false,
                parent: 'any' 
            }).then((resp) => {
                
                this.formErrorMessage = '';

                resp.request
                    .then((metadata) => {
                        this.collectionMetadata = JSON.parse(JSON.stringify(metadata));
                        
                        this.isFetchingCollectionMetadata = false;

                        this.fetchMappingImporter({ collection: this.collectionId, sessionId: this.sessionId })
                            .then(res => {
                                if (res)
                                    this.mappedCollection['mapping'] = res;
                                this.mappingLoaded = true;
                            })
                            .catch((error) => {
                                this.applyApiFormError(error);
                            });
                    })
                    .catch((error) => {
                        this.$console.error(error);
                        this.applyApiFormError(error);
                        this.isFetchingCollectionMetadata = false;
                    });
                    
                    // Search Request Token for cancelling
                    this.metadataSearchCancel = resp.source;
                })
                .catch(() => this.isFetchingCollectionMetadata = false);   
        },
        cancelBack(){
            this.$router.go(-2);
        },
        checkIfMetadatumIsAvailable(metadatumId) {
            if ( this.mappedCollection['mapping'][metadatumId] != undefined &&
                this.importerSourceInfo != undefined &&
                this.importerSourceInfo != null){
                let val = this.mappedCollection['mapping'][metadatumId];
                const { source_metadata } = this.importerSourceInfo;

                if (source_metadata && source_metadata.indexOf(val) >= 0)
                    return true;
            }

            return false;
        },
        checkIfChildMetadatumIsAvailable(metadatumId, parentId, parentSource) {
            if (this.mappedCollection['mapping'][parentId] && 
                this.mappedCollection['mapping'][parentId][parentSource] &&
                this.mappedCollection['mapping'][parentId][parentSource][metadatumId] &&
                this.importerSourceInfo != undefined &&
                this.importerSourceInfo != null)
                    return true;
            else
                return false;
        },
        checkIfMetadatumIsCompound(metadatum) {
            return metadatum.metadata_type_object && metadatum.metadata_type_object.component && metadatum.metadata_type_object.component == 'tainacan-compound';
        },
        checkCurrentSelectedCollectionMetadatum(sourceMetadatum, isCompound) {
            for (let key in this.mappedCollection['mapping']) {
                if (this.mappedCollection['mapping'][key] == sourceMetadatum)
                    return key;
                if (isCompound && Object.keys(this.mappedCollection['mapping'][key]) && Object.keys(this.mappedCollection['mapping'][key])[0] && Object.keys(this.mappedCollection['mapping'][key])[0] == sourceMetadatum)
                    return key;
            }
            return undefined;
        },
        checkCurrentSelectedCollectionChildMetadatum(sourceMetadatum, parent) {
            
            if (this.mappedCollection['mapping'][parent] && Object.values(this.mappedCollection['mapping'][parent]) && Object.values(this.mappedCollection['mapping'][parent])[0]) {
                let parentMappings = Object.values(this.mappedCollection['mapping'][parent])[0]
                for (let key in parentMappings) {
                    if (parentMappings[key] == sourceMetadatum)
                        return key;
                }
                return undefined;
            }
            return undefined;
        },
        checkIfMetadatumIsChild(metadatum) {
            return metadatum.parent && metadatum.parent > 0;
        },
        getChildOfSelectedCompoundMetadata(sourceMetadatum) {
            return this.collectionMetadata.filter((metadatum) => metadatum.parent == this.checkCurrentSelectedCollectionMetadatum(Object.entries(sourceMetadatum)[0][0], true));
        },
        headerName(value) {
            if (typeof value === 'string')
                return value;

            if (value && typeof value === 'object') {
                const keys = Object.keys(value);
                return keys.length ? keys[0] : undefined;
            }

            return undefined;
        },
        // A saved match counts only when its column is listed on this screen.
        // A loaded empty list means the file has no regular columns.
        mappingValueIsOnScreen(mappingValue) {
            const sourceMetadata = this.importerSourceInfo && this.importerSourceInfo.source_metadata;
            const header = this.headerName(mappingValue);
            if (header === undefined || header === '' || !Array.isArray(sourceMetadata))
                return false;

            return sourceMetadata.some((source) => this.headerName(source) === header);
        },
        // Columns from an earlier file stay in the collection meta. This run
        // sends only the columns on screen. Before source info loads there is
        // no list to compare, so the saved map is left unchanged.
        mappingForCurrentSource() {
            const mapping = this.mappedCollection && this.mappedCollection.mapping;
            const sourceMetadata = this.importerSourceInfo && this.importerSourceInfo.source_metadata;
            if (!mapping || typeof mapping !== 'object')
                return {};

            if (!Array.isArray(sourceMetadata))
                return Object.assign({}, mapping);

            const filtered = {};
            Object.keys(mapping).forEach((key) => {
                if (this.mappingValueIsOnScreen(mapping[key]))
                    filtered[key] = mapping[key];
            });
            return filtered;
        },
        // A title saved against a header this file does not have still opens
        // the prompt. Skipping it omits that header from this run. A file with
        // no regular columns lists nothing, so a saved title still prompts.
        coreTitleNeedsPrompt() {
            const mapping = this.mappedCollection && this.mappedCollection.mapping;
            const sourceMetadata = this.importerSourceInfo && this.importerSourceInfo.source_metadata;
            if (!Array.isArray(this.collectionMetadata) || !mapping || typeof mapping !== 'object')
                return false;

            const coreTitle = this.collectionMetadata.find((metadatum) => metadatum && metadatum.metadata_type === 'Tainacan\\Metadata_Types\\Core_Title');
            if (!coreTitle)
                return false;

            if (!Array.isArray(sourceMetadata))
                return !mapping[coreTitle.id];

            return !this.mappingValueIsOnScreen(mapping[coreTitle.id]);
        },
        onRunImporter(skipTitleCheck) {
            if (skipTitleCheck !== true && this.coreTitleNeedsPrompt()) {
                this._titlePromptModalTrigger = this.$modalFocusA11y.captureTrigger();
                this.showTitlePromptModal = true;
                return;
            }

            this.isLoadingRun = true;
            this.formErrorMessage = '';

            const collection = Object.assign({}, this.mappedCollection, {
                mapping: this.mappingForCurrentSource()
            });

            this.updateImporterCollection({ sessionId: this.sessionId, collection: collection })
                .then(updatedImporter => {    
                    this.importer = updatedImporter;
                    this.finishRunImporter();
                })
                .catch((error) => {
                    this.isLoadingRun = false;
                    this.applyApiFormError(error);
                });

        },
        finishRunImporter() {
            this.formErrorMessage = '';

            this.runImporter(this.sessionId)
                .then(backgroundProcess => {
                    this.backgroundProcess = backgroundProcess;
                    this.isLoadingRun = false;
                    this.$router.push(this.$routerHelper.getProcessesPath());
                })
                .catch((error) => {
                    this.isLoadingRun = false;
                    this.applyApiFormError(error);
                });
        },
        onSelectCollectionChildMetadata(selectedMetadatum, sourceMetadatum, parentId, parentSource) {

            this.formErrorMessage = '';
            
            if (this.mappedCollection['mapping'][parentId] && this.mappedCollection['mapping'][parentId] && this.mappedCollection['mapping'][parentId][parentSource]) {
                let parentMappings = Array.isArray(this.mappedCollection['mapping'][parentId][parentSource]) ? {} : this.mappedCollection['mapping'][parentId][parentSource];

                let removedKey = '';
                for (let key in parentMappings) {
                    if (parentMappings[key] == sourceMetadatum)
                        removedKey = key;
                }
                if (removedKey != '')
                    delete parentMappings[removedKey];
                
                if (selectedMetadatum)
                    parentMappings[selectedMetadatum] = sourceMetadatum;

                this.mappedCollection['mapping'][parentId][parentSource] = parentMappings;
                    // Necessary for causing reactivity to re-check if metadata remains available
                this.collectionMetadata.push("");
                this.collectionMetadata.pop();
            }
        },
        onSelectCollectionMetadata(selectedMetadatum, sourceMetadatum, isCompound, childSourceMetadata) {

            this.formErrorMessage = '';

            let removedKey = '';
            for (let key in this.mappedCollection['mapping']) {
                if (this.mappedCollection['mapping'][key] == sourceMetadatum)
                    removedKey = key;
                if (isCompound && Object.keys(this.mappedCollection['mapping'][key]) && Object.keys(this.mappedCollection['mapping'][key])[0] && Object.keys(this.mappedCollection['mapping'][key])[0] == sourceMetadatum)
                    removedKey = key;
            }

            if (removedKey != '')
                delete this.mappedCollection['mapping'][removedKey];

            // Empty placeholder ("Select a metadatum") must leave the column unmapped.
            if (selectedMetadatum) {
                let mappingValue;
                if (isCompound) {
                    mappingValue = {} 
                    mappingValue[sourceMetadatum] = childSourceMetadata;
                    
                } else {
                    mappingValue = sourceMetadatum;
                }
                this.mappedCollection['mapping'][selectedMetadatum] = mappingValue;
            }

            // Necessary for causing reactivity to re-check if metadata remains available
            this.collectionMetadata.push("");
            this.collectionMetadata.pop();
        },
        onSelectMetadatumType(newMetadatum) {
            
            this.formErrorMessage = '';

            this.sendMetadatum({
                collectionId: this.collectionId, 
                name: newMetadatum.name,
                metadatumType: newMetadatum.className, 
                status: 'auto-draft', 
                isRepositoryLevel: false, 
                newIndex: 0
            })
            .then((metadatum) => {
                this.selectedMetadatumType = newMetadatum.className;
                this.metadatum = metadatum;
                this.isEditingMetadatum = true;
            })
            .catch((error) => {
                this.$console.error(error);
            });
        },
        createNewMetadatum() {
            this._newMetadatumModalTrigger = this.$modalFocusA11y.captureTrigger();
            this.fetchMetadatumTypes()
                .then(() => {
                    this.isLoadingMetadatumTypes = false;
                    this.isNewMetadatumModalActive = true;
                })
                .catch(() => {
                    this.isLoadingMetadatumTypes = false;
                });
        },
        onMetadatumEditionFinished() {
            // Reset variables for metadatum creation
            delete this.metadatum;
            this.isEditingMetadatum = false;
            this.isNewMetadatumModalActive = false;
            this.selectedMetadatumType = undefined;
            
             // Updates options for metadata listing
            this.isFetchingCollectionMetadata = true;

            // Cancels previous Request
            if (this.metadataSearchCancel != undefined)
                this.metadataSearchCancel.cancel('Metadata search Canceled.');

             this.fetchMetadata({
                collectionId: this.collectionId, 
                isRepositoryLevel: false, 
                isContextEdit: false,
                parent: 'any' 
            }).then((resp) => {
                resp.request
                    .then((metadata) => {
                        this.collectionMetadata = JSON.parse(JSON.stringify(metadata));
                        this.isFetchingCollectionMetadata = false;
                    })
                    .catch((error) => {
                        this.$console.error(error);
                        this.isFetchingCollectionMetadata = false;
                    }); 
                    // Search Request Token for cancelling
                    this.metadataSearchCancel = resp.source;
                })
                .catch(() => this.isFetchingCollectionMetadata = false);   
        },
        onMetadatumEditionCanceled() {
            // Reset variables for metadatum creation
            if (this.metadatum)
                delete this.metadatum;
            this.isEditingMetadatum = false;
            this.isNewMetadatumModalActive = false;
            this.selectedMetadatumType = undefined;
            this.$modalFocusA11y.restoreFocus(this._newMetadatumModalTrigger, this);
        },
        onTitlePromptModalClose() {
            this.$modalFocusA11y.restoreFocus(this._titlePromptModalTrigger, this);
        },
        onConfirmTitleSelection(event) {
            event.preventDefault();
            let coreTitleIndex = this.collectionMetadata.findIndex((metadatum) => metadatum.metadata_type == 'Tainacan\\Metadata_Types\\Core_Title');
            if (coreTitleIndex >= 0)
                this.onSelectCollectionMetadata(this.collectionMetadata[coreTitleIndex].id, this.importerSourceInfo.source_metadata[this.selectedTitle])
            
            this.showTitlePromptModal = false;
            this.onRunImporter();
        },
        createAllMetadata() {
            this.mappedCollection['mapping'] = {};
            this.importerSourceInfo.source_metadata.forEach((metadatum, index) => {
                this.mappedCollection['mapping']['create_metadata'+ index] = metadatum;
            });
        }
    }
}
</script>

<style lang="scss" scoped>

    .field {
        position: relative;
    }

    .tainacan-importer-mapping-form {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 247px;
        padding-top: var(--tainacan-container-padding);

        .form-submit {
            margin-top: 24px;
            position: sticky !important;
            bottom: 0;
            background: var(--tainacan-background-color, white);
            z-index: 9;
            padding: 12px;
            border-top: 1px solid  var(--tainacan-gray3);
            box-shadow: 0 -5px 12px -14px var(--tainacan-gray5);
        }

        .section-label {
            font-size: 1em !important;
            font-weight: 500 !important;
            color: var(--tainacan-blue5) !important;
            line-height: 1.2em;
        }
    }

    .source-metadatum {
        padding: 2px 0;
        min-height: 35px;
        width: calc(100% - 32px);
        margin: 3px 16px 6px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
        
        &::before {
            display: block;
            content: '';
            position: absolute;
            height: 1px;
            width: 100%;
            background-color: var(--tainacan-gray2);
            z-index: 0;
        }
        &>p {
            font-weight: normal;
            transition: font-weight 0.1s ease;
            padding-right: 6px;
            overflow: hidden;
            word-wrap: break-word;
            background-color: var(--tainacan-background-color, white);
            z-index: 1;
        }
        .control {
            max-width: 60%;
        }
        &:hover {
            &>.control {
                --tainacan-input-border-color: var(--tainacan-gray4);
            }
            &::before {
                background-color: var(--tainacan-gray4);
            }
            &>p {
                font-weight: bold;
            }
        }

        &.has-children {
            flex-wrap: wrap;

            &::before {
                top: 1rem;
            }
        }
    }

    .child-source-metadatum {
        flex-basis: 100%;
        border-inline-start: 1px solid var(--tainacan-gray2);
        padding-inline-start: 1em;
        opacity: 1;
        transition: border-inline-start 0.2s ease, opacity 0.2s ease;

        .source-metadatum {
            border-bottom: none;
            margin-bottom: 0;
            margin-top: 2px;
            padding-top: 8px;
            padding-bottom: 0px;
        }

        &.disabled-child-source-metadatum {
            border-inline-start: 1px solid var(--tainacan-gray1);
            opacity: 0.70;
        }
    }

    .is-inline .control{
        display: inline;
    }
    .drop-inner {
        padding: 1em 3em;
    }

    .mapping-control {
        background-color: var(--tainacan-background-color, white);
        position: sticky;
        top: -34px;
        z-index: 9;
        height: 2.5rem;
        padding-top: 12px;
    }
    .mapping-header {
        background-color: var(--tainacan-background-color, white);
        position: sticky;
        top: 0;
        z-index: 9;
        width: 100%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: var(--tainacan-info-color);
        font-size: 0.875em;
        font-weight: bold;
        margin: 0 0 12px 0;
        border-bottom: 1px solid var(--tainacan-gray3);
        box-shadow: 0 5px 12px -14px var(--tainacan-gray5);

        p {
            white-space: nowrap;
        }
        hr {
            width: 100%;
            margin-left: 12px;
            margin-right: 12px;
            height: 1px;
            background: linear-gradient(90deg, #f2f2f2 ,#dbdbdb, #f2f2f2);
        }

        @media screen and (max-width: 768px) {
            p {
                white-space: normal;
            }
            hr {
                display: none;
            }
        }
    }

    .tainacan-modal .animation-content {
        width: 100%;
        z-index: 99999;

        #metadatumEditForm {
            background-color: var(--tainacan-background-color);
        }
    }

    .metadata-types-container {

        .metadata-type {
            border: none;
            box-shadow: none;
            width: 100%;
            text-align: start;
            border-bottom: 1px solid var(--tainacan-gray2);
            padding: 15px calc(2 * var(--tainacan-one-column));
            cursor: pointer;
        
            &:first-child {
                margin-top: 15px;
            }
            &:last-child {
                border-bottom: none;
            }
            &:hover,
            &:focus,
            &:focus-visible {
                background-color: var(--tainacan-gray1);
            }
            &:focus-visible {
                outline: 2px solid var(--tainacan-secondary);
                outline-offset: -1px;
            }
        }
    }

    .item-demo {
        display: inline-block;
        margin: 8px 12px;

        p {
            max-width: 74px;
            font-size: 0.875em;
            color: var(--tainacan-gray5);
            margin: 4px 8px;
            text-align: start;
            text-overflow: ellipsis;
            overflow: hidden;
            white-space: nowrap;
        }
        div {
            height: 90px;
            width: 90px;
            background-color: var(--tainacan-gray2);
            border-radius: 2px;
        }
    }
</style>


