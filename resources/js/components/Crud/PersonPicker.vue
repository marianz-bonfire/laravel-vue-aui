<template>
  <UserPicker
    :value="selected"
    :get-users="search"
    :mapper="toPicker"
    :placeholder="placeholder"
    @input="pick"
  />
</template>

<script>
import api from '../../api';

/** A Person (PersonResource or UserResource) as a UserPicker option. */
const toOption = person => (person ? { key: person.id, name: person.name, avatar: person.avatar_url } : undefined);

/**
 * Searchable user picker bound to a user id: v-model is the id, `person` the current user for display.
 * Searches /api/users (same endpoint as the Users table).
 */
export default {
    name: 'PersonPicker',
    props: {
        value: { type: Number, default: null },
        person: { type: Object, default: null },
        placeholder: { type: String, default: 'Search people…' },
    },
    data() {
        return { selected: toOption(this.person) };
    },
    watch: {
        person(person) {
            this.selected = toOption(person);
        },
        value(id) {
            if (id === null) this.selected = undefined;
        },
    },
    methods: {
        search(query) {
            return api.users.page({ page: 1, per_page: 10, search: query, filters: {}, sort: [] });
        },
        toPicker(users) {
            return users.map(toOption);
        },
        pick(option) {
            this.selected = option || undefined;
            this.$emit('input', option ? option.key : null);
            this.$emit('pick', option ? { id: option.key, name: option.name, avatar_url: option.avatar } : null);
        },
    },
};
</script>
