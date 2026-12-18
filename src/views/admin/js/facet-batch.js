import axios from 'axios';
import qs from 'qs';
import { tainacanApi } from './axios/axios';

/**
 * Joins the first page of every opted-in filter into one request per collection and query.
 * The queue lives here, outside Vuex: each filter has its own mixin instance, and the
 * cancel handle has to exist before the HTTP call does.
 */

const DEBOUNCE_MS = 120;
const TIME_LIMIT_SECONDS = 8;
const REQUEST_TIMEOUT_MS = 20000;

let queue = [];
let timer = null;
let flight = null;
const waitersById = Object.create(null);

function facetCancelError(message) {
    return new axios.CanceledError(message || 'Facet search Canceled.');
}

function facetEndpoint(spec) {
    if (spec.isRepositoryLevel)
        return '/facets';
    if (spec.filterCollectionId == 'default' && spec.currentCollectionId)
        return `/collection/${spec.currentCollectionId}/facets`;
    return `/collection/${spec.filterCollectionId}/facets`;
}

function schedule(delay) {
    clearTimeout(timer);
    timer = setTimeout(flush, delay);
}

function maybeAbortFlight() {
    if (flight && flight.waiters.length > 0 && flight.waiters.every((waiter) => waiter.cancelled))
        flight.source.cancel('Facet search Canceled.');
}

function settle(waiter, settleWith) {
    if (!waiter || waiter.settled)
        return;
    waiter.settled = true;
    delete waitersById[waiter.spec.requestId];
    settleWith();
}

/**
 * @param {Object} spec Request description from a filter.
 * @returns {Promise<Object>} The slice for this metadatum, or `{ deferred: true }`.
 */
export function enqueueFacetBatchRequest(spec) {
    return new Promise((resolve, reject) => {
        const waiter = {
            spec: spec,
            resolve: resolve,
            reject: reject,
            cancelled: false,
            settled: false
        };
        waitersById[spec.requestId] = waiter;
        queue.push(waiter);
        schedule(DEBOUNCE_MS);
    });
}

export function cancelFacetBatchRequest(requestId, message) {
    const waiter = waitersById[requestId];
    if (!waiter)
        return;
    waiter.cancelled = true;
    settle(waiter, () => waiter.reject(facetCancelError(message)));
    maybeAbortFlight();
}

function flush() {
    timer = null;
    if (flight) {
        schedule(DEBOUNCE_MS);
        return;
    }

    const pending = queue;
    queue = [];
    const active = [];
    const seenIds = Object.create(null);
    pending.forEach((waiter) => {
        if (waiter.cancelled || waiter.settled)
            return;
        const id = String(waiter.spec.metadatumId);
        if (seenIds[id]) {
            queue.push(waiter);
            return;
        }
        seenIds[id] = true;
        active.push(waiter);
    });

    if (!active.length) {
        if (queue.length)
            schedule(0);
        return;
    }

    const source = axios.CancelToken.source();
    flight = { source: source, waiters: active };

    const groups = new Map();
    active.forEach((waiter) => {
        const endpoint = facetEndpoint(waiter.spec);
        const key = endpoint + '?' + qs.stringify({ current_query: waiter.spec.query || {} });
        if (!groups.has(key))
            groups.set(key, { endpoint: endpoint, query: waiter.spec.query || {}, waiters: [] });
        groups.get(key).waiters.push(waiter);
    });

    const requests = [];
    groups.forEach((group) => requests.push(fetchGroup(group, source.token)));

    Promise.all(requests).then(releaseFlight, releaseFlight);
}

function releaseFlight() {
    flight = null;
    if (queue.some((waiter) => !waiter.cancelled && !waiter.settled))
        schedule(0);
}

function fetchGroup(group, cancelToken) {
    const facetArgs = {};
    const ids = [];
    group.waiters.forEach((waiter) => {
        const id = waiter.spec.metadatumId;
        ids.push(id);
        facetArgs[id] = waiter.spec.facetArgs || {};
    });

    const url = group.endpoint + '?' + qs.stringify({
        metadatum_ids: ids.join(','),
        current_query: group.query,
        time_limit: TIME_LIMIT_SECONDS,
        facet_args: facetArgs
    });

    return tainacanApi.get(url, { cancelToken: cancelToken, timeout: REQUEST_TIMEOUT_MS })
        .then((res) => {
            const data = res && res.data && typeof res.data === 'object' ? res.data : {};
            group.waiters.forEach((waiter) => {
                const id = waiter.spec.metadatumId;
                const slice = data[id] != undefined ? data[id] : data[String(id)];
                const delivered = slice && typeof slice === 'object' ? slice : { deferred: true };
                settle(waiter, () => waiter.resolve(delivered));
            });
        })
        .catch((error) => {
            group.waiters.forEach((waiter) => {
                settle(waiter, () => waiter.reject(error));
            });
        });
}
