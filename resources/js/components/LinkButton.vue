<template>
  <va-button v-bind="$attrs" @click="go"><slot/></va-button>
</template>

<script>
/** A vue-atlas button that navigates (VaButton renders a <button> and has no href). All other props pass through. */
export default {
    name: 'LinkButton',
    inheritAttrs: false,
    props: {
        href: { type: String, required: true },
    },
    methods: {
        go() {
            window.location.href = this.href;
        },
    },
};
</script>
