<template>
  <AppPage :title="`Welcome back${$root.user ? ', ' + $root.user.name : ''}`" subtitle="Live numbers from the database.">
    <template #actions>
      <va-button icon-before="sync-alt" :loading="loading" @click="load">Refresh</va-button>
      <LinkButton type="primary" icon-before="th-large" :href="route('components')">{{ $t('label.components') }}</LinkButton>
    </template>

    <SectionMessage v-if="error" appearance="error" title="Could not load the dashboard">{{ error }}</SectionMessage>

    <!-- KPI cards: described by the backend (label, value, icon, appearance) -->
    <div class="kpis">
      <template v-if="stats">
        <va-card v-for="card in stats.cards" :key="card.key" :elevation="1" :padding="16">
          <div class="kpi">
            <span class="kpi-icon" :class="`kpi-${card.appearance}`"><va-icon :type="card.icon" size="20px"/></span>
            <div>
              <div class="kpi-value">{{ card.value }}</div>
              <div class="muted">{{ card.label }}</div>
            </div>
          </div>
        </va-card>
      </template>
      <va-card v-else :elevation="1" :padding="16"><va-loading size="sm"/></va-card>
    </div>

    <va-row :gutter="16" class="dashboard-row">
      <!-- Users per department -->
      <va-column :xs="12" :md="5">
        <va-card :elevation="1" :padding="16">
          <h4>People per department</h4>
          <template v-if="stats">
            <div v-for="dept in stats.departments" :key="dept.id" class="dept-bar">
              <div class="inline dept-bar-label">
                <va-lozenge :type="dept.appearance">{{ dept.name }}</va-lozenge>
                <span class="muted">{{ dept.users_count }}</span>
              </div>
              <ProgressBar :progress="share(dept.users_count)" :show-labels="false"/>
            </div>
          </template>
          <BulletListLoader v-else/>
        </va-card>
      </va-column>

      <!-- Recently active users (AtlasKit Table) -->
      <va-column :xs="12" :md="7">
        <va-card :elevation="1" :padding="16">
          <div class="inline recent-header">
            <h4>Recently active</h4>
            <AvatarGroup v-if="stats" :users="avatars" size="small" :limit="5"/>
          </div>
          <Table
            v-if="stats"
            :columns="recentColumns"
            :data="stats.recent"
            :default-column-min-width="100"
            @row-click="({ row }) => openUser(row)"
          >
            <template #name="{ row }">
              <span class="inline">
                <Avatar size="small" :avatar="row.avatar_url" :presence="row.status ? 'online' : 'offline'"/>
                {{ row.name }}
              </span>
            </template>
            <template #department="{ row }">
              <va-lozenge v-if="row.department" :type="row.department.appearance">{{ row.department.name }}</va-lozenge>
            </template>
            <template #last_accessed_at="{ value }">
              <span v-tooltip="formatDate(value)">{{ timeAgo(value) }}</span>
            </template>
          </Table>
          <TableLoader v-else/>
        </va-card>
      </va-column>
    </va-row>
  </AppPage>
</template>

<script>
import api, { route } from '../api';
import AppPage from '../components/Page/AppPage.vue';
import { errorMessage, formatDate, timeAgo } from '../utils/format';

export default {
    components: { AppPage },
    data() {
        return {
            /** @type {Awaited<ReturnType<typeof api.dashboard>>|null} */
            stats: null,
            loading: false,
            error: '',
        };
    },
    computed: {
        recentColumns() {
            return [
                { id: 'name', name: this.$t('label.name'), width: '2fr' },
                { id: 'department', name: this.$t('label.department') },
                { id: 'last_accessed_at', name: 'Last seen' },
            ];
        },
        avatars() {
            return this.stats.recent.map(u => ({ key: u.id, displayName: u.name, avatar: u.avatar_url }));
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
            this.error = '';
            try {
                this.stats = await api.dashboard();
            } catch (e) {
                this.error = errorMessage(e);
            } finally {
                this.loading = false;
            }
        },
        share(count) {
            return Math.round((count / (this.stats.users_total || 1)) * 100);
        },
        openUser(user) {
            window.location.href = route('users.show', { user: user.id });
        },
    },
};
</script>

<style scoped lang="scss">
@import "@sass/variables";

.dashboard-row {
    margin-bottom: 16px;
}

.kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 16px;
}

.kpi {
    display: flex;
    align-items: center;
    gap: 16px;
}

.kpi-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
}

/* One rule per App\Enums\Appearance case (Atlassian palette). */
.kpi-default { background: #dfe1e6; color: #42526e; }
.kpi-primary { background: #deebff; color: #0052cc; }
.kpi-success { background: #e3fcef; color: #006644; }
.kpi-warning { background: #fffae6; color: #ff8b00; }
.kpi-danger { background: #ffebe6; color: #bf2600; }
.kpi-subtle { background: #f4f5f7; color: #6b778c; }
.kpi-help { background: #eae6ff; color: #403294; }

.kpi-value {
    font-size: 24px;
    font-weight: 600;
    min-height: 32px;
}

.dept-bar {
    margin: 12px 0;
}

.dept-bar-label {
    justify-content: space-between;
    margin-bottom: 4px;
}

.recent-header {
    justify-content: space-between;
}
</style>
