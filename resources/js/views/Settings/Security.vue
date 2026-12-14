<template>
  <AppPage size="sm" :title="$t('label.security')" :crumbs="[{ label: $t('label.settings') }, { label: $t('label.security') }]">
    <AppCard
      class="section"
      title="Change your password"
      subtitle="You stay signed in on this device; every other session is signed out."
    >
      <CrudForm :fields="passwordFields" :form="form" :errors="errors"/>
      <div class="actions">
        <va-button type="primary" :loading="saving" @click="changePassword">{{ $t('label.save_changes') }}</va-button>
      </div>
    </AppCard>

    <AppCard
      class="section"
      :title="$t('label.recent_devices')"
      subtitle="Lost a device or noticed suspicious activity? Review where you are signed in and sign out remotely."
    >
      <LinkButton icon-before="external-link-alt" :href="route('settings.devices')">View and manage recent devices</LinkButton>
    </AppCard>
  </AppPage>
</template>

<script>
import api, { route } from '../../api';
import AppPage from '../../components/Page/AppPage.vue';
import CrudForm, { formFor, validationErrors } from '../../components/Crud/CrudForm.vue';
import { errorMessage } from '../../utils/format';

/** Mirrors the rules of AccountController@updatePassword. */
const PASSWORD_FIELDS = [
    { key: 'current_password', label: 'Current password', type: 'password', required: true, wide: true },
    { key: 'password', label: 'New password', type: 'password', required: true },
    { key: 'password_confirmation', label: 'Confirm new password', type: 'password', required: true },
];

export default {
    components: { AppPage, CrudForm },
    data() {
        return {
            passwordFields: PASSWORD_FIELDS,
            form: formFor(PASSWORD_FIELDS, null),
            errors: {},
            saving: false,
        };
    },
    methods: {
        route,
        async changePassword() {
            this.saving = true;
            this.errors = {};
            try {
                await api.account.updatePassword(this.form);
                this.form = formFor(PASSWORD_FIELDS, null);
                this.notification.success({ title: 'Password changed', message: 'Other sessions were signed out.', duration: 3000 });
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
.section {
    margin-bottom: 16px;
}

.actions {
    margin-top: 16px;
}
</style>
