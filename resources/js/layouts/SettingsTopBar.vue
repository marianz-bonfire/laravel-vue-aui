<template>
  <va-topbar :theme="$root.config.theme.topbar">
    <div slot="left" class="inline">
      <a class="brand" :href="home">
        <img src="/images/aui.png" height="36" alt="">
        <span>{{ $root.app.name }}</span>
      </a>
      <LinkButton type="primary-dark" icon-before="arrow-left" :href="home">{{ $t('label.dashboard') }}</LinkButton>
      <span class="divider"/>
      <!-- Tabs: config/navigation.php "settings" -->
      <LinkButton
        v-for="tab in $root.navigation.settings"
        :key="tab.url"
        class="tab"
        type="primary-dark"
        :focused="tab.active"
        :href="tab.url"
      >
        {{ tab.label }}
      </LinkButton>
    </div>
    <div slot="right" class="inline">
      <span v-if="$root.user" class="muted-light">{{ $root.user.name }}</span>
      <Avatar v-if="$root.user" size="small" :avatar="$root.user.avatar_url" presence="online"/>
      <va-button type="primary-dark" round @click="$root.logout()">
        <va-icon type="sign-out-alt" size="1.1em"/>
      </va-button>
    </div>
  </va-topbar>
</template>

<script>
import { route } from '../api';

/** Top bar of the settings area; its tabs come from the server navigation. */
export default {
    name: 'SettingsTopBar',
    computed: {
        home() {
            return route('dashboard');
        },
    },
};
</script>

<style scoped>
.brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0 16px 0 8px;
    font-weight: 700;
    color: inherit;
    text-decoration: none;
}

.divider {
    width: 1px;
    height: 24px;
    margin: 0 12px;
    background: rgba(255, 255, 255, 0.3);
}

.tab {
    margin-right: 4px;
}

.muted-light {
    opacity: 0.85;
    margin-right: 8px;
}
</style>
