<template>
  <AppPage
    :title="record.name"
    :subtitle="record.email"
    :crumbs="[{ label: $t('label.users'), href: route('users.index') }, { label: record.name }]"
  >
    <template #actions>
      <CopyToClipboard :text="record.email" label="Copy e-mail"/>
      <va-button icon-before="pen" @click="openEditor(record)">Edit</va-button>
      <va-button type="danger" icon-before="trash" :disabled="isSelf" @click="confirmRemove(record)">Delete</va-button>
      <LinkButton icon-before="arrow-left" :href="route('users.index')">Back to users</LinkButton>
    </template>

    <va-row :gutter="16">
      <va-column :xs="12" :md="4">
        <va-card :elevation="1" :padding="20">
          <div class="profile">
            <Avatar size="xxlarge" :avatar="record.avatar_url" :presence="record.status ? 'online' : 'offline'"/>
            <h3>{{ record.name }}</h3>
            <span class="muted">@{{ record.username }}</span>
            <va-lozenge v-if="record.department" :type="record.department.appearance">{{ record.department.name }}</va-lozenge>
            <label class="inline">
              <Toggle :value="record.status" :disabled="isSelf" @input="setStatus"/>
              {{ optionLabel(lookups.statuses, record.status) }}
            </label>
          </div>
        </va-card>
      </va-column>

      <va-column :xs="12" :md="8">
        <va-card :elevation="1" :padding="20">
          <div class="tabs">
            <TabContainer v-model="tab">
              <TabHeader id="profile" slot="tabs"><span>Profile</span></TabHeader>
              <TabHeader id="job" slot="tabs"><span>Job</span></TabHeader>
              <TabHeader id="raw" slot="tabs"><span>Raw JSON</span></TabHeader>

              <TabContent id="profile" slot="content">
                <dl class="details">
                  <template v-for="item in profile">
                    <dt :key="`t-${item.label}`">{{ item.label }}</dt>
                    <dd :key="`d-${item.label}`">{{ item.value || '—' }}</dd>
                  </template>
                </dl>
              </TabContent>
              <TabContent id="job" slot="content">
                <dl class="details">
                  <dt>Department</dt>
                  <dd>{{ record.department ? record.department.name : '—' }}</dd>
                  <dt>Position</dt>
                  <dd>{{ record.position ? record.position.title : '—' }}</dd>
                  <dt>Level</dt>
                  <dd>
                    <va-lozenge v-if="record.position && record.position.level" :type="record.position.level.appearance">
                      {{ record.position.level.name }}
                    </va-lozenge>
                    <template v-else>—</template>
                  </dd>
                  <dt>Member since</dt>
                  <dd>{{ formatDate(record.created_at) }}</dd>
                  <dt>Last seen</dt>
                  <dd>{{ timeAgo(record.last_accessed_at) }}</dd>
                </dl>
              </TabContent>
              <TabContent id="raw" slot="content">
                <pre class="raw">{{ JSON.stringify(record, null, 2) }}</pre>
              </TabContent>
            </TabContainer>
          </div>
        </va-card>
      </va-column>
    </va-row>

    <CrudModal
      v-if="editing"
      entity="user"
      :fields="fields"
      :value="editing.row"
      :save="saveEntity"
      width="640px"
      @close="editing = null"
    />
  </AppPage>
</template>

<script>
import api, { route } from '../../api';
import AppPage from '../../components/Page/AppPage.vue';
import CrudModal from '../../components/Crud/CrudModal.vue';
import { TabContainer, TabContent, TabHeader } from '../../components/AtlasKit/components/Tabs';
import { crud } from '../../mixins/crud';
import { withLookups } from '../../stores/lookups';
import { errorMessage, formatDate, optionLabel, timeAgo } from '../../utils/format';
import { userFields } from './fields';

export default {
    components: { AppPage, CrudModal, TabContainer, TabContent, TabHeader },
    mixins: [withLookups, crud({ client: api.users, title: u => u.name, refreshLookups: true })],
    props: {
        /** @type {import('vue').PropOptions<import('../../api').User>} */
        user: { type: Object, required: true },
    },
    data() {
        return {
            tab: 'profile',
            record: { ...this.user },
        };
    },
    computed: {
        isSelf() {
            return !!this.$root.user && this.$root.user.id === this.record.id;
        },
        fields() {
            return userFields(this.lookups);
        },
        profile() {
            return [
                { label: 'First name', value: this.record.first_name },
                { label: 'Last name', value: this.record.last_name },
                { label: 'Username', value: this.record.username },
                { label: 'E-mail', value: this.record.email },
                { label: 'Gender', value: optionLabel(this.lookups.genders, this.record.gender) },
                { label: 'Country', value: this.record.country },
                { label: 'Address', value: this.record.address },
            ];
        },
    },
    methods: {
        route,
        formatDate,
        timeAgo,
        optionLabel,
        /** crud mixin hook: null after a delete, the saved user after an update. */
        afterChange(saved) {
            if (saved) {
                this.record = saved;
            } else {
                window.location.href = route('users.index');
            }
        },
        async setStatus(status) {
            const previous = this.record.status;
            this.record.status = status;
            try {
                this.record = await api.users.update(this.record.id, { status });
            } catch (e) {
                this.record.status = previous;
                this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
            }
        },
    },
};
</script>

<style scoped>
.profile {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    text-align: center;
}

.tabs ::v-deep nav {
    display: flex;
    gap: 4px;
    border-bottom: 2px solid #ebecf0;
    margin-bottom: 16px;
}

.details {
    display: grid;
    grid-template-columns: 160px 1fr;
    gap: 8px 16px;
    margin: 0;
}

.details dt {
    color: #6b778c;
}

.details dd {
    margin: 0;
}

.raw {
    background: #f4f5f7;
    padding: 12px;
    border-radius: 3px;
    max-height: 360px;
    overflow: auto;
    font-size: 12px;
}
</style>
