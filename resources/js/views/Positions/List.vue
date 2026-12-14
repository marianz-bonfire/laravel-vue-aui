<template>
  <AppPage
    :title="$t('label.positions')"
    subtitle="AtlasKit Table (CSS grid, controlled sort, sticky header and first column, infinite scroll) and a Levels DataTable, both with CRUD."
    :crumbs="[{ label: $t('label.positions') }]"
  >
    <template #actions>
      <va-button type="primary" icon-before="plus" @click="positionsCrud.openEditor()">New position</va-button>
      <va-button icon-before="plus" @click="levelsCrud.openEditor()">New level</va-button>
    </template>

    <div class="positions-toolbar inline">
      <TextField class="positions-search">
        <input v-model="search" placeholder="Filter positions…" aria-label="Filter positions">
      </TextField>
      <span class="muted">{{ visible.length }} of {{ filtered.length }} loaded</span>
    </div>

    <div class="positions-table">
      <Table
        :columns="columns"
        :data="visible"
        :busy="loading"
        :sorted-by="sortedBy"
        :sorted-desc="sortedDesc"
        :infinite-scroll="visible.length < filtered.length"
        sticky-header
        sticky-left-column
        empty-text="No positions match your filter"
        @sorted="onSorted"
        @row-click="({ row }) => positionsCrud.openEditor(row)"
        @table-bottom-reached="loadMore"
      >
        <template #department="{ row }">
          <va-lozenge :type="row.department.appearance">{{ row.department.name }}</va-lozenge>
        </template>
        <template #level="{ row }">
          <va-lozenge v-if="row.level" :type="row.level.appearance">{{ row.level.name }}</va-lozenge>
        </template>
        <template #users_count="{ value }">
          <Badge :value="value"/>
        </template>
        <template #actions="{ row }">
          <va-button size="sm" type="subtle" icon-before="trash" @click.stop="positionsCrud.confirmRemove(row, `${row.users_count} member(s) will lose this position.`)"/>
        </template>
      </Table>
    </div>

    <h3 class="levels-heading">{{ $t('label.levels') }}</h3>
    <DataTable
      :columns="levelColumns"
      :rows="levels"
      :busy="levelsLoading"
      :pagination="false"
      :searchable="false"
      :column-toggle="false"
      :default-sort="[{ field: 'rank', order: 'asc' }]"
    >
      <template #cell-name="{ row }">
        <va-lozenge :type="row.appearance">{{ row.name }}</va-lozenge>
      </template>
      <template #cell-actions="{ row }">
        <span class="inline">
          <va-button size="sm" icon-before="pen" @click="levelsCrud.openEditor(row)">Edit</va-button>
          <va-button size="sm" type="subtle" icon-before="trash" @click="levelsCrud.confirmRemove(row, `${row.positions_count} position(s) will have no level.`)">Delete</va-button>
        </span>
      </template>
    </DataTable>

    <CrudModal
      v-if="positionsCrud.editing"
      entity="position"
      :fields="positionFields"
      :value="positionsCrud.editing.row"
      :save="positionsCrud.saveEntity"
      @close="positionsCrud.editing = null"
    />
    <CrudModal
      v-if="levelsCrud.editing"
      entity="level"
      :fields="levelFields"
      :value="levelsCrud.editing.row"
      :defaults="{ appearance: 'default', rank: nextRank }"
      :appearances="lookups.appearances"
      :save="levelsCrud.saveEntity"
      @close="levelsCrud.editing = null"
    />
  </AppPage>
</template>

<script>
import Vue from 'vue';
import api from '../../api';
import AppPage from '../../components/Page/AppPage.vue';
import CrudModal from '../../components/Crud/CrudModal.vue';
import { crud } from '../../mixins/crud';
import { withLookups } from '../../stores/lookups';

const PAGE = 12;

/** Two entities on one page: each gets its own instance of the shared crud mixin. */
function crudController(options, afterChange) {
    return new Vue({
        mixins: [crud(options)],
        methods: { afterChange },
    });
}

export default {
    components: { AppPage, CrudModal },
    mixins: [withLookups],
    data() {
        return {
            positions: [],
            levels: [],
            loading: false,
            levelsLoading: false,
            search: '',
            sortedBy: 'title',
            sortedDesc: false,
            limit: PAGE,
            positionsCrud: crudController({ client: api.positions, title: p => p.title, refreshLookups: true }, () => this.loadPositions()),
            levelsCrud: crudController({ client: api.levels, title: l => l.name, refreshLookups: true }, () => Promise.all([this.loadLevels(), this.loadPositions()])),
            columns: [
                { id: 'title', name: 'Title', sortable: true, minWidth: 220 },
                { id: 'department', name: 'Department', sortable: true, minWidth: 160 },
                { id: 'level', name: 'Level', sortable: true, width: 140 },
                { id: 'users_count', name: 'People', sortable: true, width: 110 },
                { id: 'actions', name: '', width: 70, minWidth: 70 },
            ],
            levelColumns: [
                { field: 'rank', label: 'Rank', sortable: true, width: '80px' },
                { field: 'name', label: 'Name', sortable: true },
                { field: 'positions_count', label: 'Positions', sortable: true, align: 'right' },
                { field: 'actions', label: '', align: 'right' },
            ],
            levelFields: [
                { key: 'name', label: 'Name', required: true },
                { key: 'rank', label: 'Rank (sort order)', type: 'number', required: true },
                { key: 'appearance', label: 'Appearance', type: 'appearance', required: true, wide: true },
            ],
        };
    },
    computed: {
        positionFields() {
            return [
                { key: 'title', label: 'Title', required: true, wide: true },
                { key: 'department_id', label: 'Department', type: 'select', required: true, options: this.lookups.departments },
                { key: 'level_id', label: 'Level', type: 'select', options: this.lookups.levels },
            ];
        },
        nextRank() {
            return this.levels.reduce((max, l) => Math.max(max, l.rank), 0) + 10;
        },
        filtered() {
            const term = this.search.trim().toLowerCase();
            const rows = term
                ? this.positions.filter(p => [p.title, p.department.name, p.level && p.level.name].join(' ').toLowerCase().includes(term))
                : this.positions;
            const key = {
                title: p => p.title,
                department: p => p.department.name,
                level: p => (p.level ? p.level.rank : -1), // ranks come from the levels table
                users_count: p => p.users_count,
            }[this.sortedBy];
            const dir = this.sortedDesc ? -1 : 1;
            return [...rows].sort((a, b) => {
                const x = key(a);
                const y = key(b);
                return (typeof x === 'number' ? x - y : String(x).localeCompare(String(y))) * dir;
            });
        },
        visible() {
            return this.filtered.slice(0, this.limit);
        },
    },
    watch: {
        search() {
            this.limit = PAGE;
        },
    },
    mounted() {
        this.loadPositions();
        this.loadLevels();
    },
    beforeDestroy() {
        this.positionsCrud.$destroy();
        this.levelsCrud.$destroy();
    },
    methods: {
        async loadPositions() {
            this.loading = true;
            try {
                this.positions = await api.positions.list();
            } finally {
                this.loading = false;
            }
        },
        async loadLevels() {
            this.levelsLoading = true;
            try {
                this.levels = await api.levels.list();
            } finally {
                this.levelsLoading = false;
            }
        },
        onSorted({ id, desc }) {
            this.sortedBy = id;
            this.sortedDesc = desc;
            this.limit = PAGE;
        },
        /** Reveals the next slice; `done` re-arms the table's IntersectionObserver. */
        loadMore(done) {
            this.limit += PAGE;
            this.$nextTick(done);
        },
    },
};
</script>

<style scoped>
.positions-search {
    width: 280px;
}

.positions-toolbar {
    margin-bottom: 12px;
}

.positions-table {
    height: 420px;
    border: 1px solid #dfe1e6;
    border-radius: 3px;
}

.levels-heading {
    margin: 32px 0 12px;
}
</style>
