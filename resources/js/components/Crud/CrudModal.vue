<template>
  <Modal
    :heading="heading"
    :actions="[submitLabel, 'Cancel']"
    :pending="saving"
    :width="width"
    @submit="submit"
    @cancel="$emit('close')"
  >
    <template #content>
      <CrudForm :fields="visibleFields" :form="form" :errors="errors" :appearances="appearances" :source="value"/>
    </template>
  </Modal>
</template>

<script>
import { errorMessage } from '../../utils/format';
import CrudForm, { formFor, validationErrors } from './CrudForm.vue';

/**
 * Schema-driven create/edit dialog (AtlasKit Modal + CrudForm). One component serves every entity.
 * save(form, row) must return a Promise (usually an api.* call); 422 errors are shown per field.
 */
export default {
    name: 'CrudModal',
    components: { CrudForm },
    props: {
        entity: { type: String, required: true },          // e.g. "department"
        fields: { type: Array, required: true },            // see CrudForm
        value: { type: Object, default: null },             // row being edited; null = create
        defaults: { type: Object, default: () => ({}) },
        save: { type: Function, required: true },
        appearances: { type: Array, default: () => [] },
        width: { type: String, default: '560px' },
    },
    data() {
        return {
            form: formFor(this.fields, this.value, this.defaults),
            errors: {},
            saving: false,
        };
    },
    computed: {
        isEdit() {
            return !!(this.value && this.value.id);
        },
        heading() {
            return this.isEdit ? `Edit ${this.entity}` : `New ${this.entity}`;
        },
        submitLabel() {
            return this.isEdit ? 'Save' : 'Create';
        },
        visibleFields() {
            return this.fields.filter(f => !(f.createOnly && this.isEdit));
        },
    },
    methods: {
        async submit() {
            this.saving = true;
            this.errors = {};
            try {
                const saved = await this.save(this.form, this.value);
                this.$emit('saved', saved);
                this.$emit('close');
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
