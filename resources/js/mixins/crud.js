// @ts-check
import Vue from 'vue';
import lookups from '../stores/lookups';
import { errorMessage } from '../utils/format';

/**
 * Shared create / edit / delete behaviour for an entity page (one place instead of one copy per page).
 *
 * @param {object} options
 * @param {{ create: Function, update: Function, remove: Function }} options.client  an api.* resource client
 * @param {(row: any) => string} options.title          how a row is named in messages
 * @param {boolean} [options.refreshLookups]            re-fetch /api/lookups after changes (entity feeds a select)
 *
 * The page provides `afterChange()` to refresh its data (e.g. reload a table) and renders
 * <CrudModal v-if="editing" :value="editing.row" :save="saveEntity" @close="editing = null"/>.
 */
export function crud({ client, title, refreshLookups = false }) {
    return {
        data() {
            return {
                /** @type {{ row: any }|null} */
                editing: null,
            };
        },
        methods: {
            /** @param {any} [row] */
            openEditor(row = null) {
                this.editing = { row };
            },
            /** Passed to CrudModal as :save. */
            async saveEntity(form, row) {
                const saved = row && row.id ? await client.update(row.id, form) : await client.create(form);
                this.notification.success({ title: 'Saved', message: `${title(saved)} saved.`, duration: 2500 });
                await this.changed(saved);
                return saved;
            },
            /** @param {any} row @param {string} [detail] */
            confirmRemove(row, detail = '') {
                this.VaModal.confirm({
                    title: `Delete ${title(row)}?`,
                    message: detail || 'This cannot be undone.',
                    type: 'danger',
                    onConfirm: () => this.removeEntity(row),
                });
            },
            async removeEntity(row) {
                try {
                    await client.remove(row.id);
                    this.notification.success({ title: 'Deleted', message: `${title(row)} deleted.`, duration: 2500 });
                    await this.changed(null);
                } catch (e) {
                    this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
                }
            },
            async changed(entity) {
                if (refreshLookups) lookups.refresh().catch(() => {});
                if (typeof this.afterChange === 'function') await this.afterChange(entity);
            },
        },
    };
}

/**
 * The same behaviour as a standalone controller, for pages that manage several entities or choose the
 * entity at runtime. Bind the dialog to `controller.editing` / `controller.saveEntity`; call
 * `controller.$destroy()` in the page's beforeDestroy.
 *
 * @param {Parameters<typeof crud>[0]} options
 * @param {(entity: any) => any} afterChange  refresh the page's data
 */
export function crudController(options, afterChange) {
    return new Vue({
        mixins: [crud(options)],
        methods: { afterChange },
    });
}

export default crud;
