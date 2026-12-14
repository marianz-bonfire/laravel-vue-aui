<template>
  <AppPage
    :title="$t('label.components')"
    subtitle="Every vue-atlas and AtlasKit component, fed by the live API (lookups, users, dashboard)."
    :crumbs="[{ label: $t('label.components') }]"
  >
    <template #actions>
      <va-button icon-before="sync-alt" :loading="loading" @click="load">Reload data</va-button>
      <va-button type="help" icon-before="route" @click="startTour">Take the tour</va-button>
    </template>

    <SectionMessage v-if="error" appearance="error" title="Could not load sample data">{{ error }}</SectionMessage>

    <!-- In-page index -->
    <nav class="gallery-index">
      <a v-for="section in sections" :key="section.id" :href="`#${section.id}`">{{ section.title }}</a>
    </nav>

    <SpotlightContext ref="tour">
      <div>
        <!-- ============================== vue-atlas ============================== -->
        <h2 id="va-buttons" class="gallery-heading">vue-atlas · Buttons, lozenges & badges</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <Spotlight :step="1">
            <template #message>Button, lozenge and badge variants are generated from App\Enums\Appearance, served by /api/lookups.</template>
            <div class="row">
              <va-button v-for="a in lookups.appearances" :key="`b-${a.value}`" :type="a.value">{{ a.label }}</va-button>
            </div>
          </Spotlight>
          <div class="row">
            <va-button-group>
              <va-button v-for="level in lookups.levels" :key="level.value" :active="selectedLevel === level.value" @click="selectedLevel = level.value">
                {{ level.label }}
              </va-button>
            </va-button-group>
            <va-button size="sm" icon-before="plus">Small</va-button>
            <va-button size="lg" icon-after="arrow-right">Large</va-button>
            <va-button :loading="true">Loading</va-button>
            <va-button disabled>Disabled</va-button>
          </div>
          <div class="row">
            <va-lozenge v-for="a in lookups.appearances" :key="`l-${a.value}`" :type="a.value">{{ a.label }}</va-lozenge>
          </div>
          <div class="row">
            <span v-for="dept in departmentStats" :key="dept.id" class="inline">
              {{ dept.name }} <va-badge type="primary">{{ dept.users_count }}</va-badge>
            </span>
          </div>
        </va-card>

        <h2 id="va-layout" class="gallery-heading">vue-atlas · Layout, tabs, collapse & progress</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <va-row :gutter="16">
            <va-column :xs="12" :md="6">
              <h4>va-progress-tracker (levels)</h4>
              <va-progress-tracker :labels="levelLabels" :current="levelIndex"/>
              <h4>va-tabs (departments → positions)</h4>
              <va-tabs v-if="lookups.departments.length">
                <va-tab v-for="dept in lookups.departments.slice(0, 4)" :key="dept.value" :name="dept.label">
                  <ul class="plain">
                    <li v-for="p in positionsOf(dept.value)" :key="p.value">{{ p.label }}</li>
                  </ul>
                </va-tab>
              </va-tabs>
            </va-column>
            <va-column :xs="12" :md="6">
              <h4>va-collapse (accordion, levels → positions)</h4>
              <va-collapse accordion>
                <va-collapse-panel v-for="(level, index) in levels" :key="level.id" :header="`${level.name} · ${level.positions_count} positions`" :index="index">
                  <va-lozenge :type="level.appearance">rank {{ level.rank }}</va-lozenge>
                </va-collapse-panel>
              </va-collapse>
              <h4>va-placeholder & va-loading</h4>
              <div class="inline">
                <va-placeholder rounded animated style="width: 260px">
                  <va-placeholder-heading image/>
                  <va-placeholder-text :lines="2"/>
                </va-placeholder>
                <va-loading size="md"/>
              </div>
            </va-column>
          </va-row>
        </va-card>

        <h2 id="va-forms" class="gallery-heading">vue-atlas · Form controls</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <va-form type="vertical">
            <va-row :gutter="16">
              <va-column :xs="12" :md="6">
                <va-form-item label="va-input">
                  <va-input v-model="form.name" icon="user" placeholder="Name" clearable/>
                </va-form-item>
                <va-form-item label="va-select (departments)">
                  <va-select v-model="form.department" :options="lookups.departments" placeholder="Department" search no-uncheck/>
                </va-form-item>
                <va-form-item label="va-radio-group (genders)">
                  <va-radio-group v-model="form.gender">
                    <!-- vue-atlas: "label" is the option's value, the slot is its text -->
                    <va-radio v-for="g in lookups.genders" :key="g.value" :label="g.value">{{ g.label }}</va-radio>
                  </va-radio-group>
                </va-form-item>
                <va-form-item label="va-toggle (statuses)">
                  <span class="inline">
                    <va-toggle v-model="form.active"/> {{ optionLabel(lookups.statuses, form.active) }}
                  </span>
                </va-form-item>
                <va-form-item label="va-textarea">
                  <va-textarea v-model="form.notes" placeholder="Notes" autosize/>
                </va-form-item>
              </va-column>
              <va-column :xs="12" :md="6">
                <va-form-item :label="`va-range (level rank: ${form.rank})`">
                  <va-range v-model="form.rank" :min="rankRange.min" :max="rankRange.max" :step="1"/>
                </va-form-item>
                <va-form-item label="va-datepicker">
                  <va-datepicker v-model="form.date"/>
                </va-form-item>
                <va-form-item label="va-timepicker">
                  <va-timepicker v-model="form.time"/>
                </va-form-item>
                <va-form-item label="va-color-picker">
                  <va-color-picker :color="form.color" @change="form.color = $event.hex || $event"/>
                </va-form-item>
              </va-column>
            </va-row>
          </va-form>
          <pre class="json">{{ form }}</pre>
        </va-card>

        <h2 id="va-data" class="gallery-heading">vue-atlas · Table & pagination (server side)</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <va-table hover>
            <table>
              <thead>
                <tr><th>Name</th><th>E-mail</th><th>Department</th><th>Status</th></tr>
              </thead>
              <tbody>
                <tr v-for="user in usersPage.data" :key="user.id">
                  <td><a :href="route('users.show', { user: user.id })">{{ user.name }}</a></td>
                  <td>{{ user.email }}</td>
                  <td><va-lozenge v-if="user.department" :type="user.department.appearance">{{ user.department.name }}</va-lozenge></td>
                  <td>{{ optionLabel(lookups.statuses, user.status) }}</td>
                </tr>
              </tbody>
            </table>
          </va-table>
          <div class="row">
            <va-pagination :total="usersPage.total" :per-page="perPage" :value="page" @change="goToPage"/>
            <span class="muted">{{ usersPage.total }} users</span>
          </div>
        </va-card>

        <h2 id="va-feedback" class="gallery-heading">vue-atlas · Feedback & overlays</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <div class="row">
            <va-alert v-for="a in alertTypes" :key="a" :type="a" :title="`va-alert ${a}`" class="alert">
              <p>{{ totalsSentence }}</p>
            </va-alert>
          </div>
          <div class="row">
            <va-button @click="notify">this.notification</va-button>
            <va-button @click="toast">this.VaToast</va-button>
            <va-button @click="confirm">this.VaModal.confirm</va-button>
            <va-button @click="$root.showAside()">va-aside</va-button>
            <va-dropdown>
              <div slot="trigger"><va-button icon-after="angle-down">va-dropdown</va-button></div>
              <li v-for="link in $root.navigation.settings" :key="link.url"><a :href="link.url">{{ link.label }}</a></li>
            </va-dropdown>
            <va-tooltip content="va-tooltip from vue-atlas" placement="top" trigger="hover">
              <va-button>va-tooltip</va-button>
            </va-tooltip>
          </div>
        </va-card>

        <!-- ============================== AtlasKit ============================== -->
        <h2 id="ak-people" class="gallery-heading">AtlasKit · People</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <Spotlight :step="2">
            <template #message>Avatars, groups and the user picker all show real users from /api/users.</template>
            <div class="row">
              <Avatar
                v-for="(size, index) in avatarSizes"
                :key="size"
                :size="size"
                :avatar="usersPage.data[index] && usersPage.data[index].avatar_url"
                :presence="usersPage.data[index] && usersPage.data[index].status ? 'online' : 'offline'"
              />
              <AvatarGroup :users="avatarUsers" size="medium" :limit="6"/>
            </div>
          </Spotlight>
          <div class="row">
            <div class="field">
              <label>UserPicker (searches /api/users)</label>
              <UserPicker v-model="pickedUser" :get-users="searchUsers" :mapper="toPickerUsers" placeholder="Type a name…"/>
            </div>
            <span v-if="pickedUser" class="muted">Picked: {{ pickedUser.name }}</span>
          </div>
        </va-card>

        <h2 id="ak-selects" class="gallery-heading">AtlasKit · Selects, trees & pickers</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <va-row :gutter="16">
            <va-column :xs="12" :md="6">
              <div class="field">
                <label>Select (multi, departments)</label>
                <Select v-model="pickedDepartments" :options="lookups.departments" :normalizer="optionNormalizer" multi is-clearable placeholder="Departments"/>
              </div>
              <div class="field">
                <label>TreeSelect (department → position)</label>
                <TreeSelect v-model="pickedNode" :options="orgTree" placeholder="Pick a position" is-clearable/>
              </div>
              <div class="field">
                <label>DatePicker</label>
                <DatePicker v-model="pickedDate"/>
              </div>
              <div class="field">
                <label>DateRangePicker</label>
                <DateRangePicker v-model="pickedRange" show-quick-ranges/>
              </div>
              <div class="field">
                <label>ColorPicker</label>
                <ColorPicker v-model="pickedColor"/>
              </div>
            </va-column>
            <va-column :xs="12" :md="6">
              <label>Tree (organization)</label>
              <Tree v-model="pickedNode" :nodes="orgTree" :expand-level="1"/>
            </va-column>
          </va-row>
        </va-card>

        <h2 id="ak-forms" class="gallery-heading">AtlasKit · Form fields</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <p class="muted">Schema-driven forms (CrudForm) render these: the same schema edits users on the Users page.</p>
          <CrudForm :fields="sampleFields" :form="sampleForm"/>
          <div class="row">
            <FieldGroup label="Input (standalone)">
              <TextField><Input v-model="sampleInput" placeholder="Input inside TextField"/></TextField>
            </FieldGroup>
            <FieldGroup label="TextArea">
              <TextArea v-model="sampleText" placeholder="TextArea"/>
            </FieldGroup>
          </div>
          <div class="row">
            <Checkbox :checked="flags.checkbox" @input="flags.checkbox = $event">Checkbox</Checkbox>
            <span class="inline"><Toggle v-model="flags.toggle"/> Toggle</span>
            <span class="inline"><LockSwitch v-model="flags.lock"/> LockSwitch</span>
          </div>
        </va-card>

        <h2 id="ak-display" class="gallery-heading">AtlasKit · Display</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <Breadcrumbs :items="breadcrumbItems" copy/>
          <div class="row">
            <Button v-for="a in akButtonAppearances" :key="a" :appearance="a">{{ a }}</Button>
            <Button appearance="primary" is-loading>Loading</Button>
          </div>
          <div class="row">
            <Badge :value="usersPage.total"/>
            <Lozenge v-for="a in akLozengeAppearances" :key="a" :appearance="a">{{ a }}</Lozenge>
            <Tag v-for="dept in lookups.departments" :key="dept.value" :label="dept.label" color="blue-light"/>
          </div>
          <div class="row">
            <Spinner size="small"/><Spinner size="medium"/><Spinner size="large"/>
            <component :is="icon" v-for="icon in icons" :key="icon.name" size="large"/>
          </div>
          <div class="row">
            <Tooltip label="AtlasKit Tooltip component"><Button>Tooltip</Button></Tooltip>
            <Button v-tooltip="'v-tooltip directive'">v-tooltip</Button>
            <CopyToClipboard :text="usersPage.data[0] ? usersPage.data[0].email : ''" label="Copy first user's e-mail"/>
          </div>
          <div class="progress-list">
            <ProgressBar
              v-for="card in progressCards"
              :key="card.key"
              :progress="card.percent"
              :label="`${card.label}: ${card.value}`"
            />
          </div>
          <div class="row">
            <SectionMessage v-for="a in sectionAppearances" :key="a" :appearance="a" :title="a" class="section-message">
              {{ totalsSentence }}
            </SectionMessage>
          </div>
        </va-card>

        <h2 id="ak-overlays" class="gallery-heading">AtlasKit · Menus, dialogs & flags</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <div class="row">
            <Dropdown label="Dropdown">
              <DropdownGroup :label="$t('label.departments')">
                <DropdownItem v-for="dept in lookups.departments.slice(0, 4)" :key="dept.value" @select="pickedDepartmentName = dept.label">{{ dept.label }}</DropdownItem>
              </DropdownGroup>
              <DropdownGroup :label="$t('label.levels')">
                <DropdownCheckboxItem v-for="level in lookups.levels" :key="level.value" v-model="checkedLevels[level.value]">{{ level.label }}</DropdownCheckboxItem>
              </DropdownGroup>
            </Dropdown>
            <span class="muted">Picked: {{ pickedDepartmentName || '—' }}</span>

            <InlineDialog>
              <template #trigger="{ toggle }"><Button @click="toggle">InlineDialog</Button></template>
              <div class="dialog">{{ totalsSentence }}</div>
            </InlineDialog>

            <Button appearance="primary" @click="modalOpen = true">Modal</Button>
            <Button @click="addFlag">Flag</Button>
            <Button @click="topProgress">Top progress bar</Button>
          </div>
          <Menu class="menu">
            <MenuSection :label="$t('label.settings')">
              <MenuItem v-for="link in $root.navigation.settings" :key="link.url" :active="link.active" @click="go(link.url)">{{ link.label }}</MenuItem>
            </MenuSection>
          </Menu>
        </va-card>

        <h2 id="ak-tables" class="gallery-heading">AtlasKit · Tabs, Table & loaders</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <Spotlight :step="3">
            <template #message>The AtlasKit Table sorts, sticks its header and loads more rows on scroll (infinite scroll).</template>
            <div class="tabs">
              <Tabs v-model="tab">
                <TabHeader id="table" slot="tabs"><span>Table</span></TabHeader>
                <TabHeader id="loaders" slot="tabs"><span>Loaders</span></TabHeader>
                <TabHeader id="promised" slot="tabs"><span>PromisedContentLoader</span></TabHeader>
                <TabContent id="table" slot="content">
                  <Table :columns="tableColumns" :data="usersPage.data" sticky :default-column-min-width="120">
                    <template #name="{ row }">
                      <span class="inline"><Avatar size="small" :avatar="row.avatar_url"/>{{ row.name }}</span>
                    </template>
                    <template #department="{ row }">
                      <va-lozenge v-if="row.department" :type="row.department.appearance">{{ row.department.name }}</va-lozenge>
                    </template>
                  </Table>
                </TabContent>
                <TabContent id="loaders" slot="content">
                  <div class="loaders">
                    <AvatarDetailsLoader/><AvatarNameLoader/><BulletListLoader/><FolderPathLoader/>
                    <ListWithImageLoader/><PageDetailsLoader/><TableLoader/>
                  </div>
                </TabContent>
                <TabContent id="promised" slot="content">
                  <PromisedContentLoader :value="lookupsPromise" :width="320" :height="16">
                    <template #default="{ value }">Lookups loaded: {{ Object.keys(value || {}).join(', ') }}</template>
                  </PromisedContentLoader>
                </TabContent>
              </Tabs>
            </div>
          </Spotlight>
        </va-card>

        <h2 id="ak-editor" class="gallery-heading">AtlasKit · RichTextEditor</h2>
        <va-card :elevation="1" :padding="20" class="gallery-card">
          <RichTextEditor v-model="richText" placeholder="Write something…"/>
          <details>
            <summary class="muted">Document JSON</summary>
            <pre class="json">{{ richText }}</pre>
          </details>
        </va-card>

        <SpotlightOverlay/>
      </div>
    </SpotlightContext>

    <Modal v-if="modalOpen" heading="AtlasKit Modal" :actions="['Got it', 'Cancel']" @submit="modalOpen = false" @cancel="modalOpen = false">
      <template #content><p>{{ totalsSentence }}</p></template>
    </Modal>

    <div class="flags">
      <Flag
        v-for="flag in flagList"
        :key="flag.id"
        :type="flag.type"
        :title="flag.title"
        :description="flag.description"
        @close="removeFlag(flag.id)"
      />
    </div>
  </AppPage>
</template>

<script>
import api, { route } from '../../api';
import { CalendarIcon, DashboardIcon, LightbulbIcon, OfficeBuildingIcon, PeopleGroupIcon, SettingsIcon, TopProgress } from '../../components/AtlasKit';
import AppPage from '../../components/Page/AppPage.vue';
import CrudForm, { formFor } from '../../components/Crud/CrudForm.vue';
import { withLookups } from '../../stores/lookups';
import { errorMessage, optionLabel } from '../../utils/format';
import { userFields } from '../Users/fields';

/** Visual variants offered by each library (component API, not data). */
const AK_BUTTON_APPEARANCES = ['default', 'primary', 'subtle', 'link', 'subtle-link', 'warning', 'danger'];
const AK_LOZENGE_APPEARANCES = ['default', 'success', 'removed', 'inprogress', 'new', 'moved'];
const SECTION_APPEARANCES = ['info', 'warning', 'error', 'confirmation', 'change'];
const ALERT_TYPES = ['info', 'success', 'warning', 'danger'];
const FLAG_TYPES = ['success', 'info', 'warning', 'error'];
const AVATAR_SIZES = ['xsmall', 'small', 'medium', 'large', 'xlarge', 'xxlarge'];

const progress = new TopProgress();
let flagId = 0;

export default {
    components: { AppPage, CrudForm },
    mixins: [withLookups],
    data() {
        return {
            loading: false,
            error: '',
            stats: null,
            levels: [],
            usersPage: { data: [], total: 0 },
            page: 1,
            perPage: 8,
            lookupsPromise: null,
            // vue-atlas form demo
            form: { name: '', department: null, gender: null, active: true, notes: '', rank: 0, date: '', time: '', color: '#0052CC' },
            selectedLevel: null,
            // AtlasKit demo state
            pickedUser: undefined,
            pickedDepartments: [],
            pickedNode: undefined,
            pickedDate: undefined,
            pickedRange: { from: undefined, to: undefined },
            pickedColor: '#36B37E',
            pickedDepartmentName: '',
            checkedLevels: {},
            sampleForm: {},
            sampleInput: '',
            sampleText: '',
            flags: { checkbox: true, toggle: true, lock: false },
            modalOpen: false,
            flagList: [],
            tab: 'table',
            // Atlassian Document Format (the editor's native value; it emits ADF JSON back).
            richText: {
                type: 'doc',
                version: 1,
                content: [
                    { type: 'heading', attrs: { level: 3 }, content: [{ type: 'text', text: 'Rich text' }] },
                    {
                        type: 'paragraph',
                        content: [
                            { type: 'text', text: 'Edited with ' },
                            { type: 'text', text: 'tiptap', marks: [{ type: 'strong' }] },
                            { type: 'text', text: ' inside the AtlasKit editor.' },
                        ],
                    },
                ],
            },
            // constants exposed to the template
            akButtonAppearances: AK_BUTTON_APPEARANCES,
            akLozengeAppearances: AK_LOZENGE_APPEARANCES,
            sectionAppearances: SECTION_APPEARANCES,
            alertTypes: ALERT_TYPES,
            avatarSizes: AVATAR_SIZES,
            icons: [DashboardIcon, PeopleGroupIcon, OfficeBuildingIcon, CalendarIcon, LightbulbIcon, SettingsIcon],
            tableColumns: [
                { id: 'name', name: 'Name', width: '2fr', sortable: true },
                { id: 'email', name: 'E-mail', width: '2fr', sortable: true },
                { id: 'department', name: 'Department' },
                { id: 'country', name: 'Country', sortable: true },
            ],
            sections: [
                { id: 'va-buttons', title: 'Buttons' },
                { id: 'va-layout', title: 'Layout' },
                { id: 'va-forms', title: 'Forms' },
                { id: 'va-data', title: 'Table' },
                { id: 'va-feedback', title: 'Feedback' },
                { id: 'ak-people', title: 'People' },
                { id: 'ak-selects', title: 'Selects & trees' },
                { id: 'ak-forms', title: 'Fields' },
                { id: 'ak-display', title: 'Display' },
                { id: 'ak-overlays', title: 'Menus & dialogs' },
                { id: 'ak-tables', title: 'Tabs & tables' },
                { id: 'ak-editor', title: 'Editor' },
            ],
        };
    },
    computed: {
        departmentStats() {
            return (this.stats && this.stats.departments) || [];
        },
        progressCards() {
            if (!this.stats) return [];
            const total = this.stats.users_total || 1;
            return this.stats.cards
                .filter(card => card.key === 'active' || card.key === 'inactive')
                .map(card => ({ ...card, percent: Math.round((card.value / total) * 100) }));
        },
        totalsSentence() {
            if (!this.stats) return 'Loading…';
            return this.stats.cards.map(card => `${card.label}: ${card.value}`).join(' · ');
        },
        levelLabels() {
            return this.lookups.levels.map(l => l.label);
        },
        levelIndex() {
            return Math.max(0, this.lookups.levels.findIndex(l => l.value === this.selectedLevel));
        },
        rankRange() {
            const ranks = this.levels.map(l => l.rank);
            return { min: ranks.length ? Math.min(...ranks) : 0, max: ranks.length ? Math.max(...ranks) : 100 };
        },
        avatarUsers() {
            return this.usersPage.data.map(u => ({ key: u.id, displayName: u.name, avatar: u.avatar_url }));
        },
        orgTree() {
            return this.lookups.departments.map(dept => ({
                id: `department-${dept.value}`,
                label: dept.label,
                children: this.positionsOf(dept.value).map(p => ({ id: `position-${p.value}`, label: p.label })),
            }));
        },
        breadcrumbItems() {
            return [
                { text: this.$root.app.name, link: route('dashboard') },
                { text: this.$t('label.components'), link: route('components') },
            ];
        },
        sampleFields() {
            // A slice of the real user schema; options come from the lookups store.
            return userFields(this.lookups).filter(f => ['first_name', 'email', 'gender', 'department_id', 'position_id', 'status'].includes(f.key));
        },
    },
    watch: {
        sampleFields: {
            immediate: true,
            handler(fields) {
                if (!Object.keys(this.sampleForm).length) this.sampleForm = formFor(fields, this.usersPage.data[0] || null, { status: true });
            },
        },
    },
    mounted() {
        this.load();
    },
    methods: {
        route,
        optionLabel,
        positionsOf(departmentId) {
            return this.lookups.positions.filter(p => p.department_id === departmentId);
        },
        async load() {
            this.loading = true;
            this.error = '';
            this.lookupsPromise = api.lookups();
            try {
                const [stats, levels] = await Promise.all([api.dashboard(), api.levels.list(), this.loadUsers()]);
                this.stats = stats;
                this.levels = levels;
                if (this.selectedLevel === null && this.lookups.levels.length) this.selectedLevel = this.lookups.levels[0].value;
                this.sampleForm = formFor(this.sampleFields, this.usersPage.data[0] || null, { status: true });
            } catch (e) {
                this.error = errorMessage(e);
            } finally {
                this.loading = false;
            }
        },
        async loadUsers() {
            this.usersPage = await api.users.page({
                page: this.page,
                per_page: this.perPage,
                filters: {},
                sort: [{ field: 'last_accessed_at', order: 'desc' }],
            });
        },
        goToPage(page) {
            // VaPagination re-emits "change" from its value watcher; only react to real page changes.
            if (!(page >= 1) || page === this.page) return;
            this.page = page;
            this.loadUsers().catch(e => { this.error = errorMessage(e); });
        },
        /** UserPicker contract: (query) => Promise<{ data: User[] }>. */
        searchUsers(query) {
            return api.users.page({ page: 1, per_page: 10, search: query, filters: {}, sort: [] });
        },
        toPickerUsers(users) {
            return users.map(u => ({ key: u.id, name: u.name, avatar: u.avatar_url }));
        },
        optionNormalizer(option) {
            return { id: option.value, label: option.label, value: option };
        },
        notify() {
            this.notification.success({ title: 'Notification', message: this.totalsSentence, duration: 3000 });
        },
        toast() {
            this.VaToast({ text: this.totalsSentence, type: 'success', placement: 'top-right', duration: 2500 });
        },
        confirm() {
            this.VaModal.confirm({ title: 'Confirm', message: this.totalsSentence, type: 'info' });
        },
        addFlag() {
            const type = FLAG_TYPES[flagId % FLAG_TYPES.length];
            const card = this.stats && this.stats.cards[flagId % this.stats.cards.length];
            this.flagList.push({
                id: ++flagId,
                type,
                title: card ? `${card.label}: ${card.value}` : 'Flag',
                description: `An AtlasKit Flag of type "${type}".`,
            });
        },
        removeFlag(id) {
            this.flagList = this.flagList.filter(flag => flag.id !== id);
        },
        topProgress() {
            progress.start();
            this.load().finally(() => progress.finish());
        },
        startTour() {
            this.$refs.tour.showSpotlight(1);
        },
        go(url) {
            window.location.href = url;
        },
    },
};
</script>

<style scoped>
.gallery-index {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 16px;
    margin-bottom: 16px;
}

.gallery-heading {
    font-size: 16px;
    margin: 28px 0 8px;
}

.gallery-card h4 {
    margin: 16px 0 8px;
}

.row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    margin: 12px 0;
}

.field {
    margin-bottom: 12px;
    min-width: 260px;
}

.field label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #6b778c;
    margin-bottom: 4px;
}

.plain {
    margin: 8px 0;
    padding-left: 18px;
}

.json {
    background: #f4f5f7;
    padding: 12px;
    border-radius: 3px;
    max-height: 240px;
    overflow: auto;
    font-size: 12px;
}

.alert,
.section-message {
    flex: 1 1 260px;
}

.progress-list {
    display: grid;
    gap: 12px;
    max-width: 480px;
    margin: 16px 0;
}

.dialog {
    padding: 12px;
    max-width: 280px;
}

.menu {
    max-width: 280px;
    margin-top: 12px;
}

.tabs ::v-deep nav {
    display: flex;
    gap: 4px;
    border-bottom: 2px solid #ebecf0;
    margin-bottom: 16px;
}

.loaders {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 16px;
}

.flags {
    position: fixed;
    left: 24px;
    bottom: 24px;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
</style>
