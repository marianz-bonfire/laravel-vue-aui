<template>
  <ProjectLayout :project="project" :active="activeKey">
    <va-breadcrumb separator="/" class="issues-crumbs">
      <va-breadcrumb-item><a :href="route('projects.index')">{{ $t('label.projects') }}</a></va-breadcrumb-item>
      <va-breadcrumb-item><a :href="project.url">{{ project.name }}</a></va-breadcrumb-item>
    </va-breadcrumb>

    <header class="issues-header">
      <div>
        <h1 class="issues-title">{{ heading }}</h1>
        <p class="muted issues-subtitle">{{ rows.length }} issue(s) · lead {{ project.lead ? project.lead.name : 'not set' }}</p>
      </div>
      <va-button type="primary" icon-before="plus" @click="creating = true">Create issue</va-button>
    </header>

    <AppCard padding="none">
      <DataTable
        :columns="columns"
        :rows="rows"
        :busy="loading"
        :default-sort="[{ field: 'number', order: 'desc' }]"
        search-placeholder="Search issues…"
        empty-text="No issues in this view"
      >
        <template #cell-number="{ row }">
          <a :href="row.url" class="issue-key">{{ row.key }}</a>
        </template>
        <template #cell-title="{ row }">
          <a :href="row.url" class="issue-title">{{ row.title }}</a>
          <span v-for="label in row.labels" :key="label" class="issue-label">{{ label }}</span>
          <span v-if="row.comments_count" class="muted issue-comments" :title="`${row.comments_count} comment(s)`">
            <va-icon type="comment" size="11px"/> {{ row.comments_count }}
          </span>
        </template>
        <template #cell-status_id="{ row }">
          <va-lozenge :type="row.status.appearance">{{ row.status.name }}</va-lozenge>
        </template>
        <template #cell-priority_id="{ row }">
          <PriorityLabel :priority="row.priority"/>
        </template>
        <template #cell-assignee_id="{ row }">
          <span v-if="row.assignee" class="inline issue-person"><Avatar size="xsmall" :avatar="row.assignee.avatar_url"/> {{ row.assignee.name }}</span>
          <span v-else class="muted">Unassigned</span>
        </template>
        <template #cell-due_date="{ row }">
          <span :class="{ overdue: isOverdue(row) }">{{ formatDate(row.due_date) || '—' }}</span>
        </template>
        <template #cell-updated_at="{ row }">
          <span :title="formatDateTime(row.updated_at)">{{ timeAgo(row.updated_at) }}</span>
        </template>
      </DataTable>
    </AppCard>

    <CrudModal
      v-if="creating"
      entity="issue"
      :fields="fields"
      :defaults="defaults"
      :save="createIssue"
      width="720px"
      @close="creating = false"
    />
  </ProjectLayout>
</template>

<script>
import api, { route } from '../../api';
import CrudModal from '../../components/Crud/CrudModal.vue';
import lookupsStore, { withLookups } from '../../stores/lookups';
import { errorMessage, formatDate, formatDateTime, timeAgo } from '../../utils/format';
import { issueFields } from '../entities';
import PriorityLabel from './PriorityLabel.vue';
import ProjectLayout, { VIEWS } from './ProjectLayout.vue';

/** Issues of one project. The view (all / open / mine / a status) comes from the URL query. */
export default {
    components: { CrudModal, PriorityLabel, ProjectLayout },
    mixins: [withLookups],
    props: {
        /** @type {import('vue').PropOptions<import('../../api').Project>} */
        project: { type: Object, required: true },
    },
    data() {
        const query = new URLSearchParams(window.location.search);
        return {
            view: VIEWS.find(v => v.key === query.get('view')) || VIEWS[0],
            statusId: Number(query.get('status')) || null,
            rows: [],
            loading: false,
            creating: false,
        };
    },
    computed: {
        activeKey() {
            return this.statusId ? `status-${this.statusId}` : this.view.key;
        },
        heading() {
            if (!this.statusId) return this.view.label;
            const status = this.lookups.issue_statuses.find(s => s.value === this.statusId);
            return status ? status.label : 'Issues';
        },
        columns() {
            return [
                { field: 'number', label: 'Key', sortable: true, width: '90px' },
                { field: 'title', label: 'Summary', sortable: true },
                { field: 'status_id', label: 'Status', sortable: true, filter: { type: 'select', options: this.lookups.issue_statuses, multiple: true } },
                { field: 'priority_id', label: 'Priority', sortable: true, filter: { type: 'select', options: this.lookups.issue_priorities, multiple: true } },
                { field: 'assignee_id', label: 'Assignee' },
                { field: 'due_date', label: 'Due', sortable: true },
                { field: 'updated_at', label: 'Updated', sortable: true, hidden: true },
            ];
        },
        fields() {
            return issueFields(this.lookups);
        },
        defaults() {
            const [first] = this.lookups.issue_statuses;
            return { status_id: this.statusId || (first && first.value), assignee_id: null };
        },
    },
    mounted() {
        this.load();
    },
    methods: {
        route,
        formatDate,
        formatDateTime,
        timeAgo,
        async load() {
            this.loading = true;
            try {
                this.rows = await api.issues.list({
                    project_id: this.project.id,
                    ...this.view.filter,
                    ...(this.statusId ? { status_id: [this.statusId] } : {}),
                });
            } catch (e) {
                this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
            } finally {
                this.loading = false;
            }
        },
        async createIssue(form) {
            const issue = await api.issues.create({ ...form, project_id: this.project.id });
            lookupsStore.refresh().catch(() => {});
            this.notification.success({ title: `${issue.key} created`, message: issue.title, duration: 3000 });
            await this.load();
            return issue;
        },
        isOverdue(row) {
            return !!row.due_date && !row.status.is_done && row.due_date < new Date().toISOString().slice(0, 10);
        },
    },
};
</script>

<style scoped>
.issues-crumbs {
    margin-bottom: 8px;
}

.issues-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}

.issues-title {
    margin: 0;
    font-size: 24px;
    font-weight: 500;
    color: #172b4d;
}

.issues-subtitle {
    margin: 4px 0 0;
}

.issue-key {
    font-weight: 500;
    white-space: nowrap;
}

.issue-title {
    margin-right: 6px;
    color: #172b4d;
    font-weight: 500;
}

.issue-label {
    display: inline-block;
    margin: 0 4px 0 0;
    padding: 0 6px;
    border-radius: 3px;
    background: #ebecf0;
    color: #42526e;
    font-size: 11px;
    line-height: 18px;
}

.issue-comments {
    margin-left: 4px;
    font-size: 12px;
    white-space: nowrap;
}

.issue-person {
    display: inline-flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.overdue {
    color: #de350b;
    font-weight: 600;
}
</style>
