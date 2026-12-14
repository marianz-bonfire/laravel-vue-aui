<template>
  <div
    class="blanket"
    :style="{zIndex}"
  >
    <slot/>
  </div>
</template>

<script>
    export default {
        name: 'Blanket',
        props: {
            zIndex: {
                type: Number,
                default: 999
            }
        }
    };
</script>

<style scoped>

.blanket {
    right: 0;
    top: 0;
    bottom: 0;
    left: 0;
    opacity: 1;
    position: fixed;
    /* The whole dialog scrolls inside the blanket (rather than its body scrolling
       inside the dialog), so select/dropdown menus are never clipped by the dialog. */
    overflow-y: auto;
    box-sizing: border-box;
    padding: 60px 0;
    background: rgba(9, 30, 66, 0.54);
    transition: opacity 220ms ease 0s;
}
</style>
