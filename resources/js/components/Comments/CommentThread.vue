<template>
  <section class="comments" aria-label="Comments">
    <h3 class="comments-title">
      Comments <span class="comments-count">{{ items.length }}</span>
    </h3>

    <div class="ct-comment">
      <Avatar size="medium" :avatar="$root.user.avatar_url"/>
      <div class="comment-main">
        <button v-if="!composing" type="button" class="comment-placeholder" @click="composing = true">
          {{ placeholder }}
        </button>
        <template v-else>
          <MarkdownEditor
            v-model="draft"
            :rows="4"
            :label="placeholder"
            :placeholder="placeholder"
            :invalid="!!error"
            autofocus
            @submit="add"
          />
          <p v-if="error" class="comment-error">{{ error }}</p>
          <div class="comment-actions">
            <va-button type="primary" size="sm" :disabled="!draft.trim()" :loading="saving" @click="add">Save</va-button>
            <va-button type="subtle" size="sm" :disabled="saving" @click="cancel">Cancel</va-button>
            <span class="muted comment-tip">Ctrl+Enter to save</span>
          </div>
        </template>
      </div>
    </div>

    <ol class="comment-list">
      <li v-for="comment in ordered" :key="comment.id" class="ct-comment">
        <a :href="comment.user.url" tabindex="-1"><Avatar size="medium" :avatar="comment.user.avatar_url"/></a>
        <div class="comment-main">
          <div class="comment-meta">
            <a :href="comment.user.url" class="comment-author">{{ comment.user.name }}</a>
            <span class="muted" :title="formatDateTime(comment.created_at)">{{ timeAgo(comment.created_at) }}</span>
            <span v-if="comment.updated_at !== comment.created_at" class="muted">· edited</span>
          </div>

          <template v-if="editing && editing.id === comment.id">
            <MarkdownEditor v-model="editing.body" :rows="3" label="Edit comment" autofocus @submit="saveEdit"/>
            <div class="comment-actions">
              <va-button type="primary" size="sm" :disabled="!editing.body.trim()" :loading="saving" @click="saveEdit">Save</va-button>
              <va-button type="subtle" size="sm" :disabled="saving" @click="editing = null">Cancel</va-button>
            </div>
          </template>
          <template v-else>
            <MarkdownView :source="comment.body" class="comment-body"/>
            <div v-if="comment.can_edit" class="comment-links">
              <button type="button" @click="editing = { id: comment.id, body: comment.body }">Edit</button>
              <span aria-hidden="true">·</span>
              <button type="button" @click="confirmRemove(comment)">Delete</button>
            </div>
          </template>
        </div>
      </li>
    </ol>
  </section>
</template>

<script>
import api from '../../api';
import { errorMessage, formatDateTime, timeAgo } from '../../utils/format';
import MarkdownEditor from '../Markdown/MarkdownEditor.vue';
import MarkdownView from '../Markdown/MarkdownView.vue';

/**
 * Comments of any commentable entity (CommentableType in api.js): list, add, edit and delete own.
 * Newest first. Emits "change" with the current count.
 */
export default {
    name: 'CommentThread',
    components: { MarkdownEditor, MarkdownView },
    props: {
        /** @type {import('vue').PropOptions<import('../../api').CommentableType>} */
        type: { type: String, required: true },
        id: { type: Number, required: true },
        /** @type {import('vue').PropOptions<import('../../api').Comment[]>} */
        comments: { type: Array, default: () => [] },
        placeholder: { type: String, default: 'Add a comment…' },
    },
    data() {
        return {
            items: [...this.comments],
            composing: false,
            draft: '',
            editing: null,
            saving: false,
            error: '',
        };
    },
    computed: {
        ordered() {
            return [...this.items].reverse();
        },
    },
    watch: {
        comments(comments) {
            this.items = [...comments];
        },
    },
    methods: {
        timeAgo,
        formatDateTime,
        async add() {
            if (!this.draft.trim() || this.saving) return;
            this.saving = true;
            this.error = '';
            try {
                const comment = await api.comments.create({ commentable_type: this.type, commentable_id: this.id, body: this.draft });
                this.items.push(comment);
                this.cancel();
                this.$emit('change', this.items.length);
            } catch (e) {
                this.error = errorMessage(e);
            } finally {
                this.saving = false;
            }
        },
        cancel() {
            this.composing = false;
            this.draft = '';
            this.error = '';
        },
        async saveEdit() {
            if (!this.editing.body.trim() || this.saving) return;
            this.saving = true;
            try {
                const saved = await api.comments.update(this.editing.id, { body: this.editing.body });
                this.items = this.items.map(c => (c.id === saved.id ? saved : c));
                this.editing = null;
            } catch (e) {
                this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
            } finally {
                this.saving = false;
            }
        },
        confirmRemove(comment) {
            this.VaModal.confirm({
                title: 'Delete this comment?',
                message: 'This cannot be undone.',
                type: 'danger',
                onConfirm: async () => {
                    try {
                        await api.comments.remove(comment.id);
                        this.items = this.items.filter(c => c.id !== comment.id);
                        this.$emit('change', this.items.length);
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
.comments-title {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 16px;
    font-size: 16px;
    font-weight: 600;
}

.comments-count {
    min-width: 20px;
    padding: 0 6px;
    border-radius: 10px;
    background: #ebecf0;
    color: #42526e;
    font-size: 12px;
    line-height: 20px;
    text-align: center;
}

.comment-list {
    list-style: none;
    margin: 0;
    padding: 0;
}

/* Not ".comment": vue-atlas styles that class globally (italic, for code highlighting). */
.ct-comment {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
}

.comment-main {
    flex: 1;
    min-width: 0;
}

.comment-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 8px;
    margin-bottom: 2px;
    font-size: 13px;
}

.comment-meta a.comment-author:not(.va-btn) {
    color: #172b4d;
    font-weight: 600;
}

.comment-body {
    font-size: 14px;
}

.comment-placeholder {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #dfe1e6;
    border-radius: 3px;
    background: #fff;
    color: #7a869a;
    font: inherit;
    font-size: 14px;
    text-align: left;
    cursor: text;
}

.comment-placeholder:hover {
    background: #fafbfc;
    border-color: #c1c7d0;
}

.comment-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
}

.comment-tip {
    font-size: 12px;
}

.comment-links {
    display: flex;
    gap: 6px;
    margin-top: 2px;
    font-size: 12px;
    color: #6b778c;
}

.comment-links button {
    padding: 0;
    border: 0;
    background: none;
    color: #6b778c;
    font: inherit;
    cursor: pointer;
}

.comment-links button:hover {
    color: #0052cc;
    text-decoration: underline;
}

.comment-error {
    margin: 6px 0 0;
    color: #de350b;
    font-size: 12px;
}
</style>
