<template>
  <div class="dt">
    <!-- Toolbar -->
    <div class="dt-toolbar">
      <div class="dt-toolbar-left">
        <va-input
          v-if="searchable"
          v-model="search"
          class="dt-search"
          icon="search"
          width="md"
          clearable
          :placeholder="searchPlaceholder"
        />
        <va-button
          v-if="activeFilterCount"
          type="subtle"
          icon-before="filter"
          @click="resetFilters"
        >
          Reset filters ({{ activeFilterCount }})
        </va-button>
        <template v-if="selectable && selectedCount">
          <va-lozenge type="info">{{ selectedCount }} selected</va-lozenge>
          <va-button type="subtle" @click="clearSelection">Clear</va-button>
        </template>
        <slot
          name="toolbar"
          :selected="selectedRows"
          :clear-selection="clearSelection"
          :reload="reload"
        />
      </div>
      <div class="dt-toolbar-right">
        <slot name="actions" :selected="selectedRows" :reload="reload"/>
        <va-button
          v-if="isServer"
          icon-before="sync-alt"
          :disabled="loading"
          @click="reload"
        >
          Refresh
        </va-button>
        <Dropdown
          v-if="columnToggle"
          label="Columns"
          placement="bottom-end"
          :close-on-click="false"
        >
          <div class="dt-column-menu">
            <Checkbox
              v-for="column in columns"
              :key="column.field"
              :checked="!hiddenFields.includes(column.field)"
              :disabled="visibleColumns.length === 1 && !hiddenFields.includes(column.field)"
              @input="toggleColumn(column.field, $event)"
            >
              {{ column.label }}
            </Checkbox>
          </div>
        </Dropdown>
      </div>
    </div>

    <!-- Table -->
    <div ref="scroll" :class="['dt-scroll', { 'dt-scroll-x': overflowing }]">
      <va-table :hover="true" size="lg" class="dt-table">
        <table>
          <thead>
            <tr>
              <th v-if="selectable" class="dt-check">
                <Checkbox
                  :checked="pageAllSelected"
                  :indeterminate="pageSomeSelected"
                  :disabled="!pageRows.length"
                  aria-label="Select all rows on this page"
                  @input="togglePage"
                />
              </th>
              <th
                v-for="column in visibleColumns"
                :key="column.field"
                :class="['dt-th', `dt-align-${column.align || 'left'}`, { 'dt-sortable': column.sortable }]"
                :style="column.width ? { width: column.width } : null"
                :aria-sort="ariaSort(column)"
                :tabindex="column.sortable ? 0 : undefined"
                @click="column.sortable && toggleSort(column, $event)"
                @keydown.enter.prevent="column.sortable && toggleSort(column, $event)"
              >
                <slot :name="`header-${column.field}`" :column="column">
                  {{ column.label }}
                </slot>
                <span v-if="column.sortable" class="dt-sort-icon" aria-hidden="true">
                  <va-icon :type="sortIcon(column)" size="11px"/>
                  <sup v-if="multiSort && sortIndex(column) > -1 && sort.length > 1">{{ sortIndex(column) + 1 }}</sup>
                </span>
              </th>
            </tr>
            <tr v-if="hasFilters" class="dt-filters">
              <th v-if="selectable"/>
              <th v-for="column in visibleColumns" :key="`f-${column.field}`">
                <template v-if="column.filter">
                  <va-select
                    v-if="column.filter.type === 'select'"
                    v-model="filters[column.field]"
                    :options="column.filter.options || []"
                    :multiple="column.filter.multiple !== false"
                    :placeholder="column.filter.placeholder || 'Any'"
                    size="sm"
                  />
                  <va-input
                    v-else-if="column.filter.type === 'date'"
                    v-model="filters[column.field]"
                    type="date"
                    size="sm"
                    clearable
                  />
                  <va-input
                    v-else
                    v-model="filters[column.field]"
                    :placeholder="column.filter.placeholder || 'Filter'"
                    size="sm"
                    clearable
                  />
                </template>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(row, index) in pageRows"
              :key="keyOf(row, index)"
              :class="{ 'dt-row-selected': isSelected(row), 'dt-row-clickable': !!$listeners['row-click'] }"
              @click="$emit('row-click', row)"
            >
              <td v-if="selectable" class="dt-check" @click.stop>
                <Checkbox
                  :checked="isSelected(row)"
                  :aria-label="`Select row ${index + 1}`"
                  @input="toggleRow(row, $event)"
                />
              </td>
              <td
                v-for="column in visibleColumns"
                :key="column.field"
                :class="`dt-align-${column.align || 'left'}`"
              >
                <slot
                  :name="`cell-${column.field}`"
                  :row="row"
                  :value="valueOf(row, column)"
                  :column="column"
                >
                  {{ display(row, column) }}
                </slot>
              </td>
            </tr>
            <tr v-if="!pageRows.length && !loading">
              <td :colspan="colspan" class="dt-empty">
                <slot name="empty">
                  {{ emptyText }}
                </slot>
              </td>
            </tr>
          </tbody>
        </table>
      </va-table>
      <div v-if="loading" class="dt-loading">
        <Spinner size="large"/>
      </div>
    </div>

    <!-- Footer -->
    <div v-if="pagination" class="dt-footer">
      <div class="dt-info muted">
        <template v-if="total">Showing {{ rangeStart }}–{{ rangeEnd }} of {{ total }}</template>
        <template v-else>No records</template>
        <template v-if="!isServer && total !== rows.length"> (filtered from {{ rows.length }})</template>
      </div>
      <div class="dt-pager">
        <span class="muted">Rows per page</span>
        <select v-model.number="perPageValue" class="dt-per-page" aria-label="Rows per page">
          <option v-for="n in perPageOptions" :key="n" :value="n">{{ n }}</option>
        </select>
        <va-button-group>
          <va-button :disabled="page <= 1" aria-label="First page" @click="goTo(1)"><va-icon type="angle-double-left"/></va-button>
          <va-button :disabled="page <= 1" aria-label="Previous page" @click="goTo(page - 1)"><va-icon type="angle-left"/></va-button>
          <va-button
            v-for="p in pageButtons"
            :key="p"
            :type="p === page ? 'primary' : 'default'"
            :aria-current="p === page ? 'page' : undefined"
            @click="goTo(p)"
          >
            {{ p }}
          </va-button>
          <va-button :disabled="page >= pageCount" aria-label="Next page" @click="goTo(page + 1)"><va-icon type="angle-right"/></va-button>
          <va-button :disabled="page >= pageCount" aria-label="Last page" @click="goTo(pageCount)"><va-icon type="angle-double-right"/></va-button>
        </va-button-group>
      </div>
    </div>
  </div>
</template>

<script>
import debounce from 'lodash/debounce';
import get from 'lodash/get';
import Checkbox from '../AtlasKit/components/Checkbox/Checkbox.vue';
import Dropdown from '../AtlasKit/components/Dropdown/Dropdown.vue';
import Spinner from '../AtlasKit/components/Spinner/Spinner.vue';

const isEmptyFilter = value => value === undefined || value === null || value === ''
    || (Array.isArray(value) && value.length === 0);

/** Null-safe comparison: numbers numerically, everything else with a natural, case-insensitive string compare. */
function compare(a, b) {
    if (a === b) return 0;
    if (a === null || a === undefined || a === '') return 1;
    if (b === null || b === undefined || b === '') return -1;
    if (typeof a === 'number' && typeof b === 'number') return a - b;
    if (typeof a === 'boolean' && typeof b === 'boolean') return a === b ? 0 : (a ? -1 : 1);
    return String(a).localeCompare(String(b), undefined, { numeric: true, sensitivity: 'base' });
}

/**
 * Data table built on vue-atlas + AtlasKit (no Bootstrap / jQuery).
 *
 * Client mode: pass `rows`; searching, filtering, sorting and paging happen in the browser.
 * Server mode: pass `fetch(query) => Promise<{ data, total }>`; query is
 *   { page, per_page, search, filters: { field: value }, sort: [{ field, order }] }.
 *
 * columns: [{
 *   field, label, sortable?, align?: 'left'|'center'|'right', width?, hidden?,
 *   format?: (value, row) => string,
 *   filter?: { type: 'text'|'select'|'date', options?: [{ value, label }], multiple?, placeholder? }
 * }]
 */
export default {
    name: 'DataTable',
    components: { Checkbox, Dropdown, Spinner },
    props: {
        columns: { type: Array, required: true },
        rows: { type: Array, default: () => [] },
        fetch: { type: Function, default: null },
        rowKey: { type: [String, Function], default: 'id' },
        selectable: { type: Boolean, default: false },
        searchable: { type: Boolean, default: true },
        searchPlaceholder: { type: String, default: 'Search…' },
        multiSort: { type: Boolean, default: false },
        defaultSort: { type: Array, default: () => [] },
        pagination: { type: Boolean, default: true },
        perPage: { type: Number, default: 15 },
        perPageOptions: { type: Array, default: () => [10, 15, 25, 50, 100] },
        columnToggle: { type: Boolean, default: true },
        busy: { type: Boolean, default: false },
        emptyText: { type: String, default: 'No results found' },
        debounce: { type: Number, default: 300 },
    },
    data() {
        return {
            search: '',
            filters: this.initialFilters(),
            sort: this.defaultSort.map(s => ({ ...s })),
            page: 1,
            perPageValue: this.perPage,
            hiddenFields: this.columns.filter(c => c.hidden).map(c => c.field),
            selected: {}, // key -> row, kept across pages
            serverRows: [],
            serverTotal: 0,
            fetching: false,
            requestId: 0,
            overflowing: false,
        };
    },
    computed: {
        isServer() {
            return typeof this.fetch === 'function';
        },
        loading() {
            return this.busy || this.fetching;
        },
        visibleColumns() {
            return this.columns.filter(c => !this.hiddenFields.includes(c.field));
        },
        hasFilters() {
            return this.visibleColumns.some(c => c.filter);
        },
        colspan() {
            return this.visibleColumns.length + (this.selectable ? 1 : 0);
        },
        activeFilters() {
            return Object.fromEntries(Object.entries(this.filters).filter(([, v]) => !isEmptyFilter(v)));
        },
        activeFilterCount() {
            return Object.keys(this.activeFilters).length + (this.search ? 1 : 0);
        },
        query() {
            return {
                page: this.page,
                per_page: this.perPageValue,
                search: this.search || undefined,
                filters: this.activeFilters,
                sort: this.sort,
            };
        },
        // --- client mode pipeline ---
        filteredRows() {
            if (this.isServer) return this.serverRows;
            const term = this.search.trim().toLowerCase();
            const filters = Object.entries(this.activeFilters);
            const searchable = this.columns.filter(c => c.searchable !== false);

            const rows = this.rows.filter((row) => {
                if (term && !searchable.some(c => String(this.display(row, c)).toLowerCase().includes(term))) {
                    return false;
                }
                return filters.every(([field, wanted]) => {
                    const column = this.columns.find(c => c.field === field);
                    const value = this.valueOf(row, column);
                    switch (column.filter.type) {
                    case 'select':
                        return [].concat(wanted).map(String).includes(String(value));
                    case 'date':
                        return String(value || '').startsWith(wanted);
                    default:
                        return String(this.display(row, column)).toLowerCase().includes(String(wanted).toLowerCase());
                    }
                });
            });

            if (!this.sort.length) return rows;
            return rows
                .map((row, i) => ({ row, i }))
                .sort((x, y) => {
                    for (const { field, order } of this.sort) {
                        const column = this.columns.find(c => c.field === field) || { field };
                        const result = compare(this.valueOf(x.row, column), this.valueOf(y.row, column));
                        if (result !== 0) return order === 'desc' ? -result : result;
                    }
                    return x.i - y.i; // stable
                })
                .map(({ row }) => row);
        },
        total() {
            return this.isServer ? this.serverTotal : this.filteredRows.length;
        },
        pageCount() {
            return this.pagination ? Math.max(1, Math.ceil(this.total / this.perPageValue)) : 1;
        },
        pageRows() {
            if (this.isServer || !this.pagination) return this.filteredRows;
            const start = (this.page - 1) * this.perPageValue;
            return this.filteredRows.slice(start, start + this.perPageValue);
        },
        rangeStart() {
            return this.total ? (this.page - 1) * this.perPageValue + 1 : 0;
        },
        rangeEnd() {
            return Math.min(this.page * this.perPageValue, this.total);
        },
        pageButtons() {
            const span = 5;
            let start = Math.max(1, this.page - Math.floor(span / 2));
            const end = Math.min(this.pageCount, start + span - 1);
            start = Math.max(1, end - span + 1);
            return Array.from({ length: end - start + 1 }, (_, i) => start + i);
        },
        // --- selection ---
        selectedRows() {
            return Object.values(this.selected);
        },
        selectedCount() {
            return this.selectedRows.length;
        },
        pageSelectedCount() {
            return this.pageRows.filter(row => this.isSelected(row)).length;
        },
        pageAllSelected() {
            return this.pageRows.length > 0 && this.pageSelectedCount === this.pageRows.length;
        },
        pageSomeSelected() {
            return this.pageSelectedCount > 0 && !this.pageAllSelected;
        },
    },
    watch: {
        search() {
            this.onCriteriaChange();
        },
        filters: {
            deep: true,
            handler() {
                this.onCriteriaChange();
            },
        },
        perPageValue() {
            this.page = 1;
            this.loadDebounced.cancel();
            this.load();
        },
        // Keep the current page valid when the data shrinks (e.g. after a delete or a filter).
        pageCount(count) {
            if (this.page > count) this.goTo(count);
        },
        rows() {
            if (!this.isServer) this.pruneSelection(this.rows);
        },
        selectedRows(rows) {
            this.$emit('selection-change', rows);
        },
    },
    created() {
        this.loadDebounced = debounce(this.load, this.debounce);
    },
    mounted() {
        this.load();
        // Scroll horizontally only when the table is really wider than its box: an
        // overflow container would otherwise clip the filter/cell dropdown menus.
        this.resizeObserver = new ResizeObserver(this.measureOverflow);
        this.resizeObserver.observe(this.$refs.scroll);
        this.resizeObserver.observe(this.$refs.scroll.querySelector('table'));
    },
    beforeDestroy() {
        this.loadDebounced.cancel();
        this.resizeObserver.disconnect();
    },
    methods: {
        measureOverflow() {
            const box = this.$refs.scroll;
            this.overflowing = box.querySelector('table').scrollWidth > box.clientWidth + 1;
        },
        initialFilters() {
            return Object.fromEntries(this.columns.filter(c => c.filter)
                .map(c => [c.field, c.filter.type === 'select' && c.filter.multiple !== false ? [] : '']));
        },
        keyOf(row, index) {
            if (typeof this.rowKey === 'function') return this.rowKey(row);
            const key = get(row, this.rowKey);
            return key === undefined ? `row-${index}` : key;
        },
        valueOf(row, column) {
            return column.value ? column.value(row) : get(row, column.field);
        },
        display(row, column) {
            const value = this.valueOf(row, column);
            if (column.format) return column.format(value, row);
            return value === null || value === undefined ? '' : value;
        },
        // --- sorting ---
        sortIndex(column) {
            return this.sort.findIndex(s => s.field === column.field);
        },
        sortIcon(column) {
            const entry = this.sort[this.sortIndex(column)];
            if (!entry) return 'sort';
            return entry.order === 'asc' ? 'sort-up' : 'sort-down';
        },
        ariaSort(column) {
            if (!column.sortable) return undefined;
            const entry = this.sort[this.sortIndex(column)];
            if (!entry) return 'none';
            return entry.order === 'asc' ? 'ascending' : 'descending';
        },
        /** Click: asc -> desc -> off. With multiSort, Shift+click adds the column to the existing sort. */
        toggleSort(column, event) {
            const index = this.sortIndex(column);
            const current = this.sort[index];
            const next = !current ? 'asc' : (current.order === 'asc' ? 'desc' : null);
            const additive = this.multiSort && event && event.shiftKey;

            let sort = additive ? this.sort.filter(s => s.field !== column.field) : [];
            if (next) {
                const entry = { field: column.field, order: next };
                sort = additive && index > -1
                    ? [...this.sort.slice(0, index), entry, ...this.sort.slice(index + 1)]
                    : [...sort, entry];
            }
            this.sort = sort;
            this.page = 1;
            this.$emit('sort-change', this.sort);
            this.load();
        },
        // --- paging / loading ---
        goTo(page) {
            const target = Math.min(Math.max(1, page), this.pageCount);
            if (target === this.page) return;
            this.page = target;
            this.load();
        },
        onCriteriaChange() {
            this.page = 1;
            this.$emit('filter-change', { search: this.search, filters: this.activeFilters });
            if (this.isServer) {
                this.loadDebounced();
            }
        },
        resetFilters() {
            this.search = '';
            this.filters = this.initialFilters();
        },
        async load() {
            if (!this.isServer) return;
            const id = ++this.requestId;
            this.fetching = true;
            try {
                const { data, total } = await this.fetch(this.query);
                if (id !== this.requestId) return; // a newer request superseded this one
                this.serverRows = data;
                this.serverTotal = total;
            } catch (error) {
                if (id === this.requestId) this.$emit('error', error);
            } finally {
                if (id === this.requestId) this.fetching = false;
            }
        },
        /** Re-run the current query (server mode). */
        reload() {
            return this.load();
        },
        // --- selection ---
        isSelected(row) {
            return Object.prototype.hasOwnProperty.call(this.selected, this.keyOf(row));
        },
        toggleRow(row, checked) {
            const key = this.keyOf(row);
            if (checked) {
                this.$set(this.selected, key, row);
            } else {
                this.$delete(this.selected, key);
            }
        },
        togglePage(checked) {
            // Indeterminate counts as "select the rest".
            const select = checked || this.pageSomeSelected;
            this.pageRows.forEach(row => this.toggleRow(row, select));
        },
        clearSelection() {
            this.selected = {};
        },
        pruneSelection(rows) {
            const keys = new Set(rows.map((row, i) => this.keyOf(row, i)));
            Object.keys(this.selected).forEach((key) => {
                if (!keys.has(key) && !keys.has(Number(key))) this.$delete(this.selected, key);
            });
        },
        toggleColumn(field, visible) {
            this.hiddenFields = visible
                ? this.hiddenFields.filter(f => f !== field)
                : [...this.hiddenFields, field];
        },
    },
};
</script>

<style lang="scss" scoped>
.dt {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.dt-toolbar,
.dt-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.dt-toolbar-left,
.dt-toolbar-right,
.dt-pager {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.dt-column-menu {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 8px 12px;
    min-width: 180px;
}

.dt-scroll {
    position: relative;
    min-height: 120px;
}

.dt-scroll-x {
    overflow-x: auto;
}

.dt-table {
    margin: 0;

    table {
        width: 100%;
    }

    th,
    td {
        white-space: nowrap;
        vertical-align: middle;
    }
}

.dt-th {
    user-select: none;
}

.dt-sortable {
    cursor: pointer;

    &:hover,
    &:focus-visible {
        background: #f4f5f7;
        outline: none;
    }
}

.dt-sort-icon {
    margin-left: 6px;
    color: #6b778c;

    sup {
        font-size: 9px;
        margin-left: 1px;
    }
}

.dt-filters th {
    padding-top: 0 !important;
    font-weight: normal;
}

.dt-check {
    width: 36px;
}

.dt-align-center {
    text-align: center !important;
}

.dt-align-right {
    text-align: right !important;
}

.dt-row-selected {
    background: #deebff;
}

.dt-row-clickable {
    cursor: pointer;
}

.dt-empty {
    text-align: center !important;
    padding: 32px 8px !important;
    color: #6b778c;
}

.dt-loading {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.6);
    z-index: 5;
}

.dt-per-page {
    height: 32px;
    border: 2px solid #dfe1e6;
    border-radius: 3px;
    background: #fafbfc;
    padding: 0 6px;
}
</style>
