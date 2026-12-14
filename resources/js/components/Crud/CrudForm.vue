<template>
  <div class="crud-form">
    <FieldGroup
      v-for="field in fields"
      :key="field.key"
      :label="field.label + (field.required ? ' *' : '')"
      :errors="errors[field.key] || []"
      :class="{ 'crud-wide': field.wide }"
    >
      <MarkdownEditor
        v-if="field.type === 'markdown'"
        v-model="form[field.key]"
        :rows="field.rows || 6"
        :label="field.label"
        :placeholder="field.placeholder"
        :invalid="!!errors[field.key]"
      />
      <PersonPicker
        v-else-if="field.type === 'person'"
        v-model="form[field.key]"
        :person="field.person ? field.person(source) : null"
        :placeholder="field.placeholder || 'Search people…'"
      />
      <TextArea
        v-else-if="field.type === 'textarea'"
        v-model="form[field.key]"
        :placeholder="field.placeholder"
        :is-invalid="!!errors[field.key]"
      />
      <va-select
        v-else-if="field.type === 'select' || field.type === 'appearance'"
        v-model="form[field.key]"
        :options="optionsFor(field)"
        :placeholder="field.placeholder || 'Select…'"
        :search="optionsFor(field).length > 8"
        no-uncheck
      >
        <template v-if="field.type === 'appearance'" #item="{ item }">
          <va-lozenge v-if="item" :type="item.value">{{ item.label }}</va-lozenge>
        </template>
      </va-select>
      <label v-else-if="field.type === 'toggle'" class="inline">
        <Toggle v-model="form[field.key]"/> {{ form[field.key] ? (field.on || 'Yes') : (field.off || 'No') }}
      </label>
      <TextField v-else :is-invalid="!!errors[field.key]">
        <input
          v-model="form[field.key]"
          :type="field.type || 'text'"
          :placeholder="field.placeholder"
          :autocomplete="field.type === 'password' ? 'new-password' : 'off'"
          :aria-label="field.label"
        >
      </TextField>
    </FieldGroup>
  </div>
</template>

<script>
import MarkdownEditor from '../Markdown/MarkdownEditor.vue';
import PersonPicker from './PersonPicker.vue';

/**
 * Renders a field schema as an AtlasKit form grid. Used by CrudModal and by inline forms (settings).
 *
 * fields: [{
 *   key, label, type?: 'text'|'email'|'password'|'number'|'date'|'color'|'textarea'|'markdown'|'select'|'appearance'|'toggle'|'person',
 *   options?: Option[] | ((form) => Option[]),   // select options, usually from the lookups store
 *   required?, placeholder?, wide?, createOnly?, on?/off? (toggle labels), rows? (markdown),
 *   person?: (source) => Person|null   // person: the current user shown before searching
 * }]
 * `form` is the caller's reactive object; inputs write into it directly.
 */
export default {
    name: 'CrudForm',
    components: { MarkdownEditor, PersonPicker },
    props: {
        source: { type: Object, default: null },
        fields: { type: Array, required: true },
        form: { type: Object, required: true },
        errors: { type: Object, default: () => ({}) },
        appearances: { type: Array, default: () => [] },
    },
    methods: {
        optionsFor(field) {
            if (field.type === 'appearance') return this.appearances;
            return typeof field.options === 'function' ? field.options(this.form) : (field.options || []);
        },
    },
};

/**
 * Initial form state for a schema: every key present (so it is reactive), filled from `source`, then `defaults`.
 * @param {{ key: string, type?: string }[]} fields
 * @param {Record<string, any>|null} source
 * @param {Record<string, any>} [defaults]
 */
export function formFor(fields, source, defaults = {}) {
    return Object.fromEntries(fields.map(f => [
        f.key,
        (source && source[f.key] !== undefined && source[f.key] !== null)
            ? source[f.key]
            : (defaults[f.key] ?? (f.type === 'toggle' ? false : null)),
    ]));
}

/**
 * Laravel 422 response -> { field: [messages] }, or null for any other error.
 * @param {any} error
 */
export function validationErrors(error) {
    return (error && error.response && error.response.status === 422 && error.response.data.errors) || null;
}
</script>

<style scoped>
.crud-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px 16px;
}

.crud-wide {
    grid-column: 1 / -1;
}
</style>
