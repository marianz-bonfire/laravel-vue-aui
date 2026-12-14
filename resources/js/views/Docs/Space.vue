<template>
  <SidePanelLayout :label="`${space.name} navigation`">
    <template #header>
      <div class="space-switch">
        <a :href="space.url" class="space-switch-current">
          <EntityTile :name="space.name" :appearance="space.appearance" :size="32"/>
          <span class="space-switch-name">{{ space.name }}</span>
        </a>
        <va-dropdown position="bottom-right" class="space-switch-menu">
          <div slot="trigger">
            <va-button type="subtle" size="sm" aria-label="Switch space"><va-icon type="angle-down"/></va-button>
          </div>
          <div class="menu-panel">
            <MenuSection label="Spaces"/>
            <li v-for="option in lookups.spaces" :key="option.value" :class="{ 'menu-active': option.value === space.id }">
              <a :href="option.url" class="inline space-option">
                <EntityTile :name="option.label" :appearance="option.appearance" :size="20"/> {{ option.label }}
              </a>
            </li>
          </div>
        </va-dropdown>
      </div>
    </template>

    <template #nav>
      <a :href="route('spaces.index')" class="spl-link"><va-icon type="th-large" size="14px"/> All spaces</a>
      <a :href="route('admin.spaces')" class="spl-link"><va-icon type="cog" size="14px"/> Space settings</a>

      <div class="spl-section-title tree-title">
        <span>Pages</span>
        <button type="button" class="tree-add" aria-label="Create a top-level page" @click="openCreate(null)">
          <va-icon type="plus" size="11px"/>
        </button>
      </div>
      <PageTree :nodes="nodes" :active-id="page ? page.id : null" :open-ids="openIds" @toggle="toggle"/>
      <p v-if="!nodes.length" class="muted tree-empty">No pages yet.</p>
    </template>

    <!-- Empty space -->
    <div v-if="!page" class="doc-empty">
      <EntityTile :name="space.name" :appearance="space.appearance" :size="56"/>
      <h1>{{ space.name }}</h1>
      <p class="muted">{{ space.description || 'This space has no pages yet.' }}</p>
      <va-button type="primary" icon-before="plus" @click="openCreate(null)">Create the first page</va-button>
    </div>

    <article v-else class="doc">
      <va-breadcrumb separator="/" class="doc-crumbs">
        <va-breadcrumb-item><a :href="route('spaces.index')">{{ $t('label.spaces') }}</a></va-breadcrumb-item>
        <va-breadcrumb-item><a :href="space.url">{{ space.name }}</a></va-breadcrumb-item>
        <va-breadcrumb-item v-for="crumb in ancestors" :key="crumb.id"><a :href="crumb.url">{{ crumb.title }}</a></va-breadcrumb-item>
      </va-breadcrumb>

      <template v-if="editing">
        <TextField class="doc-title-input" :is-invalid="!!errors.title">
          <input v-model="draft.title" aria-label="Page title" placeholder="Page title">
        </TextField>
        <p v-if="errors.title" class="doc-error">{{ errors.title[0] }}</p>
        <MarkdownEditor v-model="draft.body" :rows="22" label="Page content" :invalid="!!errors.body" @submit="save"/>
        <div class="doc-edit-actions">
          <va-button type="primary" :loading="saving" @click="save">Publish</va-button>
          <va-button type="subtle" :disabled="saving" @click="editing = false">Cancel</va-button>
          <span class="muted">Ctrl+Enter to publish</span>
        </div>
      </template>

      <template v-else>
        <header class="doc-header">
          <h1 class="doc-title">{{ current.title }}</h1>
          <div class="doc-actions">
            <va-button icon-before="pen" @click="startEdit">Edit</va-button>
            <va-button icon-before="plus" @click="openCreate(current.id)">Child page</va-button>
            <va-dropdown position="bottom-right">
              <div slot="trigger"><va-button aria-label="More actions"><va-icon type="ellipsis-h"/></va-button></div>
              <div class="menu-panel">
                <li><a href="#" @click.prevent="moving = true"><va-icon type="exchange-alt" margin="0 8px 0 0"/>Move…</a></li>
                <li><CopyToClipboard :text="absoluteUrl" label="Copy link"/></li>
                <li><a href="#" class="danger" @click.prevent="confirmDelete"><va-icon type="trash" margin="0 8px 0 0"/>Delete</a></li>
              </div>
            </va-dropdown>
          </div>
        </header>

        <div class="doc-byline">
          <Avatar v-if="current.author" size="small" :avatar="current.author.avatar_url"/>
          <span>
            <template v-if="current.author">Created by <a :href="current.author.url">{{ current.author.name }}</a></template>
            <template v-if="current.editor"> · last updated by <a :href="current.editor.url">{{ current.editor.name }}</a></template>
            <span class="muted" :title="formatDateTime(current.updated_at)"> {{ timeAgo(current.updated_at) }}</span>
          </span>
        </div>

        <MarkdownView v-if="current.body" :source="current.body" class="doc-body"/>
        <p v-else class="muted doc-body">This page is empty. <a href="#" @click.prevent="startEdit">Add content</a>.</p>

        <div class="doc-like">
          <va-button
            type="subtle-link"
            icon-before="thumbs-up"
            :class="{ 'doc-liked': current.liked }"
            :aria-pressed="String(current.liked)"
            :loading="liking"
            @click="toggleLike"
          >{{ current.liked ? 'Liked' : 'Like' }}</va-button>
          <span class="muted">{{ likeText }}</span>
        </div>

        <CommentThread type="page" :id="current.id" :comments="current.comments" class="doc-comments"/>
      </template>
    </article>

    <CrudModal
      v-if="creating"
      entity="page"
      :fields="createFields"
      :defaults="{ parent_id: creating.parent_id }"
      :save="createPage"
      width="760px"
      @close="creating = null"
    />
    <CrudModal
      v-if="moving"
      entity="page"
      :fields="moveFields"
      :value="current"
      :save="movePage"
      @close="moving = false"
    />
  </SidePanelLayout>
</template>

<script>
import api, { route } from '../../api';
import CommentThread from '../../components/Comments/CommentThread.vue';
import { validationErrors } from '../../components/Crud/CrudForm.vue';
import CrudModal from '../../components/Crud/CrudModal.vue';
import PageTree, { pathTo, treeOptions } from '../../components/Docs/PageTree.vue';
import MarkdownEditor from '../../components/Markdown/MarkdownEditor.vue';
import MarkdownView from '../../components/Markdown/MarkdownView.vue';
import EntityTile from '../../components/Page/EntityTile.vue';
import SidePanelLayout from '../../components/Page/SidePanelLayout.vue';
import { withLookups } from '../../stores/lookups';
import { errorMessage, formatDateTime, timeAgo } from '../../utils/format';
import { pageFields } from '../entities';

/** Knowledge-base page: space navigation + page tree, the page itself, likes and comments. */
export default {
    components: { CommentThread, CrudModal, EntityTile, MarkdownEditor, MarkdownView, PageTree, SidePanelLayout },
    mixins: [withLookups],
    props: {
        /** @type {import('vue').PropOptions<import('../../api').Space>} */
        space: { type: Object, required: true },
        /** @type {import('vue').PropOptions<import('../../api').PageNode[]>} */
        tree: { type: Array, required: true },
        /** @type {import('vue').PropOptions<import('../../api').Page|null>} */
        page: { type: Object, default: null },
        ancestors: { type: Array, default: () => [] },
    },
    data() {
        return {
            current: this.page ? { ...this.page } : null,
            nodes: this.tree,
            openIds: this.page ? pathTo(this.tree, this.page.id) : [],
            editing: false,
            draft: { title: '', body: '' },
            errors: {},
            saving: false,
            liking: false,
            creating: null,
            moving: false,
        };
    },
    computed: {
        createFields() {
            return pageFields(treeOptions(this.nodes));
        },
        moveFields() {
            // A page cannot move under itself or its children.
            return pageFields(treeOptions(this.nodes, this.current.id)).filter(f => f.key === 'parent_id');
        },
        absoluteUrl() {
            return this.current ? new URL(this.current.url, window.location.origin).href : '';
        },
        likeText() {
            const { likes_count: count, liked } = this.current;
            if (!count) return 'Be the first to like this';
            if (liked) return count === 1 ? 'You like this' : `You and ${count - 1} other${count === 2 ? '' : 's'} like this`;
            return `${count} ${count === 1 ? 'person likes' : 'people like'} this`;
        },
    },
    methods: {
        route,
        timeAgo,
        formatDateTime,
        toggle(id) {
            this.openIds = this.openIds.includes(id) ? this.openIds.filter(x => x !== id) : [...this.openIds, id];
        },
        startEdit() {
            this.draft = { title: this.current.title, body: this.current.body || '' };
            this.errors = {};
            this.editing = true;
        },
        async save() {
            if (this.saving) return;
            this.saving = true;
            this.errors = {};
            try {
                this.current = await api.pages.update(this.current.id, this.draft);
                this.nodes = this.renamed(this.nodes, this.current.id, this.current.title);
                document.title = document.title.replace(/ - .*$/, ` - ${this.current.title}`);
                this.editing = false;
                this.notification.success({ title: 'Published', message: `${this.current.title} was updated.`, duration: 2500 });
            } catch (e) {
                const errors = validationErrors(e);
                if (errors) this.errors = errors;
                else this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
            } finally {
                this.saving = false;
            }
        },
        /** The tree with one node renamed (the sidebar reflects an edit without reloading). */
        renamed(nodes, id, title) {
            return nodes.map(n => (n.id === id ? { ...n, title } : { ...n, children: this.renamed(n.children, id, title) }));
        },
        openCreate(parentId) {
            this.creating = { parent_id: parentId };
        },
        async createPage(form) {
            const page = await api.pages.create({ ...form, space_id: this.space.id });
            window.location.href = page.url;
            return page;
        },
        async movePage(form) {
            const page = await api.pages.update(this.current.id, { parent_id: form.parent_id });
            window.location.href = page.url;
            return page;
        },
        confirmDelete() {
            this.VaModal.confirm({
                title: `Delete "${this.current.title}"?`,
                message: 'The page, every page below it, and their comments will be deleted.',
                type: 'danger',
                onConfirm: async () => {
                    try {
                        const { redirect } = await api.pages.remove(this.current.id);
                        window.location.href = redirect;
                    } catch (e) {
                        this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
                    }
                },
            });
        },
        async toggleLike() {
            this.liking = true;
            try {
                const state = await (this.current.liked ? api.pages.unlike : api.pages.like)(this.current.id);
                this.current = { ...this.current, ...state };
            } catch (e) {
                this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
            } finally {
                this.liking = false;
            }
        },
    },
};
</script>

<style scoped>
.space-switch {
    display: flex;
    align-items: center;
    gap: 4px;
}

.space-switch a.space-switch-current:not(.va-btn) {
    display: flex;
    flex: 1;
    align-items: center;
    gap: 10px;
    min-width: 0;
    color: #172b4d;
    font-weight: 600;
    text-decoration: none;
}

.space-switch a.space-switch-current:not(.va-btn):hover {
    text-decoration: none;
    color: #0052cc;
}

.space-switch-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.space-option {
    gap: 8px;
}

.tree-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.tree-add {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border: 0;
    border-radius: 3px;
    background: none;
    color: #42526e;
    cursor: pointer;
}

.tree-add:hover {
    background: #dfe1e6;
}

.tree-empty {
    margin: 4px 8px;
    font-size: 13px;
}

.doc {
    max-width: 800px;
}

.doc-crumbs {
    margin-bottom: 12px;
}

.doc-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
}

.doc-title {
    margin: 0;
    font-size: 28px;
    font-weight: 500;
    line-height: 1.2;
    color: #172b4d;
}

.doc-actions {
    display: flex;
    flex-shrink: 0;
    gap: 6px;
}

.doc-byline {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 12px 0 28px;
    font-size: 13px;
    color: #42526e;
}

.doc-body {
    margin-bottom: 32px;
}

.doc-like {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 0;
    border-top: 2px solid #ebecf0;
    font-size: 13px;
}

.doc-liked ::v-deep .va-btn,
.doc-liked {
    color: #0052cc;
    font-weight: 600;
}

.doc-comments {
    margin-top: 16px;
}

.doc-title-input {
    margin-bottom: 12px;
}

.doc-title-input input {
    font-size: 24px !important;
    font-weight: 500;
}

.doc-edit-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
}

.doc-error {
    margin: -6px 0 10px;
    color: #de350b;
    font-size: 12px;
}

.doc-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    max-width: 480px;
    margin: 80px auto;
    text-align: center;
}

.doc-empty h1 {
    margin: 8px 0 0;
    font-size: 24px;
    font-weight: 500;
}

.danger {
    color: #de350b !important;
}
</style>
