<template>
  <AppPage
    size="sm"
    title="Profile and visibility"
    subtitle="Manage your personal information."
    :crumbs="[{ label: $t('label.settings') }, { label: $t('label.profile') }]"
  >
    <va-card :elevation="1" :padding="20">
      <div class="profile-head inline">
        <Avatar size="xlarge" :avatar="$root.user.avatar_url" presence="online"/>
        <div>
          <h3>{{ $root.user.name }}</h3>
          <span class="muted">@{{ $root.user.username }} · {{ $root.user.email }}</span>
        </div>
      </div>

      <CrudForm :fields="fields" :form="form" :errors="errors"/>

      <div class="actions">
        <va-button type="primary" :loading="saving" @click="save">{{ $t('label.save_changes') }}</va-button>
        <va-button type="subtle" :disabled="saving" @click="reset">{{ $t('label.cancel') }}</va-button>
      </div>
    </va-card>
  </AppPage>
</template>

<script>
import api from '../../api';
import AppPage from '../../components/Page/AppPage.vue';
import CrudForm, { formFor, validationErrors } from '../../components/Crud/CrudForm.vue';
import { withLookups } from '../../stores/lookups';
import { errorMessage } from '../../utils/format';
import { userFields } from '../Users/fields';

/** Fields a user edits about themselves; the rest (status, department, …) is managed on the Users page. */
const OWN_FIELDS = ['first_name', 'last_name', 'username', 'email', 'gender', 'country', 'address'];

export default {
    components: { AppPage, CrudForm },
    mixins: [withLookups],
    data() {
        return {
            form: {},
            errors: {},
            saving: false,
        };
    },
    computed: {
        fields() {
            return userFields(this.lookups).filter(f => OWN_FIELDS.includes(f.key));
        },
    },
    created() {
        this.reset();
    },
    methods: {
        reset() {
            this.form = formFor(this.fields, this.$root.user);
            this.errors = {};
        },
        async save() {
            this.saving = true;
            this.errors = {};
            try {
                // Same endpoint and validation (UserRequest) as the Users page: one source of rules.
                this.$root.user = await api.users.update(this.$root.user.id, this.form);
                this.reset();
                this.notification.success({ title: 'Saved', message: 'Your profile was updated.', duration: 2500 });
            } catch (e) {
                const errors = validationErrors(e);
                if (errors) {
                    this.errors = errors;
                } else {
                    this.notification.danger({ title: 'Error', message: errorMessage(e), duration: 4000 });
                }
            } finally {
                this.saving = false;
            }
        },
    },
};
</script>

<style scoped>
.profile-head {
    gap: 16px;
    margin-bottom: 20px;
}

.profile-head h3 {
    margin: 0 0 4px;
}

.actions {
    display: flex;
    gap: 8px;
    margin-top: 20px;
}
</style>
