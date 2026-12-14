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
        <AppCard v-for="card in stats.cards" :key="card.key" padding="sm">
          <div class="kpi">
            <span class="kpi-icon" :class="`kpi-${card.appearance}`"><va-icon :type="card.icon" size="18px"/></span>
            <div>
              <div class="kpi-value">{{ card.value }}</div>
              <div class="kpi-label">{{ card.label }}</div>
            </div>
          </div>
        </AppCard>
      </template>
      <AppCard v-else padding="sm"><va-loading size="sm"/></AppCard>
    </div>

    <div class="dashboard-grid">
      <!-- Users per department -->
      <AppCard title="People per department" :subtitle="stats ? `${stats.users_total} people` : ''">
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
      </AppCard>

      <!-- Recently active users (AtlasKit Table, edge to edge) -->
      <AppCard title="Recently active" padding="none">
          <template #actions>
            <AvatarGroup v-if="stats" :users="avatars" size="small" :limit="5"/>
          </template>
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
      </AppCard>
    </div>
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

.kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 16px;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
    gap: 16px;
    align-items: start;
}

@media (max-width: 960px) {
    .dashboard-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}

.kpi {
    display: flex;
    align-items: center;
    gap: 14px;
}

.kpi-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    border-radius: 8px;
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
    font-size: 22px;
    font-weight: 600;
    line-height: 28px;
    color: #172b4d;
}

.kpi-label {
    font-size: 12px;
    color: #6b778c;
}

.dept-bar + .dept-bar {
    margin-top: 14px;
}

.dept-bar-label {
    justify-content: space-between;
    margin-bottom: 6px;
}
</style>
