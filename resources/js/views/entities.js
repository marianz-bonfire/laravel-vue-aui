// @ts-check
import api from '../api';

/**
 * Form schema (CrudForm) and table columns (DataTable) for the workspace entities.
 * One definition per entity, used by the browse pages, the admin settings tables and every dialog,
 * so labels, required fields and defaults never drift apart. Validation itself lives in the
 * matching App\Http\Requests\* class.
 *
 * @typedef {import('../api').Lookups} Lookups
 * @typedef {object} EntityConfig
 * @property {string} entity                        singular, for dialog titles ("New space")
 * @property {any} client                           api.* client with create/update/remove
 * @property {(row: any) => string} title           how a row is named in messages
 * @property {string} description                   shown under the admin section title
 * @property {(lookups: Lookups) => object[]} fields
 * @property {object[]} columns
 * @property {(rows: any[]) => Record<string, any>} defaults
 * @property {(row: any) => string} deleteDetail    consequence shown in the delete confirmation
 * @property {{ field: string, order: 'asc'|'desc' }[]} sort
 */

/** @param {any[]} rows @param {string} field */
const nextOrder = (rows, field) => rows.reduce((max, row) => Math.max(max, row[field] || 0), 0) + 10;

const KEY_HELP = '2–10 upper-case letters or digits, used in URLs';

/** @type {Record<'spaces'|'projects'|'statuses'|'priorities', EntityConfig>} */
export const entities = {
    spaces: {
        entity: 'space',
        client: api.spaces,
        title: s => s.name,
        description: 'Knowledge-base spaces. Each space holds a tree of pages; a new space starts with an Overview page.',
        fields: () => [
            { key: 'name', label: 'Name', required: true },
            { key: 'key', label: 'Key', required: true, placeholder: KEY_HELP },
            { key: 'appearance', label: 'Colour', type: 'appearance', required: true },
            { key: 'description', label: 'Description', type: 'textarea', wide: true },
        ],
        columns: [
            { field: 'name', label: 'Space', sortable: true },
            { field: 'key', label: 'Key', sortable: true, width: '100px' },
            { field: 'description', label: 'Description' },
            { field: 'pages_count', label: 'Pages', sortable: true, align: 'right', width: '90px' },
            { field: 'actions', label: '', align: 'right', width: '170px' },
        ],
        defaults: () => ({ appearance: 'primary' }),
        deleteDetail: s => `Its ${s.pages_count} page(s), with their comments and likes, will be deleted.`,
        sort: [{ field: 'name', order: 'asc' }],
    },
    projects: {
        entity: 'project',
        client: api.projects,
        title: p => p.name,
        description: 'Issue-tracking projects. The key prefixes every issue number, e.g. PF-12.',
        fields: () => [
            { key: 'name', label: 'Name', required: true },
            { key: 'key', label: 'Key', required: true, placeholder: KEY_HELP },
            { key: 'appearance', label: 'Colour', type: 'appearance', required: true },
            { key: 'lead_id', label: 'Project lead', type: 'person', person: row => (row ? row.lead : null) },
            { key: 'description', label: 'Description', type: 'textarea', wide: true },
        ],
        columns: [
            { field: 'name', label: 'Project', sortable: true },
            { field: 'key', label: 'Key', sortable: true, width: '100px' },
            { field: 'lead', label: 'Lead' },
            { field: 'open_issues_count', label: 'Open', sortable: true, align: 'right', width: '80px' },
            { field: 'issues_count', label: 'Issues', sortable: true, align: 'right', width: '80px' },
            { field: 'actions', label: '', align: 'right', width: '170px' },
        ],
        defaults: () => ({ appearance: 'primary' }),
        deleteDetail: p => `Its ${p.issues_count} issue(s) and their comments will be deleted.`,
        sort: [{ field: 'name', order: 'asc' }],
    },
    statuses: {
        entity: 'status',
        client: api.issueStatuses,
        title: s => s.name,
        description: 'Workflow steps an issue moves through, in order. Resolved statuses count as done.',
        fields: () => [
            { key: 'name', label: 'Name', required: true },
            { key: 'position', label: 'Order', type: 'number', required: true },
            { key: 'appearance', label: 'Appearance', type: 'appearance', required: true },
            { key: 'is_done', label: 'Resolved', type: 'toggle', on: 'Resolved (done)', off: 'Open' },
        ],
        columns: [
            { field: 'position', label: 'Order', sortable: true, width: '90px' },
            { field: 'name', label: 'Status', sortable: true },
            { field: 'is_done', label: 'Category', sortable: true },
            { field: 'issues_count', label: 'Issues', sortable: true, align: 'right', width: '90px' },
            { field: 'actions', label: '', align: 'right', width: '170px' },
        ],
        defaults: rows => ({ appearance: 'default', is_done: false, position: nextOrder(rows, 'position') }),
        deleteDetail: () => 'Statuses still used by issues cannot be deleted.',
        sort: [{ field: 'position', order: 'asc' }],
    },
    priorities: {
        entity: 'priority',
        client: api.issuePriorities,
        title: p => p.name,
        description: 'How urgent an issue is. A higher rank sorts first; the icon is any Font Awesome name.',
        fields: () => [
            { key: 'name', label: 'Name', required: true },
            { key: 'rank', label: 'Rank (higher = more urgent)', type: 'number', required: true },
            { key: 'icon', label: 'Icon', required: true, placeholder: 'e.g. arrow-up' },
            { key: 'color', label: 'Colour', type: 'color', required: true },
        ],
        columns: [
            { field: 'rank', label: 'Rank', sortable: true, width: '90px' },
            { field: 'name', label: 'Priority', sortable: true },
            { field: 'color', label: 'Colour' },
            { field: 'issues_count', label: 'Issues', sortable: true, align: 'right', width: '90px' },
            { field: 'actions', label: '', align: 'right', width: '170px' },
        ],
        defaults: rows => ({ rank: nextOrder(rows, 'rank'), icon: 'arrow-up', color: '#0052cc' }),
        deleteDetail: p => `${p.issues_count} issue(s) will have no priority.`,
        sort: [{ field: 'rank', order: 'desc' }],
    },
};

/**
 * Issue form (create dialog). Options come from /api/lookups.
 * @param {Lookups} lookups
 */
export function issueFields(lookups) {
    return [
        { key: 'title', label: 'Summary', required: true, wide: true },
        { key: 'status_id', label: 'Status', type: 'select', options: lookups.issue_statuses },
        { key: 'priority_id', label: 'Priority', type: 'select', options: lookups.issue_priorities },
        { key: 'assignee_id', label: 'Assignee', type: 'person', person: row => (row ? row.assignee : null) },
        { key: 'due_date', label: 'Due date', type: 'date' },
        { key: 'estimate', label: 'Story points', type: 'number' },
        { key: 'description', label: 'Description', type: 'markdown', wide: true, rows: 6 },
    ];
}

/**
 * Page form (create dialog and "Move" dialog).
 * @param {{ value: number, label: string }[]} parents  treeOptions() of the space
 */
export function pageFields(parents) {
    return [
        { key: 'title', label: 'Title', required: true, wide: true },
        { key: 'parent_id', label: 'Parent page', type: 'select', options: [{ value: null, label: '(Top level)' }, ...parents], wide: true },
        { key: 'body', label: 'Content', type: 'markdown', wide: true, rows: 10 },
    ];
}

export default entities;
