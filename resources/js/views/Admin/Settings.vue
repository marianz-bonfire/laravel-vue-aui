<template>
  <SidePanelLayout :label="$t('label.admin_settings')">
    <template #header>
      <a :href="route('dashboard')" class="admin-back">
        <va-icon type="arrow-left" size="14px"/>
        <span>{{ $t('label.admin_settings') }}</span>
      </a>
      <label class="admin-switch-label" for="admin-switch">Switch settings</label>
      <div class="admin-switch">
        <va-icon :type="area.icon" size="14px" class="admin-switch-icon"/>
        <select id="admin-switch" :value="areaIndex" @change="switchArea($event.target.value)">
          <option v-for="(option, index) in areas" :key="option.label" :value="index">{{ option.label }}</option>
        </select>
        <va-icon type="angle-down" size="14px" class="admin-switch-caret"/>
      </div>
    </template>

    <template #nav>
      <a
        v-for="item in area.items"
        :key="item.url"
        :href="item.url"
        class="spl-link admin-item"
        :class="{ active: item.active }"
        :aria-current="item.active ? 'page' : null"
      >{{ item.label }}</a>

      <template v-if="records.length">
        <div class="spl-section-title">{{ $t(`label.${area.records}`) }}</div>
        <a v-for="record in records" :key="record.value" :href="record.url" class="spl-link">
          <EntityTile :name="record.label" :appearance="record.appearance" :size="20"/>
          <span>{{ record.label }}</span>
          <span class="spl-count">{{ record.key }}</span>
        </a>
      </template>
    </template>

    <template #footer>
      <va-button class="admin-invite" @click="inviting = true">Invite people</va-button>
      <LinkButton icon-before="question-circle" :href="route('components')" aria-label="Component gallery"/>
    </template>

    <header class="admin-header">
      <div>
        <h1 class="admin-title">{{ sectionTitle }}</h1>
        <p class="admin-description">{{ config.description }}</p>
      </div>
      <va-button type="primary" icon-before="plus" @click="controller.openEditor()">New {{ config.entity }}</va-button>
    </header>

    <AppCard padding="none">
      <DataTable
        :key="section"
        :columns="config.columns"
        :rows="rows"
        :busy="loading"
        :pagination="rows.length > 15"
        :column-toggle="false"
        :default-sort="config.sort"
        :search-placeholder="`Search ${sectionTitle.toLowerCase()}…`"
      >
        <template #cell-name="{ row }">
          <span class="inline admin-name">
            <EntityTile v-if="row.key" :name="row.name" :appearance="row.appearance" :size="24"/>
            <va-icon v-if="row.icon" :type="row.icon" :color="row.color" size="14px"/>
            <a v-if="row.url" :href="row.url">{{ row.name }}</a>
            <va-lozenge v-else-if="row.appearance" :type="row.appearance">{{ row.name }}</va-lozenge>
            <span v-else>{{ row.name }}</span>
          </span>
        </template>
        <template #cell-key="{ row }"><code>{{ row.key }}</code></template>
        <template #cell-lead="{ row }">
          <span v-if="row.lead" class="inline admin-person"><Avatar size="xsmall" :avatar="row.lead.avatar_url"/> {{ row.lead.name }}</span>
          <span v-else class="muted">—</span>
        </template>
        <template #cell-is_done="{ row }">
          <va-lozenge :type="row.is_done ? 'success' : 'default'">{{ row.is_done ? 'Resolved' : 'Open' }}</va-lozenge>
        </template>
        <template #cell-color="{ row }">
          <span class="inline"><span class="admin-swatch" :style="{ background: row.color }"/> <code>{{ row.color }}</code></span>
        </template>
        <template #cell-actions="{ row }">
          <span class="inline admin-actions">
            <va-button size="sm" icon-before="pen" @click="controller.openEditor(row)">Edit</va-button>
            <va-button size="sm" type="subtle" icon-before="trash" @click="controller.confirmRemove(row, config.deleteDetail(row))">Delete</va-button>
          </span>
        </template>
      </DataTable>
    </AppCard>

    <CrudModal
      v-if="controller.editing"
      :entity="config.entity"
      :fields="config.fields(lookups)"
      :value="controller.editing.row"
      :defaults="config.defaults(rows)"
      :appearances="lookups.appearances"
      :save="controller.saveEntity"
      width="600px"
      @close="controller.editing = null"
    />
    <CrudModal
      v-if="inviting"
      entity="user"
      :fields="userFields"
      :defaults="{ status: true }"
      :save="invite"
      width="640px"
      @close="inviting = false"
    />
  </SidePanelLayout>
</template>

<script>
import api, { route } from '../../api';
import CrudModal from '../../components/Crud/CrudModal.vue';
import EntityTile from '../../components/Page/EntityTile.vue';
import SidePanelLayout from '../../components/Page/SidePanelLayout.vue';
import { crudController } from '../../mixins/crud';
import lookupsStore, { withLookups } from '../../stores/lookups';
import { errorMessage } from '../../utils/format';
import { userFields } from '../Users/fields';
import { entities } from '../entities';

/**
 * Admin settings: areas and links come from config/navigation.php ("admin"), each section's
 * table and form from views/entities.js. The route decides the section.
 */
export default {
    components: { CrudModal, EntityTile, SidePanelLayout },
    mixins: [withLookups],
    props: {
        section: { type: String, required: true, validator: v => v in entities },
    },
    data() {
        const config = entities[this.section];
        return {
            rows: [],
            loading: false,
            inviting: false,
            controller: crudController({ client: config.client, title: config.title, refreshLookups: true }, () => this.load()),
        };
    },
    computed: {
        config() {
            return entities[this.section];
        },
        areas() {
            return this.$root.navigation.admin || [];
        },
        areaIndex() {
            return Math.max(0, this.areas.findIndex(a => a.active));
        },
        area() {
            return this.areas[this.areaIndex] || { label: '', icon: 'cog', items: [] };
        },
        sectionTitle() {
            const item = this.area.items.find(i => i.active);
            return item ? item.label : '';
        },
        records() {
            return (this.area.records && this.lookups[this.area.records]) || [];
        },
        userFields() {
            return userFields(this.lookups);
        },
    },
    mounted() {
        this.load();
    },
    beforeDestroy() {
        this.controller.$destroy();
    },
    methods: {
        route,
        async load() {
            this.loading = true;
            try {
                this.rows = await this.config.client.list();
            } catch (e) {
                this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
            } finally {
                this.loading = false;
            }
        },

        switchArea(index) {
            const target = this.areas[Number(index)];
            if (target && target.items.length) window.location.href = target.items[0].url;
        },
        async invite(form) {
            const user = await api.users.create(form);
            lookupsStore.refresh().catch(() => {});
            this.notification.success({ title: 'Invited', message: `${user.name} can now sign in.`, duration: 3000 });
            return user;
        },
    },
};
</script>

<style scoped>
.spl a.admin-back:not(.va-btn) {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    color: #172b4d;
    font-size: 16px;
    font-weight: 600;
    text-decoration: none;
}

.spl a.admin-back:not(.va-btn):hover {
    color: #0052cc;
    text-decoration: none;
}

.admin-switch-label {
    display: block;
    margin-bottom: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #42526e;
}

.admin-switch {
    position: relative;
    display: flex;
    align-items: center;
}

.admin-switch select {
    width: 100%;
    height: 36px;
    padding: 0 32px 0 36px;
    border: 1px solid #c1c7d0;
    border-radius: 3px;
    background: #fff;
    color: #172b4d;
    font: inherit;
    font-size: 14px;
    appearance: none;
    cursor: pointer;
}

.admin-switch select:hover {
    background: #fafbfc;
}

.admin-switch select:focus {
    outline: 2px solid #4c9aff;
    outline-offset: -1px;
}

.admin-switch-icon,
.admin-switch-caret {
    position: absolute;
    pointer-events: none;
    color: #42526e;
}

.admin-switch-icon {
    left: 12px;
}

.admin-switch-caret {
    right: 12px;
}

.admin-item {
    padding-left: 28px;
}

.admin-invite {
    flex: 1;
    justify-content: center;
}

.admin-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}

.admin-title {
    margin: 0 0 4px;
    font-size: 24px;
    font-weight: 500;
    color: #172b4d;
}

.admin-description {
    margin: 0;
    color: #6b778c;
}

.admin-person {
    display: inline-flex;
    flex-wrap: nowrap;
    white-space: nowrap;
    align-items: center;
    gap: 6px;
}

.admin-name {
    gap: 8px;
}

.admin-actions {
    justify-content: flex-end;
}

.admin-swatch {
    display: inline-block;
    width: 14px;
    height: 14px;
    border-radius: 3px;
    border: 1px solid rgba(9, 30, 66, 0.15);
}

.spl .spl-link .spl-count {
    font-family: "SFMono-Medium", "SF Mono", Menlo, Consolas, monospace;
    font-size: 11px;
}
</style>
