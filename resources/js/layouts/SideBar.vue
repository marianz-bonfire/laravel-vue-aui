<template>
  <va-sidebar :theme="$root.sidebar.theme">
    <template v-if="groups.length">
      <va-sidebar-group
        v-for="(group, index) in groups"
        :key="index"
        :items="group.items"
        :title="group.title"
        :default-open-level="0"
        :show-toggle="$root.sidebar.showToggle"
      />
    </template>
    <va-alert v-else type="info">
      <p>Nothing to show here.</p>
    </va-alert>
  </va-sidebar>
</template>

<script>
/** Renders the groups of the minibar section that is open (see $root.sidebarGroups). */
export default {
    name: 'SideBar',
    props: {
        /** [{ title, items: [{ name, icon, route }] }] */
        groups: { type: Array, default: () => [] },
    },
};
</script>

<style>
.va-sidebar--theme-darker .va-sidebar-group-item.active,
.va-sidebar--theme-default .va-sidebar-group-item.active {
    color: #ffffff !important;
    background: #0747a6;
}

.va-sidebar--theme-darker .va-sidebar-group-item.active .va-sidebar-group-item-icon,
.va-sidebar--theme-default .va-sidebar-group-item.active .va-sidebar-group-item-icon {
    color: #ffffff !important;
}
</style>
