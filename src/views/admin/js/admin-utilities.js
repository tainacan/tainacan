import qs from 'qs';
import axios, { isCancel } from './axios/axios';
import CustomDialog from '../components/other/custom-dialog.vue'

const tainacanSanitize = function(htmlString) {
    return htmlString.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/\//g, '&#x2F;')
}

// HTML SANITIZE PLUGIN - Helps sanitizing html string from javascript.
export const HtmlSanitizerPlugin = {};
HtmlSanitizerPlugin.install = function (app) {
    
    app.config.globalProperties.$htmlSanitizer = {
        sanitize(htmlString) {
            return tainacanSanitize(htmlString);
        }
    }
};

// CONSOLE PLUGIN - Allows custom use of console functions and avoids eslint warnings.
export const ConsolePlugin = {};
ConsolePlugin.install = function (app, options = { visual: false }) {
    
    app.config.globalProperties.$console = {
        log(something) {
            if (options.visual) {
                app.config.globalProperties.$buefy.snackbar.open({
                    message: tainacanSanitize(something),
                    type: 'is-primary',
                    position: 'is-bottom-right',
                    indefinite: true,
                    queue: false
                });
            } else {
                // eslint-disable-next-line no-console -- ConsolePlugin is the sanctioned logger.
                console.log(something);
            }
        },
        info(someInfo) {
            if (options.visual) {
                app.config.globalProperties.$buefy.snackbar.open({
                    message: tainacanSanitize(someInfo),
                    type: 'is-dark',
                    position: 'is-bottom-right',
                    duration: 5000,
                    queue: false
                });
            } else {
                // eslint-disable-next-line no-console -- ConsolePlugin is the sanctioned logger.
                console.info(someInfo);
            }
        },
        error(someError) {
            if (options.visual) {
                app.config.globalProperties.$buefy.snackbar.open({
                    message: tainacanSanitize(someError),
                    type: 'is-danger',
                    position: 'is-bottom-right',
                    indefinite: true,
                    queue: false
                });
            } else { 
                console.error(someError);
            }
        }
    }
};

const i18nGet = function (key) {
    let string = tainacan_plugin.i18n[key];
    return (string != undefined && string != null && string != '' ) ? string : "Invalid i18n key: " + tainacan_plugin.i18n[key];
};

// I18N PLUGIN - Allows access to Wordpress translation file.
export const I18NPlugin = {};
I18NPlugin.install = function (app) {
    
    app.config.globalProperties.$i18n = {
        get(key) {
            return i18nGet(key);
        },
        getFrom(entity, key) {
            if (tainacan_plugin.i18n['entities_labels'][entity] == undefined)
                return 'Invalid i18n entity: ' + entity;
            let string = tainacan_plugin.i18n['entities_labels'][entity][key];
            return (string != undefined && string != null && string != '' ) ? string : "Invalid i18n key: " + key;
        },
        getHelperTitle(entity, key) {
            if (tainacan_plugin.i18n['helpers_label'][entity] == undefined)
                return 'Invalid i18n entity: ' + entity;
            if (tainacan_plugin.i18n['helpers_label'][entity][key] == undefined)
                return 'Invalid i18n key: ' + key;
            let string = tainacan_plugin.i18n['helpers_label'][entity][key].title;
            return (string != undefined && string != null && string != '' ) ? string : "Invalid i18n helper object.";
        },
        getHelperMessage(entity, key) {
            if (tainacan_plugin.i18n['helpers_label'][entity] == undefined)
                return 'Invalid i18n entity: ' + entity;
            if (tainacan_plugin.i18n['helpers_label'][entity][key] == undefined)
                return 'Invalid i18n key: ' + key;
            let string = tainacan_plugin.i18n['helpers_label'][entity][key].description;
            return (string != undefined && string != null && string != '' ) ? string : "Invalid i18n helper object. ";
        },

        /**
         * Parsed strings created with variables according to WordPress Logic.
         * Check https://developer.wordpress.org/themes/functionality/internationalization/#variables
         * An example: ('This sentence has %s letters', [nLetters]) 
         * or ('This one has %1$s letters and %2$s words', [nLetters, nWords]). 
         */
        getWithVariables(key, variables) {
            let rawString = tainacan_plugin.i18n[key];
            if (rawString != undefined && rawString != null && rawString != '' ) {
                // Replaces every placeholder in a single pass so that numbered ones (%2$s)
                // map to their position in `variables` regardless of the order in which they
                // appear in the translated string, while bare %s consume variables in order.
                // A function replacer also keeps "$&", "$1" etc. inside a variable literal.
                let nextIndex = 0;
                return rawString.replace(/%(?:(\d+)\$)?s/g, (match, position) => {
                    const index = position !== undefined ? parseInt(position, 10) - 1 : nextIndex++;
                    return variables[index] !== undefined ? variables[index] : match;
                });
            } else {
                return i18nGet(key);
            }
        },
        /**
         * Empty-state message when a status filter returns no rows.
         * Uses info_no_{entity}_{status} when present; otherwise info_no_{entity}_found_with_status (e.g. custom statuses).
         * entity: "items" | "collections" | "taxonomies"
         */
        getNoEntitiesMessageForStatus(entity, status) {
            const specificKey = `info_no_${entity}_${status}`;
            const specific = tainacan_plugin.i18n[specificKey];
            if (specific != null && specific !== '') {
                return specific;
            }
            return i18nGet(`info_no_${entity}_found_with_status`);
        },
        /**
         * Tooltip for a status tab. entity: "items" | "collections" | "taxonomies".
         * Unknown statuses have no sentence, so the tooltip stays empty instead of reporting a missing key.
         */
        getEntityStatusTabTooltip(entity, status) {
            const string = tainacan_plugin.i18n[`info_${entity}_tab_${status}`];
            return (string != undefined && string != null && string != '') ? string : '';
        },
    }

};

// USER PREFERENCES - Used to save key-value information for user settings of plugin
export const UserPrefsPlugin = {};
UserPrefsPlugin.install = function (app) {

    app.config.globalProperties.$userPrefs = {
        
        tainacanPrefs: {
            'items_per_page': 12,
            'collections_per_page': 12,
            'taxonomies_per_page': 12,
            'activities_per_page': 12,
            'processes_per_page': 12,
            'order': 'DESC',
            'order_by': 'date',
            'view_mode': undefined,
            'admin_view_mode': 'cards',
            'fetch_only': 'thumbnail,modification_date,creation_date,author_name',
            'fetch_only_meta': '',
            'taxonomies_order': 'asc',
            'taxonomies_order_by': 'title',
            'collections_order': 'desc',
            'collections_order_by': 'date',
            'collections_author_filter': '',
            'map_view_mode_selected_geocoordinate_metadatum': 0
        },
        changedPrefs: {},
        // tainacan_user.prefs as an object, or undefined when it is empty, invalid or not a plain object.
        parseUserPrefs() {
            try {
                const prefs = JSON.parse(tainacan_user.prefs);
                return prefs && typeof prefs === 'object' && !Array.isArray(prefs) ? prefs : undefined;
            } catch {
                return undefined;
            }
        },
        init() {
            const currentPrefs = this.parseUserPrefs();

            if (currentPrefs) {
                this.tainacanPrefs = currentPrefs;
                this.savedPrefs = JSON.stringify(this.tainacanPrefs);
            } else {
                this.savedPrefs = JSON.stringify(this.tainacanPrefs);

                if (tainacan_user.nonce) {
                    this.flush();
                }
            }
        },
        get(key) {
            return this.tainacanPrefs[key] ? this.tainacanPrefs[key] : undefined;
        },
        set(key, value) {
            this.tainacanPrefs[key] = value;
            this.changedPrefs[key] = value;

            if (!this.pendingSave) {
                this.pendingSave = Promise.resolve().then(() => this.flush());
            }

            return this.pendingSave.then(() => this.tainacanPrefs[key]);
        },
        async flush() {
            this.pendingSave = null;

            if (!tainacan_user.nonce)
                return this.tainacanPrefs;

            // The navigation menu script saves this same user meta and keeps its latest value in tainacan_user.prefs.
            // Only the keys changed here go over it, otherwise each script would bring back old values of the other.
            const currentPrefs = this.parseUserPrefs() || this.tainacanPrefs;
            const serialized = JSON.stringify({ ...currentPrefs, ...this.changedPrefs });
            tainacan_user.prefs = serialized;
            this.changedPrefs = {};

            if (serialized === this.savedPrefs)
                return this.tainacanPrefs;

            const data = {'meta': {'tainacan_prefs': serialized} };

            try {
                const res = await axios.wpApi.post('/users/me/', qs.stringify(data));
                const prefs = JSON.parse(res.data.meta['tainacan_prefs']);
                this.savedPrefs = JSON.stringify(prefs);
                if (!this.pendingSave) {
                    if (tainacan_user.prefs === serialized) {
                        this.tainacanPrefs = prefs;
                        tainacan_user.prefs = this.savedPrefs;
                    } else {
                        this.pendingSave = Promise.resolve().then(() => this.flush());
                    }
                }
                return this.tainacanPrefs;
            } catch {
                console.warn("Request to /users/me failed. Maybe you're not logged in.");
                return undefined;
            }
        },
        clean() {
            let data = {'meta': {'tainacan_prefs': ''} };
            if (tainacan_user.nonce)
                axios.wpApi.post('/users/me/', qs.stringify(data));
        }
    }

};

// ROUTER HELPER PLUGIN - Allows easy access to URL paths for entities
export const RouterHelperPlugin = {};
RouterHelperPlugin.install = function (app) {
    
    app.config.globalProperties.$routerHelper = {
        updatePageTitle(title) {
            document.title = title;
        },
        appendToPageTitle(titleSuffix) {
            const title = app.config.globalProperties.$route.meta.title + ' ' + titleSuffix;
            this.updatePageTitle(title);
        },
        getAbsoluteAdminPath() {
            return tainacan_plugin.admin_url + '?page=tainacan_admin#';
        },
        // Lists
        getCollectionsPath(query) {
            return '/collections/?' + qs.stringify(query);
        },
        getCollectionItemsPath(collectionId, query) {
            if ( 
                app.config.globalProperties.$adminOptions && 
                app.config.globalProperties.$adminOptions.hideNavigationCollectionItemsButton && 
                !app.config.globalProperties.$adminOptions.hideNavigationCollectionMyItemsButton &&
                tainacan_user.data &&
                tainacan_user.data.ID 
            )
                return this.getCollectionMyItemsPath(collectionId, query);
            return '/collections/'+ collectionId + '/items/?' + qs.stringify(query);
        },
        getCollectionMyItemsPath(collectionId, query) {
            if (query.authorid == undefined || query.authorid == '' || query.authorid == null)
                query.authorid = tainacan_user.data.ID;

            return '/collections/'+ collectionId + '/my-items/?' + qs.stringify(query);
        },
        getCollectionSequenceEditPath(collectionId, sequenceId, itemPosition) {
            return '/collections/'+ collectionId + '/sequence/' + sequenceId + '/' + itemPosition;
        },
        getCollectionMetadataPath(collectionId) {
            return '/collections/'+ collectionId + '/metadata/';
        },
        getCollectionFiltersPath(collectionId) {
            return '/collections/'+ collectionId + '/filters/';
        },
        getCollectionMappersPath(collectionId) {
            return '/collections/'+ collectionId + '/mappers/';
        },
        getCollectionActivitiesPath(collectionId) {
            return '/collections/'+ collectionId + '/activities/';
        },
        getCollectionCapabilitiesPath(collectionId) {
            return '/collections/'+ collectionId + '/capabilities/';
        },
        getCollectionMapperEditPath(collectionId, mapperSlug) {
            return '/collections/'+ collectionId + '/mappers/' + mapperSlug;
        },
        getItemsPath(query) {
            if ( 
                app.config.globalProperties.$adminOptions && 
                app.config.globalProperties.$adminOptions.hideNavigationCollectionItemsButton && 
                !app.config.globalProperties.$adminOptions.hideNavigationCollectionMyItemsButton &&
                tainacan_user.data &&
                tainacan_user.data.ID
            )
                return this.getMyItemsPath(query);

            return '/items/?' + qs.stringify(query);
        },
        getMyItemsPath(query) {
            if (query.authorid == undefined || query.authorid == '' || query.authorid == null)
                query.authorid = tainacan_user.data.ID;

            return '/my-items/?' + qs.stringify(query);
        },
        getTaxonomiesPath() {
            return '/taxonomies/'
        },
        getTaxonomyTermsPath(taxonomyId, query) {
            return '/taxonomyId/' + taxonomyId + '/terms/?' + qs.stringify(query);
        },
        getFiltersPath(query) {
            return '/filters/?' + qs.stringify(query);
        },
        getActivitiesPath(query) {
            return '/activities/?' + qs.stringify(query);
        },
        getMappersPath() {
            return '/mappers/';
        },
        getMapperEditPath(mapperSlug) {
            return '/mappers/' + mapperSlug;
        },
        getCapabilitiesPath() {
            return '/capabilities';
        },
        getAvailableImportersPath() {
            return '/importers';
        },
        getProcessesPath(highlightedProcess) {
            if (highlightedProcess)
                return '/processes?highlight=' + highlightedProcess;
            else 
                return '/processes';
        },
        // Singles
        getCollectionPath(id) {
            if ( 
                app.config.globalProperties.$adminOptions && 
                app.config.globalProperties.$adminOptions.hideNavigationCollectionItemsButton && 
                !app.config.globalProperties.$adminOptions.hideNavigationCollectionMyItemsButton &&
                tainacan_user.data &&
                tainacan_user.data.ID
            )
                return this.getMyCollectionPath(id);

            return '/collections/' + id;
        },
        getMyCollectionPath(id) {
            return '/collections/' + id + '/my-items?authorid=' + tainacan_user.data.ID;
        },
        getItemPath(collectionId, itemId) {
            return '/collections/' + collectionId + '/items/' + itemId;
        },
        getFilterPath(id) {
            return '/filters/' + id;
        },
        getTaxonomyPath(id) {
            return '/taxonomies/' + id;
        },
        getTermPath(taxonomyId, termId) {
            return '/taxonomies/' + taxonomyId + '/terms/' + termId;
        },
        getImporterPath(importerType, sessionId) {
            return '/importers/' + importerType + '/' + sessionId;
        },
        getCollectionActivityPath(collectionId, activityId) {
            return '/collections/' + collectionId + '/activities/' + activityId;
        },
        // New
        getNewCollectionPath() {
            return '/collections/new';
        },
        getNewMappedCollectionPath(mapperSlug) {
            return '/collections/new/' + mapperSlug;
        },
        getNewItemPath(collectionId) {
            return '/collections/' + collectionId + '/items/new';
        },
        getNewCollectionMetadatumPath(collectionId) {
            return '/collections/' + collectionId + '/metadata/';
        },
        getNewMetadatumPath() {
            return '/metadata';
        },
        getNewCollectionFilterPath(collectionId) {
            return '/collections/' + collectionId + '/filters/';
        },
        getNewFilterPath() {
            return '/filters/new';
        },
        getNewTaxonomyPath() {
            return '/taxonomies/new';
        },
        getNewTermPath(taxonomyId) {
            return '/taxonomies/' + taxonomyId + '/terms/new';
        },
        getNewItemBulkAddPath(collectionId) {
            return '/collections/' + collectionId + '/bulk-add';
        },
        // Edit
        getCollectionEditPath(id) {
            return '/collections/' + id + '/settings';
        },
        getItemEditPath(collectionId, itemId) {
            return '/collections/' + collectionId + '/items/' + itemId + '/edit';
        },
        getMetadataEditPath(metadatumId) {
            return '/metadata/?edit=' + metadatumId;
        },
        getFilterEditPath(filterId) {
            return '/filters/?edit=' + filterId;
        },
        getCollectionMetadataEditPath(collectionId, metadatumId) {
            return '/collections/' + collectionId + '/metadata/?edit=' + metadatumId;
        },
        getCollectionFilterEditPath(collectionId, filterId) {
            return '/collections/' + collectionId + '/filters/?edit=' + filterId;
        },
        getTaxonomyEditPath(id, isRecent) {
            return isRecent != undefined ? '/taxonomies/' + id + '/edit?recent=true'  : '/taxonomies/' + id + '/edit';
        },
        getTermEditPath(taxonomyId) {
            return '/taxonomies/' + taxonomyId + '/edit?tab=terms';
        },
        getImporterEditionPath(importerType) {
            return '/importers/' + importerType;
        },   
        getImporterMappingPath(importerType, sessionId, collectionId) {
            return '/importers/' + importerType + '/' + sessionId + '/mapping/' +  collectionId;
        },
        getItemMetadataBulkAddPath(collectionId, groupId) {
            return '/collections/' + collectionId + '/bulk-add/' + groupId;
        },
        getExporterEditionPath(exporterType) {
            return '/exporters/' + exporterType;
        },
        getAvailableExportersPath(){
            return '/exporters';
        },
    }
};

// USER CAPABILITIES PLUGIN - Allows easy checking of user capabilities.
export const UserCapabilitiesPlugin = {};
UserCapabilitiesPlugin.install = function (app) {
    
    app.config.globalProperties.$userCaps = {
        hasCapability(key) {
            return tainacan_user.caps[key];
        }
    }
};

// STATUS ICONS PLUGIN - Sets icon for status option
export const statusHelper = {
        statuses: [
            {
                name: tainacan_plugin.i18n['status_publish'],
                slug: 'publish'
            },
            {
                name: tainacan_plugin.i18n['status_private'],
                slug: 'private'
            },
            {
                name: tainacan_plugin.i18n['status_pending'],
                slug: 'pending'
            },
            {
                name: tainacan_plugin.i18n['status_draft'],
                slug: 'draft'
            },
            {
                name: tainacan_plugin.i18n['status_trash'],
                slug: 'trash'
            }
        ],
        getStatusLabel(status) {
            return this.getStatusOption(status) ? this.getStatusOption(status).name : tainacan_plugin.i18n['status_' + status];
        },
        getIcon(status) {
            switch (status) {
                case 'publish': return 'tainacan-icon-public';
                case 'private': return 'tainacan-icon-private';
                case 'pending': return 'tainacan-icon-waiting';
                case 'draft': return 'tainacan-icon-draft';
                case 'trash': return 'tainacan-icon-delete';
                default: '';
            }
        },
        hasIcon(status) {
            return ['publish', 'pending', 'private', 'draft', 'trash'].includes(status);
        },
        getDescription(status) {
            switch (status) {
                case 'publish': return tainacan_plugin.i18n['status_publish_description'];
                case 'private': return tainacan_plugin.i18n['status_private_description'];      
                case 'pending': return tainacan_plugin.i18n['status_pending_description'];
                case 'draft': return tainacan_plugin.i18n['status_draft_description'];
                case 'trash': return tainacan_plugin.i18n['status_trash_description'];
            }
        },
        hasDescription(status) {
            return ['publish', 'pending', 'private', 'draft', 'trash'].includes(status);
        },
        getStatuses() {
            return this.statuses;
        },
        /**
         * Single status entry as merged from WP REST /statuses/ (slug, name, public, queryable, …) or fallback { slug, name }.
         */
        getStatusOption(slug) {
            return this.statuses.find((s) => s.slug === slug);
        },
        /**
         * Display label for a post status in total_items tooltips (prefers loaded status name, then i18n, else slug).
         */
        getTotalItemsStatusLabel(slug) {
            const opt = this.getStatusOption(slug);
            if (opt && opt.name) {
                return opt.name;
            }
            if (slug === 'publish') {
                return tainacan_plugin.i18n['status_public'];
            }
            const key = `status_${slug}`;
            const fromI18n = tainacan_plugin.i18n[key];
            if (fromI18n != null && fromI18n !== '') {
                return fromI18n;
            }
            return slug;
        },
        /**
         * Statuses Tainacan lists and counts. Comes from PHP so the items query uses the same list.
         */
        getManagedItemStatuses() {
            if (typeof tainacan_plugin !== 'undefined' && Array.isArray(tainacan_plugin.managed_item_statuses) && tainacan_plugin.managed_item_statuses.length)
                return tainacan_plugin.managed_item_statuses.slice();

            return ['publish', 'private', 'pending', 'draft'];
        },
        /**
         * Statuses that stay out of the unrecognized-status warning: trash has its own tab,
         * and inherit and auto-draft are WordPress internals.
         */
        getItemStatusesNotWarned() {
            if (typeof tainacan_plugin !== 'undefined' && Array.isArray(tainacan_plugin.item_statuses_not_warned))
                return tainacan_plugin.item_statuses_not_warned.slice();

            return ['trash', 'inherit', 'auto-draft'];
        },
        getManagedItemStatusesQuery() {
            return this.getManagedItemStatuses().join(',');
        },
        /**
         * Statuses WordPress knows. `future` is one of them: hidden from the item
         * totals unless the managed list includes it, and never treated as stray.
         */
        getRegisteredPostStatuses() {
            if (typeof tainacan_plugin !== 'undefined' && Array.isArray(tainacan_plugin.registered_post_statuses) && tainacan_plugin.registered_post_statuses.length)
                return tainacan_plugin.registered_post_statuses.slice();

            return ['publish', 'private', 'pending', 'draft', 'future', 'trash', 'inherit', 'auto-draft'];
        },
        /**
         * Counts for statuses that are not registered in WordPress.
         * @returns {{slug: string, count: number}[]}
         */
        getUnmanagedItemStatuses(total_items) {
            if (!total_items || typeof total_items !== 'object')
                return [];

            const known = this.getRegisteredPostStatuses()
                .concat(this.getManagedItemStatuses(), this.getItemStatusesNotWarned());
            return Object.entries(total_items)
                .filter(([slug, count]) => !known.includes(slug) && Number(count) > 0)
                .map(([slug, count]) => ({ slug: slug, count: Number(count) }));
        },
        getUnmanagedItemsCount(total_items) {
            return this.getUnmanagedItemStatuses(total_items).reduce((sum, entry) => sum + entry.count, 0);
        },
        /**
         * Sums the statuses Tainacan lists (publish, private, pending, draft).
         */
        sumTotalItemsByStatus(total_items) {
            if (!total_items || typeof total_items !== 'object')
                return 0;

            return this.getManagedItemStatuses().reduce((sum, slug) => {
                return sum + Number(total_items[slug] || 0);
            }, 0);
        },
        /**
         * HTML breakdown for tooltips: one line per status Tainacan lists.
         */
        getTotalItemsDetailedHtml(total_items) {
            if (!total_items)
                return '';

            return this.getManagedItemStatuses()
                .filter((slug) => Object.prototype.hasOwnProperty.call(total_items, slug))
                .map((slug) => `${this.getTotalItemsStatusLabel(slug)}: ${total_items[slug]}`)
                .join('<br> ');
        },
        loadStatuses() {
            axios.wpApi.get('/statuses/')
                .then( res => {
                    let loadedStatus = res.data;
                    this.statuses = [];

                    if (loadedStatus['publish'] != undefined)
                        this.statuses.push(loadedStatus['publish']);
                    
                    this.statuses = this.statuses.concat(Object.values(loadedStatus).filter((status) => {
                        return !['publish','private', 'pending', 'draft', 'trash', 'future'].includes(status.slug); 
                    }));

                    // We always show pending, private, draft and trash
                    this.statuses.push({
                        name: tainacan_plugin.i18n['status_private'],
                        slug: 'private'
                    });
                    this.statuses.push({
                        name: tainacan_plugin.i18n['status_pending'],
                        slug: 'pending'
                    });
                    this.statuses.push({
                        name: tainacan_plugin.i18n['status_draft'],
                        slug: 'draft'
                    });
                    this.statuses.push({
                        name: tainacan_plugin.i18n['status_trash'],
                        slug: 'trash'
                    });

                    // A status added to the managed list (for example `future`) gets a tab.
                    const present = this.statuses.map((status) => status.slug);
                    this.getManagedItemStatuses().forEach((slug) => {
                        if (present.includes(slug))
                            return;

                        const loaded = loadedStatus[slug];
                        this.statuses.push(loaded && loaded.slug ? loaded : {
                            name: this.getTotalItemsStatusLabel(slug),
                            slug: slug
                        });
                    });
                    
                    /**
                     * Filter the available status in Tainacan admin.
                     * 
                     * @param array Array of objects containing slug and name of each status.
                     */
                    this.statuses = wp.hooks.applyFilters('tainacan_admin_available_statuses', JSON.parse(JSON.stringify(this.statuses)));
                })
                .catch(error => {
                    console.error( error );
                });
        }
};

export const StatusHelperPlugin = {
    install(app) {
        app.config.globalProperties.$statusHelper = statusHelper;
    }
};


// COMMENTS STATUS PLUGIN - 
export const CommentsStatusHelperPlugin = {};
CommentsStatusHelperPlugin.install = function (app) {
    
    app.config.globalProperties.$commentsStatusHelper = {
        statuses: [
            { name: tainacan_plugin.i18n['comments_status_open'], slug: 'open' },
            { name: tainacan_plugin.i18n['comments_status_closed'], slug: 'closed' }
        ],
        getStatuses() {
            return  this.statuses;
        }
    }

};

export const AxiosErrorHandlerPlugin = {};
AxiosErrorHandlerPlugin.install = function (app) {

    // Mark this failure as already visible, so the status snackbar does not open.
    // Call only after the screen has rendered the failure itself.
    const claimApiError = function (error) {
        if (error && error.config)
            error.config.handledError = true;
    };

    // Open one danger snackbar with the sentence this call site already decided to show.
    // An empty message does nothing, and the status snackbar still runs.
    const showApiError = function (error, message) {
        if (typeof message !== 'string' || message === '')
            return;

        claimApiError(error);
        app.config.globalProperties.$buefy.snackbar.open({
            message: tainacanSanitize(message),
            type: 'is-danger',
            position: 'is-bottom-right',
            duration: 5000,
            pauseOnHover: true,
            queue: false
        });
    };

    app.config.globalProperties.$claimApiError = claimApiError;
    app.config.globalProperties.$showApiError = showApiError;

    const openStatusSnackbar = function ({ message, detail, title }) {
        app.config.globalProperties.$buefy.snackbar.open({
            message: tainacanSanitize(message),
            type: 'is-danger',
            duration: 5000,
            actionText: detail ? i18nGet('label_know_more') : null,
            onAction: () => {
                app.config.globalProperties.$buefy.modal.open({
                    component: CustomDialog,
                    props: {
                        title: title,
                        message: detail,
                        hideCancel: true
                    },
                    ariaRole: 'alertdialog',
                    ariaModal: true,
                    customClass: 'tainacan-modal',
                    canCancel: ['escape', 'outside']
                });
            }
        });
    };

    // Runs after the caller's catch, so claimApiError / showApiError can win.
    const scheduleStatusSnackbar = function ({ error, errorMessage, errorMessageDetail }) {
        if (!error || !error.config || isCancel(error))
            return;

        const axiosError = error;

        setTimeout(() => {
            if (axiosError.config.handledError)
                return;

            const hasResponse = !!(axiosError.response && axiosError.response.status);
            let message = errorMessage;
            let detail = errorMessageDetail;
            let title = hasResponse
                ? i18nGet('label_error') + ' ' + axiosError.response.status + '!'
                : i18nGet('error_connectivity_label');

            if (!hasResponse) {
                if (!axiosError.request)
                    return;

                message = i18nGet('error_connectivity');
                detail = i18nGet('error_connectivity_request_detail');
            }

            if (!message)
                return;

            openStatusSnackbar({ message, detail, title });
        }, 0);
    };

    axios.tainacanApi.interceptors.response.use(
        (response) => response,
        (error) => {
            scheduleStatusSnackbar(error);
            return Promise.reject(error.error ? error.error : error);
        }
    );
    axios.wpApi.interceptors.response.use(
        (response) => response,
        (error) => {
            scheduleStatusSnackbar(error);
            return Promise.reject(error.error ? error.error : error);
        }
    );
}

// ADMIN OPTIONS HELPER PLUGIN - Stores options passed to the data-options in the admin div.
export const AdminOptionsHelperPlugin = {};
AdminOptionsHelperPlugin.install = function (app, options = {}) {

    // Passes options to global variable
    try {

        let objectOptions = JSON.parse(options);
        for (let key in objectOptions) {
            if (Object.prototype.hasOwnProperty.call(objectOptions, key)) {
                if (objectOptions[key] === 'true')
                    objectOptions[key] = true;
                if (objectOptions[key] === 'false' || objectOptions[key] == undefined || !objectOptions[key])
                    objectOptions[key] = false;
            }
        }
        app.config.globalProperties.$adminOptions = objectOptions;

        if (
            app.config.globalProperties.$adminOptions['itemCreationMode'] ||
            app.config.globalProperties.$adminOptions['itemEditionMode'] ||
            app.config.globalProperties.$adminOptions['itemsMultipleSelectionMode'] ||
            app.config.globalProperties.$adminOptions['itemsSingleSelectionMode'] ||
            app.config.globalProperties.$adminOptions['itemsSearchSelectionMode'] ||
            app.config.globalProperties.$adminOptions['mobileAppMode']
        ) {
            app.config.globalProperties.$router.removeRoute('CollectionsPage');
            app.config.globalProperties.$router.removeRoute('CollectionCreationForm');
            app.config.globalProperties.$router.removeRoute('CollectionItemBulkAddPage');
            app.config.globalProperties.$router.removeRoute('CollectionEditionForm');
            app.config.globalProperties.$router.removeRoute('CollectionMetadataPage');
            app.config.globalProperties.$router.removeRoute('CollectionFiltersPage');
            app.config.globalProperties.$router.removeRoute('CollectionActivitiesPage');
            app.config.globalProperties.$router.removeRoute('CollectionCapabilitiesPage');
            app.config.globalProperties.$router.removeRoute('CollectionReportsPage');
            app.config.globalProperties.$router.removeRoute('MappedCollectionCreationForm');
            app.config.globalProperties.$router.removeRoute('FiltersPage');
            app.config.globalProperties.$router.removeRoute('MetadataPage');
            app.config.globalProperties.$router.removeRoute('TaxonomyPage');
            app.config.globalProperties.$router.removeRoute('TaxonomyCreationForm');
            app.config.globalProperties.$router.removeRoute('TaxonomyEditionForm');
            app.config.globalProperties.$router.removeRoute('ActivitiesPage');
            app.config.globalProperties.$router.removeRoute('ProcessesPage');
            app.config.globalProperties.$router.removeRoute('CapabilitiesPage');
            app.config.globalProperties.$router.removeRoute('ReportsPage');
            app.config.globalProperties.$router.removeRoute('AvailableImportersPage');
            app.config.globalProperties.$router.removeRoute('ImporterEditionForm');
            app.config.globalProperties.$router.removeRoute('ImporterCreationForm');
            app.config.globalProperties.$router.removeRoute('ImporterMappingForm');
            app.config.globalProperties.$router.removeRoute('ExportersPage');
            app.config.globalProperties.$router.removeRoute('ExporterEditionForm');
        }

        if (
            app.config.globalProperties.$adminOptions['itemsMultipleSelectionMode'] ||
            app.config.globalProperties.$adminOptions['itemsSingleSelectionMode'] ||
            app.config.globalProperties.$adminOptions['itemsSearchSelectionMode'] 
        ) {
            app.config.globalProperties.$router.removeRoute('ItemPage');
            app.config.globalProperties.$router.removeRoute('ItemEditionForm');
            app.config.globalProperties.$router.removeRoute('CollectionItemCreatePage');
        }

    } catch {
        app.config.globalProperties.$adminOptions = {};
    }
};

// MODAL FOCUS RETURN - Capture trigger and restore focus when modal closes (a11y).
export const ModalFocusReturnPlugin = {};
ModalFocusReturnPlugin.install = function (app) {
    function captureTrigger(explicitTrigger) {
        return explicitTrigger ? explicitTrigger : document.activeElement;
    }
    function restoreFocus(trigger, vm) {
        if (!trigger || !vm) return;
        const el = trigger.$el != null ? trigger.$el : trigger;
        if (el && typeof el.focus === 'function' && document.contains(el)) {
            vm.$nextTick(() => { el.focus(); });
        }
    }
    /**
     * Returns the focusable trigger element of a Buefy dropdown component ref.
     * Use when opening a modal from a dropdown item so focus can return to the dropdown trigger.
     */
    function getDropdownTrigger(dropdownRef) {
        const trigger = dropdownRef?.$refs?.trigger;
        if (!trigger) return undefined;
        const el = trigger.$el != null ? trigger.$el : trigger;
        return el?.querySelector?.('button') || el;
    }

    app.config.globalProperties.$modalFocusA11y = {
        captureTrigger,
        restoreFocus,
        getDropdownTrigger
    };
};