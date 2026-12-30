<template>
    <div 
            class="tainacan-repository-level-colors page-container">
        <tainacan-title :is-sticky="true">
            <h1>
                {{ $i18n.get('title_importer_page') }} 
                <span 
                        v-if="importerName"
                        class="is-italic has-text-weight-semibold">
                    {{ importerName }}
                </span>
            </h1>
        </tainacan-title>
        <form   
                v-if="importer != undefined && importer != null"
                class="tainacan-form" 
                label-width="120px"
                @click="formErrorMessage = ''">
            <div 
                    v-if="importer.manual_collection || importer.accepts.file || importer.accepts.url"
                    class="columns">

                <div class="column">

                    <!-- File Source input -->
                    <b-field
                            v-if="importer.accepts.file"
                            :addons="false">
                        <label class="label">{{ $i18n.get('label_source_file') }}</label>
                        <help-button 
                                :title="$i18n.get('label_source_file')" 
                                :message="$i18n.get('info_source_file_upload')"
                                extra-classes="tainacan-repository-tooltip" />
                        <br>
                        <b-upload
                                v-if="importer.tmp_file == undefined && (importerFile == undefined || importerFile == null || importerFile == '')" 
                                v-model="importerFile"
                                drag-drop
                                class="source-file-upload">
                            <section class="drop-inner">
                                <div class="content has-text-centered">
                                    <p>
                                        <span 
                                                aria-hidden="true"
                                                class="icon">
                                            <i class="tainacan-icon tainacan-icon-36px tainacan-icon-upload" />
                                        </span>
                                    </p>
                                    <p>{{ $i18n.get('instruction_drop_file_or_click_to_upload') }}</p>
                                </div>
                            </section>
                        </b-upload>
                        <div 
                                v-if="importerFile != undefined"
                                class="control selected-source-file">
                            <span>{{ (importerFile.length != undefined && importerFile.length > 0 ) ? importerFile[0].name : importerFile.name }}</span>
                            <a 
                                    target="_blank"
                                    @click.prevent="importerFile = undefined">
                                <span 
                                        v-tooltip="{
                                            content: $i18n.get('remove_value'),
                                            autoHide: true,
                                            placement: 'bottom',
                                            popperClass: ['tainacan-tooltip', 'tooltip', 'tainacan-repository-tooltip'],
                                        }"
                                        class="icon">
                                    <i class="tainacan-icon tainacan-icon-18px tainacan-icon-close" />
                                </span>
                            </a>
                        </div>
                        <div 
                                v-if="importerFile == undefined && importer.tmp_file"
                                class="control selected-source-file">
                            <p>{{ $i18n.get('label_select_file') + ': ' + importer.tmp_file }}</p>
                        </div>
                    </b-field>

                    <!-- URL source input -------------------------------- --> 
                    <b-field 
                            v-if="importer.accepts.url"
                            :addons="false"
                            :label="$i18n.get('label_url_source_link')">
                        <help-button 
                                :title="$i18n.get('label_url_source_link')" 
                                :message="$i18n.get('info_url_source_link_helper')"
                                extra-classes="tainacan-repository-tooltip" />
                        <b-input
                                id="tainacan-url-link-source"
                                v-model="url" />  
                    </b-field>
                </div>

                <div 
                        v-if="importer.manual_collection"
                        style="margin-top: 2em;"
                        class="column is-narrow is-hidden-mobile">
                    <span 
                            aria-hidden="true"
                            class="icon">
                        <i class="tainacan-icon tainacan-icon-pointer tainacan-icon-36px has-text-grey" />
                    </span>
                </div>

                <div 
                        v-if="importer.manual_collection"
                        class="column">
                        
                    <!-- Target collection selection -------------------------------- --> 
                    <b-field
                            :addons="false" 
                            :label="$i18n.get('label_target_collection')">
                        <help-button 
                                :title="$i18n.get('label_target_collection')" 
                                :message="$i18n.get('info_target_collection_helper')"
                                extra-classes="tainacan-repository-tooltip" />
                        <br>
                        <div>
                            <b-autocomplete
                                    id="tainacan-select-target-collection"
                                    v-model="collectionSearch"
                                    v-a11y-autocomplete="{ appendToBody: true }"
                                    :placeholder="$i18n.get('instruction_select_a_target_collection')"
                                    :data="collections"
                                    field="name"
                                    clearable
                                    icon-right="menu-down"
                                    :loading="isFetchingCollections"
                                    :append-to-body="true"
                                    open-on-focus
                                    expanded
                                    check-infinite-scroll
                                    @select="onSelectCollection"
                                    @focus="browseCollections"
                                    @active="onCollectionSuggestionsActive"
                                    @typing="fetchCollections"
                                    @infinite-scroll="fetchMoreCollections">
                                <template #empty>
                                    {{ $i18n.get('info_no_options_found') }}
                                </template>
                            </b-autocomplete>
                            <router-link
                                    v-if="$userCaps.hasCapability('tnc_rep_edit_collections')"
                                    style="font-size: 0.875em;"
                                    class="add-link"     
                                    :to="{ path: $routerHelper.getNewCollectionPath(), query: { fromImporter: true }}">
                                <span 
                                        aria-hidden="true"
                                        class="icon">
                                    <i class="tainacan-icon tainacan-icon-add" />
                                </span>
                                {{ $i18n.get('new_blank_collection') }}
                            </router-link>
                        </div>
                    </b-field>
                </div>
                        
            </div>

            <hr v-if="(importer.manual_collection || importer.accepts.file || importer.accepts.url) && (importer.options_form != undefined && importer.options_form != null && importer.options_form != '')">

            <div v-if="importer.options_form != undefined && importer.options_form != null && importer.options_form != ''">
                <!-- Importer custom options -->
                <form id="importerOptionsForm">
                    <div v-html="importer.options_form" />
                </form>
            </div>

            <!-- Form submit -------------------------------- --> 
            <div class="columns is-gapless field is-grouped form-submit">
                <div class="control">
                    <button
                            id="button-cancel-importer-creation"
                            class="button is-outlined"
                            type="button"
                            @click="cancelBack">{{ $i18n.get('cancel') }}</button>
                </div>
                <span class="help is-danger">{{ formErrorMessage }}</span>
                <div 
                        v-if="!importer.manual_mapping"
                        class="control">
                    <button
                            id="button-submit-importer-creation"
                            :disabled="
                                (formErrorMessage != undefined && formErrorMessage != '') ||
                                    sessionId == undefined || 
                                    importer == undefined || 
                                    (importer.manual_collection && collectionId == undefined) ||
                                    (importer.accepts.file && !importer.accepts.url && !importerFile) || 
                                    (!importer.accepts.file && importer.accepts.url && !url) ||
                                    (importer.accepts.file && importer.accepts.url && !importerFile && !url)"
                            :class="{ 'is-loading': isLoadingRun, 'is-success': !isLoadingRun }"
                            class="button"
                            @click.prevent="onFinishImporter()">{{ $i18n.get('run') }}</button>
                </div>
                <div 
                        v-if="importer.manual_mapping"
                        class="control">
                    <button
                            id="button-submit-collection-creation"
                            :disabled="
                                (formErrorMessage != undefined && formErrorMessage != '') ||
                                    sessionId == undefined || 
                                    importer == undefined || 
                                    (importer.manual_collection && collectionId == undefined) ||
                                    (importer.accepts.file && !importer.accepts.url && !importerFile) || 
                                    (!importer.accepts.file && importer.accepts.url && !url) ||
                                    (importer.accepts.file && importer.accepts.url && !importerFile && !url)"
                            :class="{ 'is-loading': isLoadingUpload, 'is-success': !isLoadingUpload }"
                            class="button"
                            @click.prevent="onFinishImporter()">{{ $i18n.get('next') }}</button>
                </div>
            </div>
        </form>
        
        <b-loading 
                v-model="isLoading" 
                :can-cancel="false" />
    </div>
</template>

<script>
import { mapActions } from 'vuex';
import { tainacanApi, CancelToken, isCancel } from '../../js/axios/axios';
export default {
    name: 'ImporterEditionForm',
    data(){
        return {
            importerId: Number,
            importer: null,
            isLoading: false,
            isLoadingRun: false,
            isLoadingUpload: false,
            isFetchingCollections: false,
            form: {},
            formErrorMessage: '',
            mappedCollection: {
                'id': Number,
                'mapping': {},
                'total_items': Number
            },
            importerTypes: [],
            importerType: '',
            importerName: '',
            importerFile: null,
            importerSourceInfo: null,
            collections: [],
            collectionId: undefined,
            collectionSearch: '',
            committedCollectionName: '',
            collectionSearchQuery: '',
            collectionSearchCancel: null,
            collectionsPage: 1,
            totalCollectionPages: 0,
            url: '',
            backgroundProcess: undefined
        }
    },
    watch: {
        collectionSearch(name) {
            if (!name)
                this.onSelectCollection(null);
        }
    },
    created() {
        this.importerType = this.$route.params.importerSlug;
        // Query params are not validated by the router. Anything but a positive integer is ignored.
        const targetCollection = this.$route.query.targetCollection;
        this.collectionId = /^[1-9]\d*$/.test(targetCollection) ? Number(targetCollection) : undefined;
        this.sessionId = this.$route.params.sessionId;

        if (this.collectionId != undefined) {
            this.mappedCollection['id'] = this.collectionId;
            this.fetchSelectedCollection(this.collectionId);
        }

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

        if (this.sessionId != undefined)
            this.loadImporter();
        else
            this.createImporter();    
    },
    beforeUnmount() {
        this.cancelCollectionSearch();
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
            'runImporter'
        ]),
        applyApiFormError(error) {
            const data = error && error.response && error.response.data;
            const message = data && typeof data.error_message === 'string' ? data.error_message : '';
            if (message)
                this.$claimApiError(error);
            this.formErrorMessage = message;
        },
        createImporter() {
            // Puts loading on Draft Importer creation
            this.isLoading = true;

            // Creates draft Importer
            this.sendImporter(this.importerType)
                .then(res => {

                    this.sessionId = res.id;
                    this.importer = JSON.parse(JSON.stringify(res));

                    this.form = this.importer.options;
                    this.isLoading = false;

                    if (this.importer.manual_collection)
                        this.browseCollections();
                    
                })
                .catch(error => {
                    this.isLoading = false;
                    this.$console.error(error);
                });
        },
        loadImporter() {
            // Puts loading on Draft Importer creation
            this.isLoading = true;

            // Creates draft Importer
            this.fetchImporter(this.sessionId)
                .then(res => {

                    this.sessionId = res.id;
                    this.importer = JSON.parse(JSON.stringify(res));

                    this.form = this.importer.options;
                    this.isLoading = false;

                    if (this.importer.manual_collection)
                        this.browseCollections();
                    
                })
                .catch(error => {
                    this.isLoading = false;
                    this.$console.error(error);
                });
        },
        cancelBack(){
            this.$router.go(-1);
        },
        onUploadFile() {
            return new Promise((resolve, reject) => {
               this.updateImporterFile({ sessionId: this.sessionId, file: (this.importerFile && this.importerFile.length != undefined && this.importerFile.length > 0) ? this.importerFile[0] : this.importerFile})
                .then(updatedImporter => {    
                    this.importer = updatedImporter;
                    resolve();
                })
                .catch((error) => {
                    this.applyApiFormError(error);
                    this.$console.error(error);
                    reject(error);
                });
            });
        },
        onInputURL() {
            return new Promise((resolve, reject) => {
                this.updateImporterURL({ sessionId: this.sessionId, url: this.url })
                    .then(updatedImporter => {    
                        this.importer = updatedImporter;
                        resolve();
                    })
                    .catch((error) => {
                        this.applyApiFormError(error);
                        this.$console.error(error);
                        reject(error);
                    });
            });
        },
        onUpdateOptions() {
            return new Promise((resolve, reject) => {

                if (this.importer.options_form != undefined && this.importer.options != null && this.importer.options_form != '') {
                    let formElement = document.getElementById('importerOptionsForm');
                    let formData = new FormData(formElement);
                    let formObj = {};
                    
                    for (let [key, value] of formData.entries())
                        formObj[key] = value;

                    this.updateImporterOptions({ sessionId: this.sessionId, options: formObj })
                        .then(updatedImporter => {    
                            this.importer = updatedImporter;
                            resolve();
                        })
                        .catch((error) => {
                            this.applyApiFormError(error);
                            reject(error);
                        });

                } else {
                    resolve();
                }
            });
        },
        uploadSource() {
            this.isLoadingUpload = true;
            return new Promise((resolve, reject) => {
                if (this.importer.accepts.file && !this.importer.accepts.url) {
                    this.onUploadFile()
                        .then(() => { this.isLoadingUpload = false; resolve(); })
                        .catch((errors) => { this.isLoadingUpload = false; this.$console.error(errors) }); 
                } else if (!this.importer.accepts.file && this.importer.accepts.url) {
                    this.onInputURL()
                        .then(() => { this.isLoadingUpload = false; resolve() })
                        .catch(() => { this.isLoadingUpload = false; }); 
                } else if (this.importer.accepts.file && this.importer.accepts.url) {
                    if (this.importerFile) {
                        this.onUploadFile()
                            .then(() => { this.isLoadingUpload = false; resolve(); })
                            .catch(() => { this.isLoadingUpload = false; });
                    } else if (this.url) {
                        this.onInputURL()
                            .then(() => { this.isLoadingUpload = false; resolve() })
                            .catch(() => { this.isLoadingUpload = false; }); 
                    } else {
                        this.isLoadingUpload = false;
                        reject('No source file given');
                    }
                } else {
                    this.isLoadingUpload = false;
                    resolve();
                }
            });
        },
        onFinishImporter() {
            this.isLoadingRun = true;
            this.onUpdateOptions().then(() => {
                this.uploadSource()
                    .then(() => { 
                        if (this.importer.manual_mapping) {   
                            this.goToMappingPage();
                            this.isLoadingRun = false;
                        } else {
                            this.onRunImporter();
                        }
                    }).catch(() => {
                        this.isLoadingRun = false;
                        
                    });   
            })
            .catch(() => {
                this.isLoadingRun = false;
                
            });
          
        },
        onRunImporter() {
            this.runImporter(this.sessionId)
                .then(backgroundProcess => {  
                    this.backgroundProcess = backgroundProcess;
                    this.isLoadingRun = false;
                    this.$router.push(this.$routerHelper.getProcessesPath(backgroundProcess.bg_process_id));
                })
                .catch((error) => {
                    this.applyApiFormError(error);
                    this.isLoadingRun = false;
                });
        },
        goToMappingPage() {
            this.$router.push(this.$routerHelper.getImporterMappingPath(this.importerType, this.sessionId, this.collectionId));
        },
        fetchSelectedCollection(id) {
            return tainacanApi.get('/collections/' + id + '?context=edit&fetch_only=name,id')
                .then(res => {
                    const name = res.data && res.data.name ? res.data.name : String(id);
                    this.committedCollectionName = name;
                    this.collectionSearch = name;
                })
                .catch(error => {
                    this.$console.error(error);
                    this.committedCollectionName = String(id);
                    this.collectionSearch = String(id);
                });
        },
        onCollectionSuggestionsActive(isOpen) {
            if (isOpen)
                return;

            if (this.collectionId && this.committedCollectionName && this.collectionSearch !== this.committedCollectionName)
                this.collectionSearch = this.committedCollectionName;
        },
        cancelCollectionSearch() {
            if (this.collectionSearchCancel) {
                this.collectionSearchCancel.cancel('Collection search canceled.');
                this.collectionSearchCancel = null;
            }
        },
        beginCollectionSearch() {
            this.cancelCollectionSearch();
            this.collectionSearchCancel = CancelToken.source();
        },
        browseCollections() {
            this.collectionSearchQuery = '';
            this.collectionsPage = 1;
            this.totalCollectionPages = 0;
            this.beginCollectionSearch();
            this.isFetchingCollections = true;
            this.loadCollectionPage('');
        },
        fetchCollections: _.debounce(function(search) {
            const query = search || '';

            if (this.committedCollectionName && query === this.committedCollectionName)
                return;

            if (query !== this.collectionSearchQuery) {
                this.collectionSearchQuery = query;
                this.collectionsPage = 1;
                this.totalCollectionPages = 0;
            }

            if (this.totalCollectionPages > 0 && this.collectionsPage > this.totalCollectionPages)
                return;

            this.beginCollectionSearch();
            this.isFetchingCollections = true;
            this.loadCollectionPage(query);
        }, 500),
        fetchMoreCollections: _.debounce(function() {
            this.fetchCollections(this.collectionSearchQuery);
        }, 250),
        loadCollectionPage(query) {
            const source = this.collectionSearchCancel;
            let endpoint = '/collections?paged=' + this.collectionsPage + '&perpage=12&context=edit&fetch_only=name,id&order=asc&orderby=title';
            if (query)
                endpoint += '&search=' + encodeURIComponent(query);

            return tainacanApi.get(endpoint, { cancelToken: source.token })
                .then(res => {
                    if (this.collectionSearchCancel !== source)
                        return;

                    const pageCollections = Array.isArray(res.data) ? res.data : [];
                    const editableCollections = pageCollections.filter(collection => collection && collection.current_user_can_edit_items);

                    if (this.collectionsPage === 1)
                        this.collections = editableCollections;
                    else {
                        for (let collection of editableCollections)
                            this.collections.push(collection);
                    }

                    this.totalCollectionPages = res.headers['x-wp-totalpages'] ? Number(res.headers['x-wp-totalpages']) : 0;
                    this.collectionsPage++;

                    const hasMorePages = this.totalCollectionPages > 0
                        ? this.collectionsPage <= this.totalCollectionPages
                        : pageCollections.length >= 12;

                    if (editableCollections.length === 0 && pageCollections.length > 0 && hasMorePages)
                        return this.loadCollectionPage(query);

                    this.isFetchingCollections = false;
                })
                .catch(error => {
                    if (isCancel(error) || this.collectionSearchCancel !== source)
                        return;

                    this.$console.error(error);
                    this.isFetchingCollections = false;
                });
        },
        onSelectCollection(collection) {
            if (!collection || !collection.id) {
                if (this.collectionSearch || (this.collectionId == undefined && !this.committedCollectionName))
                    return;

                this.committedCollectionName = '';
                this.collectionId = undefined;
                this.mappedCollection['id'] = undefined;
                return;
            }

            this.committedCollectionName = collection.name || '';
            this.collectionSearch = this.committedCollectionName;
            this.collectionId = collection.id;
            this.mappedCollection['id'] = collection.id;
        }
    }
}
</script>

<style lang="scss" scoped>

    .tainacan-form >.columns {
        padding-top: var(--tainacan-container-padding);
    }

    .field {
        position: relative;
    }

    .form-submit {
        margin-top: 24px;
    }

    .section-label {
        font-size: 1em !important;
        font-weight: 500 !important;
        color: var(--tainacan-blue5) !important;
        line-height: 1.2em;
    }

    .source-metadatum {
        padding: 2px 0;
        border-bottom: 1px solid var(--tainacan-gray2);
        width: 100%;
        margin-bottom: 6px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .drop-inner{
        padding: 0.25em 0.5em;
    }

    .mapping-header-label {
        color: var(--tainacan-info-color);
        margin: 12px 0 6px 0;
    }

    .tainacan-modal .animation-content {
        width: 100%;
        z-index: 99999;

        #metadatumEditForm {
            background-color: var(--tainacan-background-color);
        }
    }

    .source-file-upload {
        width: 100%;
        flex-wrap: wrap;
        display: flex;
        display: -ms-grid;
        display: grid;
    }

    .selected-source-file {
        border: 1px solid var(--tainacan-gray2);
        padding: calc(0.375em - 1px) 10px !important;
        font-size: .875em;
        line-height: 1.5em;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    hr {
        margin: 0.5em 0 1.5em 0;
    }

</style>


