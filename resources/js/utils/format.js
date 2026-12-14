// @ts-check
/** Display helpers. Pure functions only: no data lives here. */

/**
 * ISO date/time -> localized date ("Dec 14, 2026"); empty for null.
 * @param {string|null|undefined} value
 */
export function formatDate(value) {
    if (!value) return '';
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? value
        : date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

/**
 * ISO date/time -> localized date and time ("Dec 14, 2026, 9:30 AM"); empty for null.
 * @param {string|null|undefined} value
 */
export function formatDateTime(value) {
    if (!value) return '';
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? value
        : date.toLocaleString(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
}

/**
 * Relative time, e.g. "3 days ago".
 * @param {string|null|undefined} value
 */
export function timeAgo(value) {
    if (!value) return 'never';
    const seconds = Math.round((new Date(value).getTime() - Date.now()) / 1000);
    /** @type {[Intl.RelativeTimeFormatUnit, number][]} */
    const units = [['year', 31536000], ['month', 2592000], ['day', 86400], ['hour', 3600], ['minute', 60]];
    const rtf = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });
    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) return rtf.format(Math.round(seconds / size), unit);
    }
    return 'just now';
}

/**
 * Readable message from an axios error (Laravel validation errors included).
 * @param {any} error
 */
export function errorMessage(error) {
    const data = error?.response?.data;
    if (data?.errors) return Object.values(data.errors).flat().join(' ');
    return data?.message || error?.message || 'Request failed';
}

/**
 * Label of the option whose value matches, e.g. optionLabel(lookups.genders, 'Male').
 * @param {{ value: any, label: string }[]} options
 * @param {any} value
 */
export function optionLabel(options, value) {
    const option = options.find(o => String(o.value) === String(value));
    return option ? option.label : '';
}
