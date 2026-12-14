<template>
  <SidePanelLayout :label="`${project.name} navigation`">
    <template #header>
      <a :href="project.url" class="project-head">
        <EntityTile :name="project.name" :appearance="project.appearance" :size="40"/>
        <span class="project-head-text">
          <strong>{{ project.name }}</strong>
          <span>{{ project.key }} · {{ project.description || 'Software project' }}</span>
        </span>
      </a>
    </template>

    <template #nav>
      <a
        v-for="view in views"
        :key="view.key"
        :href="viewUrl(view.query)"
        class="spl-link"
        :class="{ active: active === view.key }"
      >
        <va-icon :type="view.icon" size="14px"/> {{ view.label }}
      </a>

      <div class="spl-section-title">{{ $t('label.statuses') }}</div>
      <a
        v-for="status in lookups.issue_statuses"
        :key="status.value"
        :href="viewUrl({ status: status.value })"
        class="spl-link"
        :class="{ active: active === `status-${status.value}` }"
      >
        <span class="status-dot" :style="{ background: appearanceColor(status.appearance) }"/> {{ status.label }}
      </a>

      <div class="spl-section-title">Project</div>
      <a :href="route('admin.projects')" class="spl-link"><va-icon type="cog" size="14px"/> Project settings</a>
      <a :href="route('admin.statuses')" class="spl-link"><va-icon type="stream" size="14px"/> Workflow</a>
      <a :href="route('projects.index')" class="spl-link"><va-icon type="th-large" size="14px"/> All projects</a>
    </template>

    <slot/>
  </SidePanelLayout>
</template>

<script>
import { route } from '../../api';
import EntityTile from '../../components/Page/EntityTile.vue';
import SidePanelLayout from '../../components/Page/SidePanelLayout.vue';
import { withLookups } from '../../stores/lookups';
import { appearanceColor } from '../../utils/appearance';

/**
 * Quick views of a project's issues: `query` is the project page URL query, `filter` what
 * Projects/Issues.vue sends to GET /api/issues (IssueQuery) for it.
 */
export const VIEWS = [
    { key: 'all', label: 'All issues', icon: 'list', query: {}, filter: {} },
    { key: 'open', label: 'Open issues', icon: 'inbox', query: { view: 'open' }, filter: { open: 1 } },
    { key: 'mine', label: 'Assigned to me', icon: 'user', query: { view: 'mine' }, filter: { assignee_id: ['me'] } },
];

/** Project side panel shared by the issue list and the issue view. */
export default {
    name: 'ProjectLayout',
    components: { EntityTile, SidePanelLayout },
    mixins: [withLookups],
    props: {
        /** @type {import('vue').PropOptions<import('../../api').Project>} */
        project: { type: Object, required: true },
        /** Key of the highlighted view: a VIEWS key or "status-<id>". */
        active: { type: String, default: '' },
    },
    data() {
        return { views: VIEWS };
    },
    methods: {
        route,
        appearanceColor,
        viewUrl(query) {
            const search = new URLSearchParams(query).toString();
            return search ? `${this.project.url}?${search}` : this.project.url;
        },
    },
};
</script>

<style scoped>
.spl a.project-head:not(.va-btn) {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 8px;
    color: #172b4d;
    text-decoration: none;
}

.spl a.project-head:not(.va-btn):hover {
    text-decoration: none;
}

.project-head-text {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.project-head-text strong {
    font-size: 14px;
}

.project-head-text span {
    overflow: hidden;
    color: #6b778c;
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.status-dot {
    width: 8px;
    height: 8px;
    margin: 0 3px;
    border-radius: 50%;
}
</style>
