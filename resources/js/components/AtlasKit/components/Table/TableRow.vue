<template>
  <tr
    class="table-row"
    :clickable="clickable"
    @click="onClick"
  >
    <TableRowCell
      v-for="(column, index) in columns"
      :key="column.id"
      :value="row[column.id]"
      :sticky-left="stickyLeft && index === 0"
      :sticky-right="stickyRight && index === (columns.length - 1)"
    >
      <template
        v-if="$scopedSlots[column.id]"
        #default="props"
      >
        <slot
          :name="column.id"
          :row="row"
          v-bind="props"
        />
      </template>
    </TableRowCell>
  </tr>
</template>

<script>
    import TableRowCell from './TableRowCell';

    export default {
        name: 'TableRow',
        components: { TableRowCell },
        props: {
            columns: {
                type: Array,
                required: true
            },
            row: {
                type: Object,
                default: () => ({})
            },
            stickyLeft: {
                type: Boolean,
                default: false
            },
            stickyRight: {
                type: Boolean,
                default: false
            },
            clickable: {
                type: Boolean,
                default: false
            }
        },
        methods: {
            onClick(event) {
                this.$emit('click', event);
            }
        }
    };
</script>

<style scoped>
    .table-row {
        display: contents;
    }

    .table-row:hover > .table-row-cell {
        background-color: var(--ds-surface-hovered, rgb(250, 251, 252));
    }

    .table-row[clickable] > .table-row-cell {
        cursor: pointer;
    }
</style>
