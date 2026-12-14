<template>
  <span
    class="entity-tile"
    :style="{ width: `${size}px`, height: `${size}px`, fontSize: `${Math.round(size * 0.42)}px`, background: color }"
    aria-hidden="true"
  >{{ initials }}</span>
</template>

<script>
import { appearanceColor } from '../../utils/appearance';

/** Square avatar for a space or project: initials on the colour of its appearance. */
export default {
    name: 'EntityTile',
    props: {
        name: { type: String, required: true },
        appearance: { type: String, default: 'default' },
        size: { type: Number, default: 32 },
    },
    computed: {
        color() {
            return appearanceColor(this.appearance);
        },
        initials() {
            return this.name.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('');
        },
    },
};
</script>

<style scoped>
.entity-tile {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    color: #fff;
    font-weight: 600;
    letter-spacing: 0.02em;
    line-height: 1;
}
</style>
