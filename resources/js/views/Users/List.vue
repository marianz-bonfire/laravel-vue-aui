<template>
  <AppPage
    :title="$t('label.users')"
    subtitle="Server-side DataTable: search, filters, multi-column sort (Shift+click) and paging run in Laravel."
    :crumbs="[{ label: $t('label.users') }]"
  >
    <template #actions>
      <va-button type="primary" icon-before="user-plus" @click="openEditor()">New user</va-button>
      <va-button type="danger" icon-before="trash" :disabled="!selected.length" @click="confirmDeleteSelected">
        Delete selected ({{ selected.length }})
      </va-button>
    </template>

    <DataTable
      ref="table"
      :columns="columns"
      :fetch="api.users.page"
      :default-sort="[{ field: 'last_name', order: 'asc' }]"
      selectable
      multi-sort
      search-placeholder="Search name, username, e-mail or country…"
      @selection-change="selected = $event"
      @error="onError"
    >
      <template #cell-first_name="{ row }">
        <span class="user-cell">
          <Avatar size="small" :avatar="row.avatar_url"/>
          <a :href="route('users.show', { user: row.id })">{{ row.first_name }}</a>
        </span>
      </template>
      <template #cell-department_id="{ row }">
        <va-lozenge v-if="row.department" :type="row.department.appearance">{{ row.department.name }}</va-lozenge>
      </template>
      <template #cell-status="{ row }">
        <Toggle :value="row.status" @input="setStatus(row, $event)"/>
      </template>
      <template #cell-actions="{ row }">
        <va-button size="sm" icon-before="pen" @click="openEditor(row)">Edit</va-button>
      </template>
      <template #empty>
        <NoData/>
      </template>
    </DataTable>

    <CrudModal
      v-if="editing"
      entity="user"
      :fields="fields"
      :value="editing.row"
      :defaults="{ status: true }"
      :save="saveEntity"
      width="640px"
      @close="editing = null"
    />
  </AppPage>
</template>

<script>
import api, { route } from '../../api';
import AppPage from '../../components/Page/AppPage.vue';
import CrudModal from '../../components/Crud/CrudModal.vue';
import { crud } from '../../mixins/crud';
import { withLookups } from '../../stores/lookups';
import { errorMessage, formatDate } from '../../utils/format';
import { userFields } from './fields';

export default {
    components: { AppPage, CrudModal },
    mixins: [withLookups, crud({ client: api.users, title: u => u.name, refreshLookups: true })],
    data() {
        return {
            api,
            selected: [],
        };
    },
    computed: {
        columns() {
            const { genders, statuses, departments } = this.lookups;
            return [
                { field: 'id', label: 'ID', sortable: true, width: '70px' },
                { field: 'first_name', label: 'First name', sortable: true, filter: { type: 'text' } },
                { field: 'last_name', label: 'Last name', sortable: true, filter: { type: 'text' } },
                { field: 'username', label: 'Username', sortable: true, filter: { type: 'text' }, hidden: true },
                { field: 'email', label: 'E-mail', sortable: true, filter: { type: 'text' } },
                { field: 'gender', label: 'Gender', sortable: true, filter: { type: 'select', options: genders } },
                { field: 'country', label: 'Country', sortable: true, filter: { type: 'text' }, hidden: true },
                { field: 'department_id', label: 'Department', filter: { type: 'select', options: departments } },
                { field: 'status', label: 'Active', sortable: true, align: 'center', filter: { type: 'select', options: statuses } },
                { field: 'last_accessed_at', label: 'Last accessed', sortable: true, format: formatDate, filter: { type: 'date' } },
                { field: 'actions', label: '', align: 'right' },
            ];
        },
        fields() {
            return userFields(this.lookups);
        },
    },
    methods: {
        route,
        /** crud mixin hook */
        afterChange() {
            return this.$refs.table.reload();
        },
        async setStatus(row, status) {
            const previous = row.status;
            row.status = status;
            try {
                await api.users.update(row.id, { status });
            } catch (e) {
                row.status = previous;
                this.onError(e);
            }
        },
        confirmDeleteSelected() {
            this.VaModal.confirm({
                title: `Delete ${this.selected.length} user(s)?`,
                message: 'This cannot be undone. Your own account is skipped.',
                type: 'danger',
                onConfirm: this.deleteSelected,
            });
        },
        async deleteSelected() {
            try {
                const { deleted } = await api.users.removeMany(this.selected.map(u => u.id));
                this.$refs.table.clearSelection();
                await this.$refs.table.reload();
                this.notification.success({ title: 'Deleted', message: `${deleted} user(s) deleted.`, duration: 3000 });
            } catch (e) {
                this.onError(e);
            }
        },
        onError(error) {
            this.notification.danger({ title: 'Error', message: errorMessage(error), duration: 4000 });
        },
    },
};
</script>

<style scoped>
.user-cell {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
</style>
