import './bootstrap';

import Vue from 'vue';
import Va from 'vue-atlas';
import 'vue-atlas/dist/vue-atlas.css';
import VueI18n from 'vue-i18n';

import AtlasKit from './components/AtlasKit';
import DataTable from './components/DataTable/DataTable.vue';
import LinkButton from './components/LinkButton.vue';
import AppCard from './components/Page/AppCard.vue';
import NoData from './components/Messages/NoData.vue';
import VaUserItem from './components/UserItem/VaUserItem.vue';
import messages from './vue-i18n-locales.generated';

Vue.use(Va, 'en');
Vue.use(AtlasKit);
Vue.use(VueI18n);

// Shared app components
Vue.component('DataTable', DataTable);
Vue.component('LinkButton', LinkButton);
Vue.component('AppCard', AppCard);
Vue.component('NoData', NoData);
Vue.component('VaUserItem', VaUserItem);

// Layouts
Vue.component('TopBar', () => import('./layouts/TopBar.vue'));
Vue.component('MiniBar', () => import('./layouts/MiniBar.vue'));
Vue.component('SideBar', () => import('./layouts/SideBar.vue'));
Vue.component('SideContent', () => import('./layouts/SideContent.vue'));
Vue.component('SettingsTopBar', () => import('./layouts/SettingsTopBar.vue'));

// Pages: each Blade view renders exactly one of these. Lazy-loaded so a page only downloads its own code.
const pages = {
    login: () => import('./views/Login.vue'),
    dashboard: () => import('./views/Dashboard.vue'),
    users: () => import('./views/Users/List.vue'),
    'users-detail': () => import('./views/Users/Detail.vue'),
    departments: () => import('./views/Departments/List.vue'),
    positions: () => import('./views/Positions/List.vue'),
    'components-gallery': () => import('./views/Components/Gallery.vue'),
    'workspace-browse': () => import('./views/Workspace/Browse.vue'),
    'docs-page': () => import('./views/Docs/Space.vue'),
    'project-issues': () => import('./views/Projects/Issues.vue'),
    'issue-detail': () => import('./views/Projects/Issue.vue'),
    'admin-settings': () => import('./views/Admin/Settings.vue'),
    'settings-profile': () => import('./views/Settings/Profile.vue'),
    'settings-security': () => import('./views/Settings/Security.vue'),
    'settings-devices': () => import('./views/Settings/Devices.vue'),
};
Object.entries(pages).forEach(([name, loader]) => Vue.component(name, loader));

const i18n = new VueI18n({
    locale: document.documentElement.lang.substring(0, 2) || 'en',
    fallbackLocale: 'en',
    messages,
});

const SIDEBAR_KEY = 'sidebar';

/** Server context rendered by resources/views/partials/app-context.blade.php (App\Support\FrontendContext). */
const context = window.App || {};

/** Navigation entry (config/navigation.php) -> vue-atlas sidebar item. */
const toSidebarItem = item => ({ name: item.label, icon: item.icon, route: item.url });

new Vue({
    el: '#app',
    i18n,
    data() {
        return {
            app: {
                name: context.name,
                version: context.version,
            },
            user: context.user ?? null,
            navigation: context.navigation ?? { main: [], bottom: [], settings: [] },
            config: {
                desktopSidebarWidth: 0,
                desktopMinibarWidth: 50,
                desktopTopbarHeight: 50,
                mobileSidebarWidth: 0,
                mobileMinibarWidth: 0,
                mobileTopbarHeight: 50,
                sidebarPriority: false,
                minibarPriority: false,
                topbarPriority: false,
                topbarPadded: false,
                rtl: false,
                reverse: false,
                split: false,
                asidePlacement: 'right',
                asideWidth: 500,
                gridGutter: 15,
                size: 'lg',
                hover: true,
                minibar: {
                    iconSize: '1em',
                },
                placeholder: {
                    rounded: true,
                    centered: true,
                    animated: true,
                    image: true,
                },
                theme: {
                    topbar: 'blue',
                    minibar: 'dark',
                },
            },
            sidebar: {
                theme: 'darker',
                visible: false,
                showToggle: false,
                // Index in navigation.main of the entry whose groups the sidebar shows.
                section: null,
            },
            loading: false,
        };
    },
    computed: {
        /** Groups for <va-sidebar-group>, derived from the server navigation (no menu data lives in JS). */
        sidebarGroups() {
            const section = this.navigation.main[this.sidebar.section];
            return ((section && section.groups) || []).map(group => ({
                title: group.title,
                items: (group.items || []).map(toSidebarItem),
            }));
        },
    },
    created() {
        this.restoreSidebar();
    },
    methods: {
        restoreSidebar() {
            // Default to the section containing the current page; remember only whether it is open.
            const active = this.navigation.main.findIndex(item => item.groups && item.active);
            this.sidebar.section = active >= 0 ? active : null;
            let visible = active >= 0;
            try {
                const stored = JSON.parse(localStorage.getItem(SIDEBAR_KEY) || '{}');
                if (typeof stored.visible === 'boolean') visible = stored.visible && active >= 0;
            } catch (e) {
                localStorage.removeItem(SIDEBAR_KEY);
            }
            this.showSideBar(visible);
        },
        /** Open the sidebar on navigation.main[index] (an entry with groups). */
        openSection(index) {
            const same = this.sidebar.section === index && this.sidebar.visible;
            this.sidebar.section = index;
            this.showSideBar(!same);
        },
        showSideBar(visible) {
            this.config.desktopSidebarWidth = visible ? 240 : 0;
            this.sidebar.visible = visible;
            localStorage.setItem(SIDEBAR_KEY, JSON.stringify({ visible }));
        },
        showAside() {
            this.$refs.rightAside && this.$refs.rightAside.open();
        },
        processing(value) {
            this.loading = value;
        },
        logout() {
            this.$refs.logoutForm && this.$refs.logoutForm.submit();
        },
    },
});
