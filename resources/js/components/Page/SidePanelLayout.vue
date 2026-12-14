<template>
  <va-page size="lg">
    <div class="spl" :style="{ gridTemplateColumns: `${width}px minmax(0, 1fr)` }">
      <aside class="spl-aside" :aria-label="label">
        <div v-if="$slots.header" class="spl-header">
          <slot name="header"/>
        </div>
        <nav class="spl-nav">
          <slot name="nav"/>
        </nav>
        <div v-if="$slots.footer" class="spl-footer">
          <slot name="footer"/>
        </div>
      </aside>
      <main class="spl-main">
        <slot/>
      </main>
    </div>
  </va-page>
</template>

<script>
/**
 * Product-style layout: a fixed side panel (context header, navigation, footer) next to the content.
 * Used by the docs space, project issues, issue view and admin settings.
 *
 * Navigation markup inside the panel uses the shared classes below:
 *   .spl-section-title  small upper-case group heading
 *   .spl-link           a navigation row (add .active for the current one)
 */
export default {
    name: 'SidePanelLayout',
    props: {
        width: { type: Number, default: 280 },
        label: { type: String, default: 'Section navigation' },
    },
};
</script>

<style>
/*
 * Selectors start with .spl: VaPage's scoped CSS reset (e.g. "[data-v] aside { display: block }") and
 * vue-atlas link colours (".va-page-container a:link:not(.va-btn)") would otherwise win.
 */

/* VaPage appends a 100px spacer; this layout fills the viewport instead. */
.spl + div {
    display: none;
}

.spl {
    display: grid;
    width: calc(100% + 40px);
    margin: 0 -20px;
    min-height: calc(100vh - 50px);
}

.spl > .spl-aside {
    position: sticky;
    top: 0;
    display: flex;
    flex-direction: column;
    height: calc(100vh - 50px);
    background: #fafbfc;
    border-right: 1px solid #dfe1e6;
    min-width: 0;
}

.spl .spl-header {
    padding: 20px 16px 8px;
}

.spl .spl-nav {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 4px 8px 16px;
}

.spl .spl-footer {
    display: flex;
    gap: 8px;
    padding: 12px;
    border-top: 1px solid #dfe1e6;
}

.spl > .spl-main {
    min-width: 0;
    padding: 24px 40px 48px;
}

.spl .spl-section-title {
    margin: 18px 8px 6px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #6b778c;
}

.spl .spl-aside a.spl-link:not(.va-btn) {
    position: relative;
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 32px;
    padding: 4px 8px;
    border-radius: 3px;
    color: #42526e;
    font-size: 14px;
    text-decoration: none;
    cursor: pointer;
}

.spl .spl-aside a.spl-link:not(.va-btn):hover {
    background: #ebecf0;
    color: #172b4d;
    text-decoration: none;
}

.spl .spl-aside a.spl-link.active:not(.va-btn) {
    background: #e9f2ff;
    color: #0c66e4;
    font-weight: 500;
}

.spl .spl-aside a.spl-link.active:not(.va-btn)::before {
    content: "";
    position: absolute;
    left: -4px;
    top: 8px;
    bottom: 8px;
    width: 3px;
    border-radius: 2px;
    background: #0c66e4;
}

.spl .spl-link .spl-count {
    margin-left: auto;
    font-size: 12px;
    color: #6b778c;
}

@media (max-width: 900px) {
    .spl {
        grid-template-columns: 1fr !important;
    }

    .spl > .spl-aside {
        position: static;
        height: auto;
        border-right: 0;
        border-bottom: 1px solid #dfe1e6;
    }

    .spl > .spl-main {
        padding: 20px;
    }
}
</style>
