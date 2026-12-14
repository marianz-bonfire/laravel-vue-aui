<template>
  <va-topbar :theme="$root.config.theme.topbar">
    <div slot="left" class="inline">
      <a class="brand" :href="home">
        <img src="/images/aui.png" height="36" alt="">
        <span>{{ $root.app.name }}</span>
      </a>

      <!-- Quick navigation: every page of config/navigation.php, grouped -->
      <va-dropdown class="topbar-menu">
        <div slot="trigger">
          <va-button :type="buttonTheme">
            Go to <va-icon type="angle-down" margin="0 0 0 8px"/>
          </va-button>
        </div>
        <div class="menu-panel">
          <template v-for="(section, index) in sections">
            <MenuSection :key="`s-${index}`" :label="section.title"/>
            <li v-for="link in section.links" :key="link.url" :class="{ 'menu-active': link.active }">
              <a :href="link.url"><va-icon :type="link.icon || 'circle'" margin="0 8px 0 0"/>{{ link.label }}</a>
            </li>
          </template>
        </div>
      </va-dropdown>
    </div>

    <div slot="right" class="inline">
      <!-- People search: live results from the users API -->
      <va-typeahead
        key="user-search"
        icon="search"
        icon-style="solid"
        placeholder="Find a person…"
        :debounce="300"
        :items="results"
        :limit="8"
        :on-hit="openUser"
        :width="searchFocused ? 'xl' : 'md'"
        clearable
        @change="search"
        @focus="searchFocused = true"
        @blur="searchFocused = false"
      >
        <template #item="{ item }">
          <span class="inline">
            <Avatar size="xsmall" :avatar="item.avatar_url"/>
            <span>{{ item.name }} <span class="muted">· {{ item.email }}</span></span>
          </span>
        </template>
      </va-typeahead>

      <va-dropdown v-if="user" class="topbar-menu" position="bottom-right">
        <div slot="trigger" class="account-trigger">
          <Avatar size="small" :avatar="user.avatar_url"/>
        </div>
        <div class="menu-panel">
          <MenuSection :label="$t('label.account')"/>
          <VaUserItem :title="user.name" :description="user.email" :avatar-image="user.avatar_url"/>
          <hr>
          <li v-for="link in $root.navigation.settings" :key="link.url">
            <a :href="link.url">{{ link.label }}</a>
          </li>
          <hr>
          <li><a href="#" @click.prevent="$root.logout()"><va-icon type="sign-out-alt" margin="0 8px 0 0"/>{{ $t('label.logout') }}</a></li>
        </div>
      </va-dropdown>

      <va-button :type="buttonTheme" round @click="$root.showAside()">
        <va-icon type="info-circle" size="1.25em"/>
      </va-button>
    </div>
  </va-topbar>
</template>

<script>
import api, { route } from '../api';
import { errorMessage } from '../utils/format';

/** Top bar: brand, quick navigation (server navigation), people search (users API) and account menu. */
export default {
    name: 'TopBar',
    data() {
        return {
            results: [],
            searchFocused: false,
            requestId: 0,
        };
    },
    computed: {
        user() {
            return this.$root.user;
        },
        home() {
            return route('dashboard');
        },
        buttonTheme() {
            return 'primary-dark';
        },
        /** Flatten navigation.main into titled sections of links. */
        sections() {
            const top = { title: this.$root.app.name, links: [] };
            const sections = [top];
            this.$root.navigation.main.forEach(item => {
                if (item.url) top.links.push(item);
                (item.groups || []).forEach(group => sections.push({ title: group.title || item.label, links: group.items || [] }));
            });
            return sections.filter(section => section.links.length);
        },
    },
    methods: {
        async search(query) {
            const id = ++this.requestId;
            try {
                const page = await api.users.page({ page: 1, per_page: 8, search: query, filters: {}, sort: [] });
                if (id === this.requestId) this.results = page.data;
            } catch (e) {
                this.notification.danger({ title: 'Search failed', message: errorMessage(e), duration: 3000 });
            }
        },
        openUser(user) {
            window.location.href = route('users.show', { user: user.id });
        },
    },
};
</script>

<style lang="scss" scoped>
.brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0 16px 0 8px;
    font-weight: 700;
    color: inherit;
    text-decoration: none;
}

.topbar-menu {
    margin-right: 8px;
}

.account-trigger {
    cursor: pointer;
    margin: 0 8px;
}

.menu-panel {
    min-width: 280px;
    max-height: 70vh;
    overflow-y: auto;

    li {
        list-style: none;
    }

    hr {
        border: 0;
        border-top: 1px solid #ebecf0;
        margin: 4px 0;
    }
}

.menu-active a {
    font-weight: 600;
    color: #0052cc;
}
</style>
