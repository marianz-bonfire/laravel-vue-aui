<template>
  <ProjectLayout :project="current.project">
    <div class="issue">
      <div class="issue-main">
        <div class="issue-topline">
          <va-breadcrumb separator="/">
            <va-breadcrumb-item><a :href="route('projects.index')">{{ $t('label.projects') }}</a></va-breadcrumb-item>
            <va-breadcrumb-item><a :href="current.project.url">{{ current.project.name }}</a></va-breadcrumb-item>
            <va-breadcrumb-item><a :href="current.url">{{ current.key }}</a></va-breadcrumb-item>
          </va-breadcrumb>
        </div>

        <!-- Title: click to edit -->
        <div v-if="titleDraft !== null" class="issue-title-edit">
          <TextField>
            <input ref="title" v-model="titleDraft" aria-label="Summary" @keydown.enter="saveTitle" @keydown.esc="titleDraft = null">
          </TextField>
          <va-button type="primary" size="sm" icon-before="check" aria-label="Save summary" @click="saveTitle"/>
          <va-button size="sm" icon-before="times" aria-label="Cancel" @click="titleDraft = null"/>
        </div>
        <h1 v-else class="issue-title" title="Click to edit" tabindex="0" @click="editTitle" @keydown.enter="editTitle">{{ current.title }}</h1>

        <div class="issue-toolbar">
          <va-button icon-before="pen" @click="editDescription">Edit description</va-button>
          <va-button icon-before="plus" @click="creatingSibling = true">Create issue</va-button>
          <CopyToClipboard :text="absoluteUrl" label="Copy link"/>
          <va-dropdown>
            <div slot="trigger"><va-button aria-label="More actions"><va-icon type="ellipsis-h"/></va-button></div>
            <div class="menu-panel">
              <li><a href="#" @click.prevent="toggleWatch"><va-icon :type="current.watching ? 'eye-slash' : 'eye'" margin="0 8px 0 0"/>{{ current.watching ? 'Stop watching' : 'Watch' }}</a></li>
              <li><a href="#" class="danger" @click.prevent="confirmDelete"><va-icon type="trash" margin="0 8px 0 0"/>Delete issue</a></li>
            </div>
          </va-dropdown>
        </div>

        <section class="issue-section">
          <h2 class="issue-section-title">Description</h2>
          <template v-if="descriptionDraft !== null">
            <MarkdownEditor v-model="descriptionDraft" :rows="10" label="Description" autofocus @submit="saveDescription"/>
            <div class="issue-edit-actions">
              <va-button type="primary" size="sm" :loading="saving === 'description'" @click="saveDescription">Save</va-button>
              <va-button type="subtle" size="sm" @click="descriptionDraft = null">Cancel</va-button>
            </div>
          </template>
          <div v-else class="issue-description" tabindex="0" title="Click to edit" @click="editDescription" @keydown.enter="editDescription">
            <MarkdownView v-if="current.description" :source="current.description"/>
            <span v-else class="muted">Add a description…</span>
          </div>
        </section>

        <CommentThread type="issue" :id="current.id" :comments="current.comments" class="issue-comments"/>
      </div>

      <aside class="issue-side" aria-label="Issue details">
        <div class="issue-side-top">
          <va-select
            class="issue-status"
            :value="current.status_id"
            :options="lookups.issue_statuses"
            no-uncheck
            @change="patch('status_id', $event)"
          >
            <template #item="{ item }">
              <va-lozenge v-if="item" :type="item.appearance">{{ item.label }}</va-lozenge>
            </template>
          </va-select>
          <button
            type="button"
            class="issue-watch"
            :class="{ watching: current.watching }"
            :aria-pressed="String(!!current.watching)"
            :title="current.watching ? 'You are watching this issue' : 'Watch this issue'"
            @click="toggleWatch"
          >
            <va-icon type="eye" size="14px"/> {{ current.watchers_count }}
          </button>
        </div>

        <AppCard title="Details" padding="sm" class="issue-details">
          <dl class="fields">
            <dt>Assignee</dt>
            <dd>
              <PersonPicker :value="current.assignee_id" :person="current.assignee" placeholder="Unassigned" @input="patch('assignee_id', $event)"/>
              <div class="field-links">
                <a v-if="current.assignee_id !== $root.user.id" href="#" @click.prevent="patch('assignee_id', $root.user.id)">Assign to me</a>
                <a v-if="current.assignee_id" href="#" @click.prevent="patch('assignee_id', null)">Unassign</a>
              </div>
            </dd>

            <dt>Reporter</dt>
            <dd><PersonPicker :value="current.reporter_id" :person="current.reporter" placeholder="Nobody" @input="patch('reporter_id', $event)"/></dd>

            <dt>Priority</dt>
            <dd>
              <va-select :value="current.priority_id" :options="lookups.issue_priorities" placeholder="None" @change="patch('priority_id', $event || null)">
                <template #item="{ item }">
                  <PriorityLabel v-if="item" :priority="{ name: item.label, icon: item.icon, color: item.color }"/>
                  <span v-else class="muted">None</span>
                </template>
              </va-select>
            </dd>

            <dt>Labels</dt>
            <dd>
              <div class="labels">
                <span v-for="label in current.labels" :key="label" class="label-tag">
                  {{ label }}
                  <button type="button" :aria-label="`Remove label ${label}`" @click="removeLabel(label)">×</button>
                </span>
                <input
                  v-model="labelDraft"
                  class="label-input"
                  list="issue-labels"
                  placeholder="Add label"
                  aria-label="Add label"
                  @keydown.enter.prevent="addLabel"
                  @blur="addLabel"
                >
                <datalist id="issue-labels">
                  <option v-for="option in lookups.labels" :key="option.value" :value="option.value"/>
                </datalist>
              </div>
            </dd>

            <dt>Due date</dt>
            <dd>
              <input class="field-input" type="date" :value="current.due_date" aria-label="Due date" @change="patch('due_date', $event.target.value || null)">
            </dd>

            <dt>Story points</dt>
            <dd>
              <input class="field-input" type="number" min="0" max="100" :value="current.estimate" aria-label="Story points" @change="patch('estimate', $event.target.value === '' ? null : Number($event.target.value))">
            </dd>
          </dl>
        </AppCard>

        <p class="issue-dates muted">
          <span :title="formatDateTime(current.created_at)">Created {{ timeAgo(current.created_at) }}</span><br>
          <span :title="formatDateTime(current.updated_at)">Updated {{ timeAgo(current.updated_at) }}</span>
        </p>
      </aside>
    </div>

    <CrudModal
      v-if="creatingSibling"
      entity="issue"
      :fields="issueFields"
      :defaults="{ status_id: current.status_id }"
      :save="createIssue"
      width="720px"
      @close="creatingSibling = false"
    />
  </ProjectLayout>
</template>

<script>
import api, { route } from '../../api';
import CommentThread from '../../components/Comments/CommentThread.vue';
import CrudModal from '../../components/Crud/CrudModal.vue';
import PersonPicker from '../../components/Crud/PersonPicker.vue';
import MarkdownEditor from '../../components/Markdown/MarkdownEditor.vue';
import MarkdownView from '../../components/Markdown/MarkdownView.vue';
import lookupsStore, { withLookups } from '../../stores/lookups';
import { errorMessage, formatDateTime, timeAgo } from '../../utils/format';
import { issueFields } from '../entities';
import PriorityLabel from './PriorityLabel.vue';
import ProjectLayout from './ProjectLayout.vue';

/**
 * Issue view. Every field saves on its own with a partial PATCH (IssueRequest makes all fields optional
 * on update) and the response replaces the local copy, so the screen always shows what the server stored.
 */
export default {
    components: { CommentThread, CrudModal, MarkdownEditor, MarkdownView, PersonPicker, PriorityLabel, ProjectLayout },
    mixins: [withLookups],
    props: {
        /** @type {import('vue').PropOptions<import('../../api').Issue>} */
        issue: { type: Object, required: true },
    },
    data() {
        return {
            current: { ...this.issue },
            titleDraft: null,
            descriptionDraft: null,
            labelDraft: '',
            saving: '',
            creatingSibling: false,
        };
    },
    computed: {
        absoluteUrl() {
            return new URL(this.current.url, window.location.origin).href;
        },
        issueFields() {
            return issueFields(this.lookups);
        },
    },
    methods: {
        route,
        timeAgo,
        formatDateTime,
        /** Save one field; on failure restore the stored value and explain why. */
        async patch(field, value) {
            if (this.current[field] === value) return;
            const previous = { ...this.current };
            this.saving = field;
            try {
                // Keep the comment list: the thread manages its own copy.
                const { comments, ...saved } = await api.issues.update(this.current.id, { [field]: value });
                this.current = { ...this.current, ...saved };
                if (field === 'labels') lookupsStore.refresh().catch(() => {});
                return true;
            } catch (e) {
                this.current = previous;
                this.notification.danger({ title: 'Not saved', message: errorMessage(e), duration: 4000 });
                return false;
            } finally {
                this.saving = '';
            }
        },
        editTitle() {
            this.titleDraft = this.current.title;
            this.$nextTick(() => this.$refs.title && this.$refs.title.focus());
        },
        async saveTitle() {
            if (this.titleDraft === null) return;
            const title = this.titleDraft.trim();
            if (title && await this.patch('title', title) !== false) {
                document.title = document.title.replace(/ - .*$/, ` - ${this.current.key} ${this.current.title}`);
            }
            this.titleDraft = null;
        },
        editDescription() {
            this.descriptionDraft = this.current.description || '';
        },
        async saveDescription() {
            if (await this.patch('description', this.descriptionDraft) !== false) this.descriptionDraft = null;
        },
        addLabel() {
            const label = this.labelDraft.trim().replace(/\s+/g, '-');
            this.labelDraft = '';
            if (label && !this.current.labels.includes(label)) this.patch('labels', [...this.current.labels, label]);
        },
        removeLabel(label) {
            this.patch('labels', this.current.labels.filter(l => l !== label));
        },
        async toggleWatch() {
            try {
                const { comments, ...saved } = await (this.current.watching ? api.issues.unwatch : api.issues.watch)(this.current.id);
                this.current = { ...this.current, ...saved };
            } catch (e) {
                this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
            }
        },
        async createIssue(form) {
            const issue = await api.issues.create({ ...form, project_id: this.current.project_id });
            window.location.href = issue.url;
            return issue;
        },
        confirmDelete() {
            this.VaModal.confirm({
                title: `Delete ${this.current.key}?`,
                message: 'The issue and its comments will be deleted. This cannot be undone.',
                type: 'danger',
                onConfirm: async () => {
                    try {
                        const { redirect } = await api.issues.remove(this.current.id);
                        window.location.href = redirect;
                    } catch (e) {
                        this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
                    }
                },
            });
        },
    },
};
</script>

<style scoped>
.issue {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    gap: 40px;
    max-width: 1200px;
}

@media (max-width: 1100px) {
    .issue {
        grid-template-columns: minmax(0, 1fr);
    }
}

.issue-topline {
    margin-bottom: 8px;
}

.issue-title {
    margin: 0 0 12px;
    padding: 2px 6px;
    margin-left: -6px;
    border-radius: 3px;
    font-size: 24px;
    font-weight: 500;
    line-height: 1.3;
    color: #172b4d;
    cursor: text;
}

.issue-title:hover,
.issue-title:focus {
    background: #f4f5f7;
    outline: none;
}

.issue-title-edit {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 12px;
}

.issue-title-edit > :first-child {
    flex: 1;
}

.issue-title-edit input {
    font-size: 20px !important;
}

.issue-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-bottom: 24px;
}

.issue-section {
    margin-bottom: 32px;
}

.issue-section-title {
    margin: 0 0 8px;
    font-size: 14px;
    font-weight: 600;
    color: #172b4d;
}

.issue-description {
    margin-left: -8px;
    padding: 6px 8px;
    border-radius: 3px;
    cursor: text;
}

.issue-description:hover,
.issue-description:focus {
    background: #f4f5f7;
    outline: none;
}

.issue-edit-actions {
    display: flex;
    gap: 8px;
    margin-top: 8px;
}

.issue-comments {
    padding-top: 24px;
    border-top: 2px solid #ebecf0;
}

.issue-side-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 16px;
}

.issue-status {
    min-width: 160px;
}

.issue-watch {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 10px;
    border: 0;
    border-radius: 3px;
    background: #f4f5f7;
    color: #42526e;
    font: inherit;
    cursor: pointer;
}

.issue-watch:hover {
    background: #ebecf0;
}

.issue-watch.watching {
    background: #deebff;
    color: #0052cc;
}

.fields {
    display: grid;
    grid-template-columns: 96px minmax(0, 1fr);
    align-items: start;
    gap: 14px 12px;
    margin: 0;
}

.fields dt {
    padding-top: 8px;
    color: #6b778c;
    font-size: 12px;
    font-weight: 600;
}

.fields dd {
    margin: 0;
    min-width: 0;
}

.field-links {
    display: flex;
    gap: 12px;
    margin-top: 4px;
    font-size: 12px;
}

.field-input {
    width: 100%;
    height: 36px;
    box-sizing: border-box;
    padding: 0 8px;
    border: 2px solid #dfe1e6;
    border-radius: 3px;
    background: #fafbfc;
    font: inherit;
    color: #172b4d;
}

.field-input:hover {
    background: #ebecf0;
}

.field-input:focus {
    border-color: #4c9aff;
    background: #fff;
    outline: none;
}

.labels {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    min-height: 36px;
}

.label-tag {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    padding: 0 2px 0 6px;
    border-radius: 3px;
    background: #ebecf0;
    color: #42526e;
    font-size: 12px;
    line-height: 22px;
}

.label-tag button {
    padding: 0 4px;
    border: 0;
    background: none;
    color: #6b778c;
    font-size: 14px;
    line-height: 1;
    cursor: pointer;
}

.label-tag button:hover {
    color: #de350b;
}

.label-input {
    flex: 1;
    min-width: 90px;
    height: 26px;
    padding: 0 6px;
    border: 1px dashed #c1c7d0;
    border-radius: 3px;
    background: transparent;
    font: inherit;
    font-size: 12px;
}

.label-input:focus {
    border-style: solid;
    border-color: #4c9aff;
    outline: none;
}

.issue-dates {
    margin: 12px 4px;
    font-size: 12px;
    line-height: 1.6;
}

.danger {
    color: #de350b !important;
}
</style>
