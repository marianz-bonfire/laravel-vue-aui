<template>
  <div
    class="positioner"
    :style="{width: width}"
  >
    <slot/>
  </div>
</template>

<script>
    export default {
        name: 'PositionerAbsolute',
        props: {
            width: {
                type: String,
                default: '600px'
            }
        }
    };
</script>

<style scoped>
.positioner {
    display: flex;
    flex-direction: column;
    margin: 0 auto;
    max-width: calc(100% - 120px);
    position: relative;
    z-index: 510;
    opacity: 1;
    border-radius: 3px;
    pointer-events: none;
    transition: transform 500ms cubic-bezier(0.23, 1, 0.32, 1) 0s, opacity 300ms ease;
}
</style>
