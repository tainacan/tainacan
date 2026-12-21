import getDataAttribute from './tainacan-blocks-compat-data-attributes.js';

/**
 * Parse a JSON data attribute. Invalid JSON becomes the fallback.
 *
 * @param {*} value
 * @param {*} fallback
 * @return {*}
 */
export function parseJsonAttribute(value, fallback) {
    if (value === undefined || value === null || value === '')
        return fallback;

    try {
        return JSON.parse(value);
    } catch {
        return fallback;
    }
}

/**
 * Keep only positive integer item IDs, including IDs taken from objects.
 *
 * @param {*} selectedItems
 * @return {number[]}
 */
export function extractItemIds(selectedItems) {
    if (!Array.isArray(selectedItems))
        return [];

    const ids = [];

    selectedItems.forEach((item) => {
        const raw = (item && typeof item === 'object') ? item.id : item;
        const id = Number(raw);

        if (Number.isInteger(id) && id > 0 && ids.indexOf(id) < 0)
            ids.push(id);
    });

    return ids;
}

/**
 * Read the item objects that PHP printed for a parent-strategy mount node.
 * Objects that exist only in data-selected-items are ignored.
 *
 * @param {string} blockId
 * @return {Array|null}
 */
export function readParentItemsPayload(blockId) {
    if (!blockId || typeof document === 'undefined')
        return null;

    const escapedId = (window.CSS && typeof CSS.escape === 'function')
        ? CSS.escape(blockId)
        : String(blockId).replace(/\\/g, '\\\\').replace(/"/g, '\\"');
    const script = document.querySelector('script.tainacan-parent-items-payload[data-block-id="' + escapedId + '"]');

    if (!script)
        return null;

    const parsed = parseJsonAttribute(script.textContent, null);
    return Array.isArray(parsed) ? parsed : null;
}

/**
 * Resolve selected items for a front-end mount node.
 *
 * Parent strategy uses the PHP payload when it exists. Otherwise the node
 * falls back to fetching by ID, which keeps older saved related-items markup
 * working without trusting forged objects.
 *
 * @param {HTMLElement} block
 * @param {string} loadStrategy
 * @return {{ selectedItems: Array, loadStrategy: string }}
 */
export function resolveSelectedItemsForMount(block, loadStrategy) {
    const selectedItems = parseJsonAttribute(getDataAttribute(block, 'selected-items', '[]'), []);

    if (loadStrategy === 'selection') {
        return {
            selectedItems: extractItemIds(selectedItems),
            loadStrategy: 'selection'
        };
    }

    if (loadStrategy !== 'parent') {
        return {
            selectedItems: selectedItems,
            loadStrategy: loadStrategy
        };
    }

    const payload = readParentItemsPayload(block.id);
    if (payload) {
        return {
            selectedItems: payload,
            loadStrategy: 'parent'
        };
    }

    const ids = extractItemIds(selectedItems);
    if (ids.length) {
        return {
            selectedItems: ids,
            loadStrategy: 'selection'
        };
    }

    return {
        selectedItems: [],
        loadStrategy: 'parent'
    };
}

/**
 * Use the plugin API root unless the attribute points at the same origin.
 *
 * @param {string} attributeRoot
 * @return {string}
 */
export function resolveTainacanApiRoot(attributeRoot) {
    const trustedRoot = (typeof tainacan_blocks !== 'undefined' && tainacan_blocks.root) ? tainacan_blocks.root : '';

    if (!attributeRoot)
        return trustedRoot;

    try {
        const trusted = new URL(trustedRoot || window.location.origin, window.location.origin);
        const candidate = new URL(attributeRoot, window.location.origin);

        if (candidate.origin === trusted.origin)
            return attributeRoot;
    } catch {
        return trustedRoot;
    }

    return trustedRoot;
}
