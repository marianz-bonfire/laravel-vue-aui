<template>
  <AppPage :title="title" :subtitle="config.description" :crumbs="[{ label: title }]">
    <template #actions>
      <LinkButton icon-before="sliders-h" :href="route(`admin.${kind}`)">Manage</LinkButton>
      <va-button type="primary" icon-before="plus" @click="controller.openEditor()">Create {{ config.entity }}</va-button>
    </template>

    <div class="browse-toolbar">
      <TextField class="browse-search">
        <input v-model="search" :placeholder="`Filter ${title.toLowerCase()}…`" :aria-label="`Filter ${title.toLowerCase()}`">
      </TextField>
      <span class="muted">{{ filtered.length }} of {{ rows.length }}</span>
    </div>

    <div v-if="loading && !rows.length" class="browse-grid">
      <AppCard v-for="n in 3" :key="n"><AvatarDetailsLoader/></AppCard>
    </div>
    <NoData v-else-if="!filtered.length" :message="rows.length ? 'Nothing matches your filter.' : `No ${title.toLowerCase()} yet.`"/>
    <div v-else class="browse-grid">
      <a v-for="row in filtered" :key="row.id" :href="row.url" class="browse-link">
        <AppCard class="browse-card">
          <div class="browse-head">
            <EntityTile :name="row.name" :appearance="row.appearance" :size="40"/>
            <div class="browse-heading">
              <strong>{{ row.name }}</strong>
              <code>{{ row.key }}</code>
            </div>
          </div>
          <p class="browse-description">{{ row.description || 'No description.' }}</p>
          <div class="browse-foot">
            <template v-if="kind === 'spaces'">
              <span><va-icon type="file-alt" size="12px"/> {{ row.pages_count }} page(s)</span>
            </template>
            <template v-else>
              <span><va-icon type="tasks" size="12px"/> {{ row.open_issues_count }} open · {{ row.issues_count }} total</span>
              <span v-if="row.lead" class="inline browse-lead">
                <Avatar size="xsmall" :avatar="row.lead.avatar_url"/> {{ row.lead.name }}
              </span>
            </template>
          </div>
        </AppCard>
      </a>
    </div>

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
  </AppPage>
</template>

<script>
import { route } from '../../api';
import CrudModal from '../../components/Crud/CrudModal.vue';
import AppPage from '../../components/Page/AppPage.vue';
import EntityTile from '../../components/Page/EntityTile.vue';
import { crudController } from '../../mixins/crud';
import { withLookups } from '../../stores/lookups';
import { errorMessage } from '../../utils/format';
import { entities } from '../entities';

/** Card grid of spaces or projects (views/entities.js); creating one opens it. */
export default {
    components: { AppPage, CrudModal, EntityTile },
    mixins: [withLookups],
    props: {
        kind: { type: String, required: true, validator: v => ['spaces', 'projects'].includes(v) },
    },
    data() {
        const config = entities[this.kind];
        return {
            rows: [],
            search: '',
            loading: false,
            // After creating, go straight to the new space or project.
            controller: crudController({ client: config.client, title: config.title, refreshLookups: true }, (saved) => {
                if (saved) window.location.href = saved.url;
            }),
        };
    },
    computed: {
        config() {
            return entities[this.kind];
        },
        title() {
            return this.$t(`label.${this.kind}`);
        },
        filtered() {
            const term = this.search.trim().toLowerCase();
            return term
                ? this.rows.filter(r => [r.name, r.key, r.description].join(' ').toLowerCase().includes(term))
                : this.rows;
        },
    },
    async mounted() {
        this.loading = true;
        try {
            this.rows = await this.config.client.list();
        } catch (e) {
            this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
        } finally {
            this.loading = false;
        }
    },
    beforeDestroy() {
        this.controller.$destroy();
    },
    methods: {
        route,
    },
};
</script>

<style scoped>
.browse-toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    margin-bottom: 16px;
}

.browse-search {
    width: 300px;
}

.browse-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 16px;
    width: 100%;
}

/* vue-atlas colours and underlines every `.va-page-container a:link:not(.va-btn)`
   (plus :hover); the card link must out-rank it in every state. */
.browse-grid a.browse-link:not(.va-btn),
.browse-grid a.browse-link:not(.va-btn):link,
.browse-grid a.browse-link:not(.va-btn):visited,
.browse-grid a.browse-link:not(.va-btn):link:hover,
.browse-grid a.browse-link:not(.va-btn):visited:hover,
.browse-grid a.browse-link:not(.va-btn):focus {
    display: block;
    color: inherit;
    text-decoration: none;
    outline: none;
}

.browse-card {
    height: 100%;
    transition: box-shadow 0.15s, border-color 0.15s;
}

.browse-link:hover .browse-card,
.browse-link:focus .browse-card {
    border-color: #b3d4ff;
    box-shadow: 0 4px 8px -2px rgba(9, 30, 66, 0.25), 0 0 1px rgba(9, 30, 66, 0.31);
}

.browse-head {
    display: flex;
    align-items: center;
    gap: 12px;
}

.browse-heading {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}

.browse-heading strong {
    color: #172b4d;
    font-size: 15px;
}

.browse-heading code {
    color: #6b778c;
    font-size: 11px;
}

.browse-description {
    min-height: 40px;
    margin: 14px 0;
    color: #42526e;
    font-size: 13px;
}

.browse-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-top: 12px;
    border-top: 1px solid #ebecf0;
    color: #6b778c;
    font-size: 12px;
}

.browse-lead {
    gap: 6px;
}
</style>
