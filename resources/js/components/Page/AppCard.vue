<template>
  <va-card :elevation="0" padding="0" class="app-card">
    <header v-if="title || $slots.actions" class="app-card-header">
      <div class="app-card-heading">
        <h3 v-if="title" class="app-card-title">{{ title }}</h3>
        <p v-if="subtitle" class="app-card-subtitle">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="app-card-actions">
        <slot name="actions"/>
      </div>
    </header>
    <div class="app-card-body" :class="`app-card-body--${padding}`">
      <slot/>
    </div>
  </va-card>
</template>

<script>
/**
 * The one card used across pages: vue-atlas VaCard with a consistent border, spacing and optional header.
 * (VaCard writes its `padding` prop straight into a style, so unitless numbers such as :padding="16"
 * are silently dropped; spacing is handled here instead.)
 */
export default {
    name: 'AppCard',
    props: {
        title: { type: String, default: '' },
        subtitle: { type: String, default: '' },
        // md: regular content · sm: compact (KPI tiles) · none: edge-to-edge content such as tables
        padding: { type: String, default: 'md', validator: v => ['none', 'sm', 'md'].includes(v) },
    },
};
</script>

<style scoped>
/* No overflow:hidden: dropdowns, date pickers and tooltips inside a card must be able to escape it. */
.app-card {
    border: 1px solid #dfe1e6;
    border-radius: 6px;
    box-shadow: 0 1px 1px rgba(9, 30, 66, 0.08), 0 0 1px rgba(9, 30, 66, 0.12);
    min-width: 0;
}

.app-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 20px;
    border-bottom: 1px solid #ebecf0;
}

.app-card-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    line-height: 20px;
    color: #172b4d;
}

.app-card-subtitle {
    margin: 2px 0 0;
    font-size: 12px;
    color: #6b778c;
}

.app-card-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.app-card-body--md {
    padding: 20px;
}

.app-card-body--sm {
    padding: 14px 16px;
}

.app-card-body--none {
    padding: 0;
}

/* Edge-to-edge tables: the card border already closes the last row. */
.app-card-body--none ::v-deep tbody tr:last-child td {
    border-bottom: 0;
}
</style>
