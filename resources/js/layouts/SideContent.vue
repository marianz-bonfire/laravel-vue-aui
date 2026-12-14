<template>
  <div class="side-content">
    <template v-if="$root.user">
      <VaUserItem :title="$root.user.name" :description="$root.user.email" :avatar-image="$root.user.avatar_url"/>
      <hr>
    </template>

    <Menu>
      <MenuSection :label="$t('label.settings')">
        <MenuItem
          v-for="link in $root.navigation.settings"
          :key="link.url"
          :active="link.active"
          @click="go(link.url)"
        >
          {{ link.label }}
        </MenuItem>
      </MenuSection>
      <MenuSection>
        <MenuItem @click="$root.logout()">
          <va-icon slot="icon-before" type="sign-out-alt"/>
          {{ $t('label.logout') }}
        </MenuItem>
      </MenuSection>
    </Menu>

    <p class="muted version">{{ $root.app.name }} · v{{ $root.app.version }}</p>
  </div>
</template>

<script>
/** Right-hand aside: signed-in user, settings links (server navigation), logout and version. */
export default {
    name: 'SideContent',
    methods: {
        go(url) {
            window.location.href = url;
        },
    },
};
</script>

<style scoped>
.side-content {
    padding: 16px;
}

.side-content hr {
    border: 0;
    border-top: 1px solid #ebecf0;
    margin: 12px 0;
}

.version {
    margin-top: 24px;
    font-size: 12px;
}
</style>
