<template>
  <!-- renderMarkdown escapes all text before adding markup, so v-html is safe here. -->
  <!-- eslint-disable-next-line vue/no-v-html -->
  <div class="markdown" v-html="html"/>
</template>

<script>
import { renderMarkdown } from '../../utils/markdown';

/** Read-only Markdown (pages, issue descriptions, comments). */
export default {
    name: 'MarkdownView',
    props: {
        source: { type: String, default: '' },
    },
    computed: {
        html() {
            return renderMarkdown(this.source);
        },
    },
};
</script>

<style scoped>
.markdown {
    color: #172b4d;
    font-size: 14px;
    line-height: 1.714;
    overflow-wrap: anywhere;
}

.markdown ::v-deep > :first-child {
    margin-top: 0;
}

.markdown ::v-deep > :last-child {
    margin-bottom: 0;
}

.markdown ::v-deep p,
.markdown ::v-deep ul,
.markdown ::v-deep ol {
    margin: 0 0 12px;
}

.markdown ::v-deep ul,
.markdown ::v-deep ol {
    padding-left: 24px;
}

.markdown ::v-deep h2 {
    font-size: 20px;
    font-weight: 500;
    margin: 28px 0 8px;
}

.markdown ::v-deep h3 {
    font-size: 16px;
    font-weight: 600;
    margin: 24px 0 8px;
}

.markdown ::v-deep h4,
.markdown ::v-deep h5 {
    font-size: 14px;
    font-weight: 600;
    margin: 20px 0 6px;
}

.markdown ::v-deep a {
    color: #0052cc;
}

.markdown ::v-deep code {
    font-family: "SFMono-Medium", "SF Mono", "Segoe UI Mono", Menlo, Consolas, monospace;
    font-size: 12px;
    background: #f4f5f7;
    border-radius: 3px;
    padding: 2px 4px;
}

.markdown ::v-deep blockquote {
    margin: 0 0 12px;
    padding: 4px 0 4px 16px;
    border-left: 2px solid #dfe1e6;
    color: #42526e;
}

.markdown ::v-deep hr {
    border: 0;
    border-top: 2px solid #ebecf0;
    margin: 24px 0;
}

/* Code block: line-number gutter + code, both on the same line height so rows align. */
.markdown ::v-deep .md-code {
    position: relative;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    margin: 0 0 16px;
    background: #f4f5f7;
    border-radius: 3px;
    font-family: "SFMono-Medium", "SF Mono", "Segoe UI Mono", Menlo, Consolas, monospace;
    font-size: 12px;
    line-height: 20px;
}

.markdown ::v-deep .md-code pre {
    margin: 0;
    padding: 8px 0;
    font: inherit;
    white-space: pre;
}

.markdown ::v-deep .md-code-gutter {
    padding: 8px 8px 8px 12px !important;
    text-align: right;
    color: #7a869a;
    background: #ebecf0;
    border-radius: 3px 0 0 3px;
    user-select: none;
}

.markdown ::v-deep .md-code-body {
    padding: 8px 16px !important;
    overflow-x: auto;
}

.markdown ::v-deep .md-code-body code {
    background: none;
    padding: 0;
    font-size: inherit;
}

.markdown ::v-deep .md-code-lang {
    position: absolute;
    top: 4px;
    right: 8px;
    font-size: 11px;
    color: #7a869a;
    text-transform: uppercase;
}

.markdown ::v-deep .md-table {
    overflow-x: auto;
    margin: 0 0 16px;
}

.markdown ::v-deep table {
    border-collapse: collapse;
    min-width: 50%;
}

.markdown ::v-deep th,
.markdown ::v-deep td {
    border: 1px solid #dfe1e6;
    padding: 6px 10px;
    text-align: left;
}

.markdown ::v-deep th {
    background: #f4f5f7;
    font-weight: 600;
}
</style>
