<template>
  <va-minibar :theme="$root.config.theme.minibar">
    <template #top>
      <va-minibar-item :tooltip="$root.sidebar.visible ? 'Hide menu' : 'Show menu'" @click.native="toggle">
        <va-icon :type="$root.sidebar.visible ? 'times' : 'bars'" :size="iconSize"/>
      </va-minibar-item>
      <va-minibar-item
        v-for="(item, index) in $root.navigation.main"
        :key="`top-${index}`"
        :tooltip="item.label"
        :class="{ 'minibar-active': item.active }"
        @click.native="open(item, index)"
      >
        <va-icon :type="item.icon" :size="iconSize"/>
      </va-minibar-item>
    </template>

    <template #bottom>
      <va-minibar-item
        v-for="(item, index) in $root.navigation.bottom"
        :key="`bottom-${index}`"
        :tooltip="item.label"
        :class="{ 'minibar-active': item.active }"
        @click.native="open(item)"
      >
        <va-icon :type="item.icon" :size="iconSize"/>
      </va-minibar-item>
      <va-minibar-item :tooltip="`${$root.app.name} v${$root.app.version}`" @click.native="$root.showAside()">
        <va-icon type="question-circle" :size="iconSize"/>
      </va-minibar-item>
    </template>
  </va-minibar>
</template>

<script>
/**
 * Minibar built from $root.navigation (config/navigation.php).
 * Entries with groups open the sidebar on that section; entries with a URL navigate.
 */
export default {
    name: 'MiniBar',
    computed: {
        iconSize() {
            return this.$root.config.minibar.iconSize;
        },
    },
    methods: {
        toggle() {
            this.$root.showSideBar(!this.$root.sidebar.visible && this.$root.sidebarGroups.length > 0);
        },
        open(item, index) {
            if (item.groups) {
                this.$root.openSection(index);
            } else if (item.url) {
                window.location.href = item.url;
            }
        },
    },
};
</script>

<style scoped>
.minibar-active ::v-deep .va-minibar-item {
    background: rgba(255, 255, 255, 0.16);
    border-radius: 3px;
}
</style>
