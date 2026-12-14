<template>
  <AppPage
    size="sm"
    :title="$t('label.recent_devices')"
    subtitle="Devices where you are currently signed in."
    :crumbs="[{ label: $t('label.security'), href: route('settings.security') }, { label: $t('label.recent_devices') }]"
  >
    <template #actions>
      <va-button icon-before="sign-out-alt" :disabled="!others" @click="confirmSignOutOthers">Log out of all other devices</va-button>
    </template>

    <DataTable :columns="columns" :rows="sessions" :busy="loading" :pagination="false" :searchable="false" :column-toggle="false">
      <template #cell-browser="{ row }">
        <span class="inline">
          <va-icon :type="row.platform === 'Android' || row.platform === 'iOS' ? 'mobile-alt' : 'desktop'"/>
          {{ row.browser }} on {{ row.platform }}
        </span>
      </template>
      <template #cell-last_activity="{ row }">
        <span v-tooltip="formatDate(row.last_activity)">{{ timeAgo(row.last_activity) }}</span>
      </template>
      <template #cell-actions="{ row }">
        <va-lozenge v-if="row.is_current" type="success">Current</va-lozenge>
        <va-button v-else size="sm" icon-before="sign-out-alt" @click="signOut(row)">Log out</va-button>
      </template>
    </DataTable>
  </AppPage>
</template>

<script>
import api, { route } from '../../api';
import AppPage from '../../components/Page/AppPage.vue';
import { errorMessage, formatDate, timeAgo } from '../../utils/format';

export default {
    components: { AppPage },
    data() {
        return {
            sessions: [],
            loading: false,
            columns: [
                { field: 'browser', label: 'Device' },
                { field: 'ip_address', label: 'IP address' },
                { field: 'last_activity', label: 'Last active' },
                { field: 'actions', label: '', align: 'right' },
            ],
        };
    },
    computed: {
        others() {
            return this.sessions.filter(s => !s.is_current).length;
        },
    },
    mounted() {
        this.load();
    },
    methods: {
        route,
        formatDate,
        timeAgo,
        async load() {
            this.loading = true;
            try {
                this.sessions = await api.account.sessions();
            } catch (e) {
                this.fail(e);
            } finally {
                this.loading = false;
            }
        },
        async signOut(session) {
            try {
                await api.account.removeSession(session.id);
                await this.load();
            } catch (e) {
                this.fail(e);
            }
        },
        confirmSignOutOthers() {
            this.VaModal.confirm({
                title: 'Log out of all other devices?',
                message: `${this.others} other session(s) will be signed out.`,
                type: 'warning',
                onConfirm: async () => {
                    try {
                        await api.account.removeOtherSessions();
                        await this.load();
                    } catch (e) {
                        this.fail(e);
                    }
                },
            });
        },
        fail(e) {
            this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
        },
    },
};
</script>
