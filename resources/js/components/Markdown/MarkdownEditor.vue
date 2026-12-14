<template>
  <div class="md-editor" :class="{ 'md-editor--invalid': invalid }">
    <div class="md-editor-tabs" role="tablist">
      <button type="button" role="tab" :aria-selected="!preview" :class="{ active: !preview }" @click="preview = false">Write</button>
      <button type="button" role="tab" :aria-selected="preview" :class="{ active: preview }" @click="preview = true">Preview</button>
      <span class="md-editor-hint">Markdown: **bold**, *italic*, `code`, ``` code blocks, - lists, | tables |</span>
    </div>
    <textarea
      v-show="!preview"
      ref="input"
      class="md-editor-input"
      :value="value"
      :rows="rows"
      :placeholder="placeholder"
      :aria-label="label || placeholder"
      @input="$emit('input', $event.target.value)"
      @keydown.ctrl.enter="$emit('submit')"
      @keydown.meta.enter="$emit('submit')"
    />
    <div v-if="preview" class="md-editor-preview">
      <MarkdownView v-if="value && value.trim()" :source="value"/>
      <span v-else class="muted">Nothing to preview.</span>
    </div>
  </div>
</template>

<script>
import MarkdownView from './MarkdownView.vue';

/** Markdown textarea with a live preview tab. v-model is the Markdown text; Ctrl+Enter emits "submit". */
export default {
    name: 'MarkdownEditor',
    components: { MarkdownView },
    props: {
        value: { type: String, default: '' },
        rows: { type: Number, default: 8 },
        placeholder: { type: String, default: '' },
        label: { type: String, default: '' },
        autofocus: { type: Boolean, default: false },
        invalid: { type: Boolean, default: false },
    },
    data() {
        return { preview: false };
    },
    mounted() {
        if (this.autofocus) this.$nextTick(() => this.$refs.input.focus());
    },
};
</script>

<style scoped>
.md-editor {
    border: 2px solid #dfe1e6;
    border-radius: 3px;
    background: #fafbfc;
    transition: border-color 0.2s, background 0.2s;
}

.md-editor:focus-within {
    border-color: #4c9aff;
    background: #fff;
}

.md-editor--invalid {
    border-color: #de350b;
}

.md-editor-tabs {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 4px 6px;
    border-bottom: 1px solid #ebecf0;
}

.md-editor-tabs button {
    border: 0;
    background: none;
    padding: 4px 8px;
    border-radius: 3px;
    font: inherit;
    font-size: 12px;
    color: #42526e;
    cursor: pointer;
}

.md-editor-tabs button.active {
    background: #ebecf0;
    color: #172b4d;
    font-weight: 600;
}

.md-editor-hint {
    margin-left: auto;
    font-size: 11px;
    color: #7a869a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.md-editor-input {
    display: block;
    width: 100%;
    box-sizing: border-box;
    border: 0;
    outline: 0;
    resize: vertical;
    padding: 8px 10px;
    background: transparent;
    font-family: "SFMono-Medium", "SF Mono", "Segoe UI Mono", Menlo, Consolas, monospace;
    font-size: 13px;
    line-height: 20px;
    color: #172b4d;
}

.md-editor-preview {
    padding: 10px 12px;
    min-height: 80px;
    background: #fff;
}
</style>
