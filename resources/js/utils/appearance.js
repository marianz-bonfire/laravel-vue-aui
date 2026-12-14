// @ts-check
/**
 * Solid colour of each appearance (App\Enums\Appearance), matching the bold vue-atlas lozenges.
 * Used where an appearance is shown as a colour rather than a lozenge (tiles, dots).
 *
 * @type {Record<import('../api').Appearance, string>}
 */
export const APPEARANCE_COLORS = {
    default: '#6b778c',
    primary: '#0052cc',
    success: '#00875a',
    warning: '#ff991f',
    danger: '#de350b',
    subtle: '#c1c7d0',
    help: '#5243aa',
};

/** @param {string|null|undefined} appearance */
export function appearanceColor(appearance) {
    return APPEARANCE_COLORS[/** @type {import('../api').Appearance} */ (appearance)] || APPEARANCE_COLORS.default;
}
