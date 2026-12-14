<template>
  <span v-if="priority" class="priority" :title="`Priority: ${priority.name}`">
    <va-icon :type="priority.icon" :color="priority.color" size="13px"/>
    <span v-if="!iconOnly">{{ priority.name }}</span>
  </span>
  <span v-else class="muted">—</span>
</template>

<script>
/** A priority as its icon and colour (both data: IssuePriority) plus its name. */
export default {
    name: 'PriorityLabel',
    props: {
        /** @type {import('vue').PropOptions<import('../../api').IssuePriority|null>} */
        priority: { type: Object, default: null },
        iconOnly: { type: Boolean, default: false },
    },
};
</script>

<style scoped>
.priority {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}
</style>
