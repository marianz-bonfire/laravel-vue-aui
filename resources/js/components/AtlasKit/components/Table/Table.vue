<template>
  <div
    class="ak-table-wrapper"
    :aria-busy="busy ? 'true' : 'false'"
  >
    <table
      class="ak-table"
      :style="gridStyle"
    >
      <thead>
        <tr class="ak-table-header-row">
          <TableHeaderCell
            v-for="(column, index) in columns"
            :key="column.id"
            :column="column"
            :sticky-left="stickyLeftColumn && index === 0"
            :sticky-right="stickyRightColumn && index === (columns.length - 1)"
            :sticky-header="stickyHeader"
            :sorted="sortedBy === column.id"
            :sorted-desc="sortedDesc"
            @sorted="onSorted(column)"
          >
            <template
              v-if="$scopedSlots[headerSlotName(column.id)]"
              #default="props"
            >
              <slot
                :name="headerSlotName(column.id)"
                v-bind="props"
              />
            </template>
          </TableHeaderCell>
        </tr>
      </thead>
      <tbody>
        <TableRow
          v-for="(row, rowIndex) in data"
          :key="keyFor(row, rowIndex)"
          :columns="columns"
          :row="row"
          :sticky-right="stickyRightColumn"
          :sticky-left="stickyLeftColumn"
          :clickable="!!$listeners['row-click']"
          @click="onRowClick(row, $event)"
        >
          <template
            v-for="column in cellSlotColumns"
            #[column.id]="props"
          >
            <slot
              :name="column.id"
              v-bind="props"
            />
          </template>
        </TableRow>
        <tr
          v-if="!data.length && !busy"
          class="ak-table-empty-row"
        >
          <td class="ak-table-empty">
            <slot name="empty">
              {{ emptyText }}
            </slot>
          </td>
        </tr>
      </tbody>
      <tfoot v-if="infiniteScroll">
        <tr>
          <td
            ref="infinite-scroll-loader"
            class="ak-table-infinite-loader"
          >
            <Spinner size="small"/>
          </td>
        </tr>
      </tfoot>
    </table>
    <div
      v-if="busy"
      class="ak-table-busy"
    >
      <Spinner/>
    </div>
  </div>
</template>

<script>
    import TableHeaderCell from './TableHeaderCell';
    import TableRow from './TableRow';
    import Spinner from '../Spinner/Spinner';

    function withPxSuffix(value) {
        return typeof value === 'number' ? `${value}px` : value;
    }

    /**
     * CSS-grid based table.
     *
     * columns: [{ id, name, sortable?, width?, minWidth? }]
     * Cell slot:   #<column.id>="{ row, value }"
     * Header slot: #header-<column.id>="{ sorted, sortedDesc, sortable }"
     * Sorting is controlled: listen to @sorted and pass sorted-by / sorted-desc back.
     */
    export default {
        name: 'Table',
        components: { TableHeaderCell, TableRow, Spinner },
        props: {
            columns: {
                type: Array,
                required: true
            },
            data: {
                type: Array,
                default: () => ([])
            },
            // Property used as the v-for key; rows without it fall back to their index.
            rowKey: {
                type: [String, Function],
                default: 'id'
            },
            stickyHeader: {
                type: Boolean,
                default: false
            },
            stickyLeftColumn: {
                type: Boolean,
                default: false
            },
            stickyRightColumn: {
                type: Boolean,
                default: false
            },
            defaultColumnMinWidth: {
                type: [String, Number],
                default: 150
            },
            defaultColumnWidth: {
                type: [String, Number],
                default: '1fr'
            },
            infiniteScroll: {
                type: Boolean,
                default: false
            },
            busy: {
                type: Boolean,
                default: false
            },
            sortedBy: {
                type: String,
                default: undefined
            },
            sortedDesc: {
                type: Boolean,
                default: false
            },
            emptyText: {
                type: String,
                default: 'No data to display'
            }
        },
        data() {
            return {
                observer: undefined
            };
        },
        computed: {
            gridStyle() {
                return {
                    gridTemplateColumns: this.columns.map((column) => {
                        const width = column.width || this.defaultColumnWidth;
                        // "fr" is not a valid minmax() minimum (it would invalidate the whole template).
                        const fixedWidth = column.width && !String(column.width).endsWith('fr') ? column.width : undefined;
                        const minWidth = column.minWidth || fixedWidth || this.defaultColumnMinWidth;
                        return `minmax(${withPxSuffix(minWidth)}, ${withPxSuffix(width)})`;
                    }).join(' ')
                };
            },
            // Only forward cell slots the parent actually provided, so TableRowCell's default rendering is kept otherwise.
            cellSlotColumns() {
                return this.columns.filter(column => this.$scopedSlots[column.id]);
            }
        },
        watch: {
            infiniteScroll() {
                this.$nextTick(this.createObserver);
            }
        },
        mounted() {
            this.createObserver();
        },
        beforeDestroy() {
            this.destroyObserver();
        },
        methods: {
            headerSlotName(columnId) {
                return `header-${columnId}`;
            },
            keyFor(row, index) {
                if (typeof this.rowKey === 'function') return this.rowKey(row, index);
                return row[this.rowKey] !== undefined ? row[this.rowKey] : `row-${index}`;
            },
            onRowClick(row, event) {
                this.$emit('row-click', { row, event });
            },
            destroyObserver() {
                if (this.observer) {
                    this.observer.disconnect();
                    this.observer = undefined;
                }
            },
            createObserver() {
                this.destroyObserver();
                const loader = this.$refs['infinite-scroll-loader'];
                if (!this.infiniteScroll || !loader || typeof IntersectionObserver === 'undefined') {
                    return;
                }
                this.observer = new IntersectionObserver((entries) => {
                    if (entries[0].isIntersecting) {
                        // Stop observing until the parent signals that more rows were loaded.
                        this.destroyObserver();
                        this.$emit('table-bottom-reached', () => this.$nextTick(this.createObserver));
                    }
                });
                this.observer.observe(loader);
            },
            onSorted(column) {
                this.$emit('sorted', { id: column.id, desc: this.sortedBy === column.id ? !this.sortedDesc : false });
            }
        }
    };
</script>

<style scoped>
    .ak-table-wrapper {
        display: flex;
        flex-direction: column;
        width: 100%;
        height: 100%;
        overflow: hidden;
        position: relative;
    }

    .ak-table {
        display: grid;
        height: 100%;
        width: 100%;
        margin: 0;
        border-collapse: collapse;
        box-sizing: border-box;
        grid-auto-rows: min-content;
        position: relative;
        overflow: auto;
    }

    .ak-table tbody, .ak-table thead, .ak-table tfoot,
    .ak-table-header-row, .ak-table-empty-row, .ak-table tfoot tr {
        display: contents;
    }

    .ak-table-empty,
    .ak-table-infinite-loader {
        grid-column: 1 / -1;
        box-sizing: border-box;
        display: flex;
        justify-content: center;
        padding: 24px 16px;
        color: var(--ds-text-subtlest, #6B778C);
    }

    .ak-table-infinite-loader {
        padding: 5px;
    }

    .ak-table-busy {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.5);
        z-index: 200;
    }
</style>
