<template>
  <AppPage
    :title="$t('label.departments')"
    subtitle="Client-side DataTable over a Laravel API resource, with create / edit / delete."
    :crumbs="[{ label: $t('label.departments') }]"
  >
    <template #actions>
      <va-button type="primary" icon-before="plus" @click="openEditor()">New department</va-button>
    </template>

    <SectionMessage v-if="loadError" appearance="error" title="Could not load departments">{{ loadError }}</SectionMessage>

    <DataTable
      :columns="columns"
      :rows="departments"
      :busy="loading"
      :per-page="10"
      :default-sort="[{ field: 'name', order: 'asc' }]"
      search-placeholder="Search departments…"
    >
      <template #cell-code="{ value }">
        <code>{{ value }}</code>
      </template>
      <template #cell-name="{ row }">
        <va-lozenge :type="row.appearance">{{ row.name }}</va-lozenge>
      </template>
      <template #cell-is_active="{ value }">
        <va-lozenge :type="value ? 'success' : 'subtle'">{{ optionLabel(lookups.statuses, value) }}</va-lozenge>
      </template>
      <template #cell-actions="{ row }">
        <span class="inline">
          <va-button size="sm" icon-before="pen" @click="openEditor(row)">Edit</va-button>
          <va-button size="sm" type="subtle" icon-before="trash" @click="confirmRemove(row, removalDetail(row))">Delete</va-button>
        </span>
      </template>
      <template #empty>
        <NoData/>
      </template>
    </DataTable>

    <CrudModal
      v-if="editing"
      entity="department"
      :fields="fields"
      :value="editing.row"
      :defaults="{ appearance: 'default', is_active: true }"
      :appearances="lookups.appearances"
      :save="saveEntity"
      @close="editing = null"
    />
  </AppPage>
</template>

<script>
import api from '../../api';
import AppPage from '../../components/Page/AppPage.vue';
import CrudModal from '../../components/Crud/CrudModal.vue';
import { crud } from '../../mixins/crud';
import { withLookups } from '../../stores/lookups';
import { errorMessage, formatDate, optionLabel } from '../../utils/format';

export default {
    components: { AppPage, CrudModal },
    mixins: [withLookups, crud({ client: api.departments, title: d => d.name, refreshLookups: true })],
    data() {
        return {
            departments: [],
            loading: false,
            loadError: '',
            fields: [
                { key: 'code', label: 'Code', required: true, placeholder: 'e.g. ENG' },
                { key: 'name', label: 'Name', required: true },
                { key: 'description', label: 'Description', type: 'textarea', wide: true },
                { key: 'appearance', label: 'Appearance', type: 'appearance', required: true },
                { key: 'is_active', label: 'Status', type: 'toggle', on: 'Active', off: 'Inactive' },
            ],
        };
    },
    computed: {
        columns() {
            return [
                { field: 'code', label: 'Code', sortable: true, width: '90px' },
                { field: 'name', label: 'Name', sortable: true, filter: { type: 'text' } },
                { field: 'description', label: 'Description' },
                { field: 'users_count', label: 'Members', sortable: true, align: 'right' },
                { field: 'positions_count', label: 'Positions', sortable: true, align: 'right', hidden: true },
                { field: 'is_active', label: 'Status', sortable: true, filter: { type: 'select', multiple: false, options: this.lookups.statuses } },
                { field: 'updated_at', label: 'Updated', sortable: true, format: formatDate },
                { field: 'actions', label: '', searchable: false, align: 'right' },
            ];
        },
    },
    mounted() {
        this.afterChange();
    },
    methods: {
        optionLabel,
        /** crud mixin hook: reload the list after any change. */
        async afterChange() {
            this.loading = true;
            this.loadError = '';
            try {
                this.departments = await api.departments.list();
            } catch (e) {
                this.loadError = errorMessage(e);
            } finally {
                this.loading = false;
            }
        },
        removalDetail(row) {
            return `${row.users_count} member(s) will be left without a department and its ${row.positions_count} position(s) are removed.`;
        },
    },
};
</script>
