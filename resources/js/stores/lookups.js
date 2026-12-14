// @ts-check
import Vue from 'vue';
import api from '../api';

/**
 * Shared, reactive cache of /api/lookups (select options, appearances, …).
 * Components read `lookups.state.<key>`; mutations call `lookups.refresh()`.
 */
const state = Vue.observable(/** @type {import('../api').Lookups & { loaded: boolean }} */ ({
    loaded: false,
    appearances: [],
    departments: [],
    levels: [],
    positions: [],
    genders: [],
    countries: [],
    statuses: [],
    spaces: [],
    projects: [],
    issue_statuses: [],
    issue_priorities: [],
    labels: [],
}));

/** @type {Promise<void>|null} */
let pending = null;

async function fetchLookups() {
    Object.assign(state, await api.lookups(), { loaded: true });
}

export const lookups = {
    state,
    /** Load once per page; concurrent callers share the same request. */
    load() {
        if (!pending) pending = fetchLookups().catch((e) => { pending = null; throw e; });
        return pending;
    },
    /** Re-fetch after data that feeds a lookup changed (e.g. a department was renamed). */
    refresh() {
        pending = fetchLookups();
        return pending;
    },
};

/** Mixin: exposes `lookups` (reactive state) and loads it on creation. */
export const withLookups = {
    computed: {
        lookups: () => state,
    },
    created() {
        lookups.load().catch(() => {});
    },
};

export default lookups;
