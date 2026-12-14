<template>
  <va-page :size="size">
    <va-page-header>
      <div v-if="breadcrumbs.length" slot="breadcrumb">
        <va-breadcrumb separator="/">
          <va-breadcrumb-item
            v-for="(crumb, index) in breadcrumbs"
            :key="index"
          >
            <a v-if="crumb.href" :href="crumb.href">{{ crumb.label }}</a>
            <template v-else>{{ crumb.label }}</template>
          </va-breadcrumb-item>
        </va-breadcrumb>
      </div>
      <div slot="title">{{ title }}</div>
      <div v-if="subtitle" slot="subtitle">{{ subtitle }}</div>
      <div v-if="$slots.actions" slot="actions">
        <slot name="actions"/>
      </div>
    </va-page-header>
    <slot/>
  </va-page>
</template>

<script>
import { route } from '../../api';

/** Standard page shell: breadcrumbs, title, optional subtitle and action buttons. */
export default {
    name: 'AppPage',
    props: {
        title: { type: String, required: true },
        subtitle: { type: String, default: '' },
        size: { type: String, default: 'lg' },
        // [{ label, href? }] – "Home" is prepended automatically.
        crumbs: { type: Array, default: () => [] },
    },
    computed: {
        breadcrumbs() {
            return [{ label: this.$t('label.home'), href: route('dashboard') }, ...this.crumbs];
        },
    },
};
</script>
