// @ts-check
/**
 * The only module that talks to the backend.
 *
 * URLs are never hardcoded: they come from Laravel's named routes, published in
 * window.App.routes by App\Support\FrontendContext. Entity shapes mirror the
 * App\Http\Resources\* classes. Add `// @ts-check` to a component's script to get
 * editor type-checking against these typedefs.
 */
import axios from './bootstrap';

/** @typedef {'default'|'primary'|'success'|'warning'|'danger'|'subtle'|'help'} Appearance  App\Enums\Appearance */
/** @typedef {{ value: any, label: string, appearance?: Appearance, department_id?: number, [extra: string]: any }} Option */

/**
 * @typedef {object} Department  App\Http\Resources\DepartmentResource
 * @property {number} id
 * @property {string} code
 * @property {string} name
 * @property {string|null} description
 * @property {Appearance} appearance
 * @property {boolean} is_active
 * @property {number} [users_count]
 * @property {number} [positions_count]
 * @property {string} updated_at
 */
/**
 * @typedef {object} Level  App\Http\Resources\LevelResource
 * @property {number} id
 * @property {string} name
 * @property {number} rank
 * @property {Appearance} appearance
 * @property {number} [positions_count]
 */
/**
 * @typedef {object} Position  App\Http\Resources\PositionResource
 * @property {number} id
 * @property {string} title
 * @property {number} department_id
 * @property {number|null} level_id
 * @property {Department} [department]
 * @property {Level|null} [level]
 * @property {number} [users_count]
 */
/**
 * @typedef {object} User  App\Http\Resources\UserResource
 * @property {number} id
 * @property {string} username
 * @property {string} first_name
 * @property {string} last_name
 * @property {string} name
 * @property {string} email
 * @property {string} avatar_url
 * @property {string|null} gender
 * @property {string|null} country
 * @property {string|null} address
 * @property {boolean} status
 * @property {number|null} department_id
 * @property {number|null} position_id
 * @property {Department|null} [department]
 * @property {Position|null} [position]
 * @property {string|null} last_accessed_at
 * @property {string} created_at
 */
/**
 * @typedef {object} Person  App\Http\Resources\PersonResource (author, assignee, commenter…)
 * @property {number} id
 * @property {string} name
 * @property {string} avatar_url
 * @property {string} url
 */
/**
 * @typedef {object} Comment  App\Http\Resources\CommentResource
 * @property {number} id
 * @property {string} body
 * @property {Person} user
 * @property {boolean} can_edit
 * @property {string} created_at
 * @property {string} updated_at
 */
/** @typedef {'page'|'issue'} CommentableType  AppServiceProvider::COMMENTABLE */
/**
 * @typedef {object} Space  App\Http\Resources\SpaceResource
 * @property {number} id
 * @property {string} key
 * @property {string} name
 * @property {string|null} description
 * @property {Appearance} appearance
 * @property {number} [pages_count]
 * @property {string} url
 */
/** @typedef {{ id: number, title: string, url: string, children: PageNode[] }} PageNode  Space::tree() */
/**
 * @typedef {object} Page  App\Http\Resources\PageResource
 * @property {number} id
 * @property {number} space_id
 * @property {number|null} parent_id
 * @property {string} title
 * @property {string|null} body  Markdown
 * @property {number} position
 * @property {Person|null} author
 * @property {Person|null} editor
 * @property {number} likes_count
 * @property {boolean} liked
 * @property {Comment[]} comments
 * @property {string} url
 * @property {string} created_at
 * @property {string} updated_at
 */
/**
 * @typedef {object} Project  App\Http\Resources\ProjectResource
 * @property {number} id
 * @property {string} key
 * @property {string} name
 * @property {string|null} description
 * @property {Appearance} appearance
 * @property {number|null} lead_id
 * @property {Person|null} [lead]
 * @property {number} [issues_count]
 * @property {number} [open_issues_count]
 * @property {string} url
 */
/**
 * @typedef {object} IssueStatus  App\Http\Resources\IssueStatusResource
 * @property {number} id
 * @property {string} name
 * @property {number} position
 * @property {Appearance} appearance
 * @property {boolean} is_done
 * @property {number} [issues_count]
 */
/**
 * @typedef {object} IssuePriority  App\Http\Resources\IssuePriorityResource
 * @property {number} id
 * @property {string} name
 * @property {number} rank
 * @property {string} icon   Font Awesome name
 * @property {string} color  #rrggbb
 * @property {number} [issues_count]
 */
/**
 * @typedef {object} Issue  App\Http\Resources\IssueResource
 * @property {number} id
 * @property {string} key  e.g. "PF-8"
 * @property {number} number
 * @property {number} project_id
 * @property {Project} [project]
 * @property {string} title
 * @property {string|null} description  Markdown
 * @property {number} status_id
 * @property {IssueStatus} [status]
 * @property {number|null} priority_id
 * @property {IssuePriority|null} [priority]
 * @property {number|null} assignee_id
 * @property {Person|null} [assignee]
 * @property {number|null} reporter_id
 * @property {Person|null} [reporter]
 * @property {string[]} labels
 * @property {string|null} due_date  Y-m-d
 * @property {number|null} estimate
 * @property {number} [watchers_count]
 * @property {boolean} [watching]
 * @property {number} [comments_count]
 * @property {Comment[]} [comments]
 * @property {string} url
 * @property {string} created_at
 * @property {string} updated_at
 */
/**
 * @typedef {object} IssueQuery  IssueController@index
 * @property {number} project_id
 * @property {number[]} [status_id]
 * @property {number[]} [priority_id]
 * @property {(number|'me')[]} [assignee_id]
 * @property {string} [label]
 * @property {string} [search]
 * @property {boolean} [open]
 */
/**
 * @typedef {object} Lookups  App\Http\Controllers\LookupController
 * @property {Option[]} appearances
 * @property {Option[]} departments
 * @property {Option[]} levels
 * @property {Option[]} positions
 * @property {Option[]} genders
 * @property {Option[]} countries
 * @property {Option[]} statuses
 * @property {(Option & { key: string, url: string })[]} spaces
 * @property {(Option & { key: string, url: string })[]} projects
 * @property {(Option & { is_done: boolean })[]} issue_statuses
 * @property {(Option & { icon: string, color: string })[]} issue_priorities
 * @property {Option[]} labels
 */
/**
 * @typedef {object} TableQuery  Query sent by DataTable in server mode
 * @property {number} page
 * @property {number} per_page
 * @property {string} [search]
 * @property {Record<string, any>} filters
 * @property {{ field: string, order: 'asc'|'desc' }[]} sort
 */
/** @typedef {{ data: any[], total: number }} TablePage */

const context = /** @type {{ routes: Record<string, string> }} */ (/** @type {any} */ (window).App) || { routes: {} };

/**
 * Build a URL from a Laravel route name, e.g. route('api.users.update', { user: 5 }) -> "/api/users/5".
 * Throws on unknown names so typos fail loudly instead of hitting the wrong URL.
 *
 * @param {string} name
 * @param {Record<string, string|number>} [params]
 * @returns {string}
 */
export function route(name, params = {}) {
    const uri = context.routes[name];
    if (uri === undefined) {
        throw new Error(`Unknown route "${name}". Is it named in routes/web.php?`);
    }
    const path = uri.replace(/\{(\w+)\??\}/g, (_, key) => {
        if (params[key] === undefined) throw new Error(`Missing parameter "${key}" for route "${name}".`);
        return encodeURIComponent(String(params[key]));
    });
    return `/${path}`.replace(/\/+/g, '/');
}

/**
 * CRUD client for a Laravel apiResource registered as "api.<name>".
 *
 * @template T
 * @param {string} name   resource name, e.g. "departments"
 * @param {string} param  route parameter, e.g. "department"
 */
function resource(name, param) {
    return {
        /** @returns {Promise<T[]>} */
        list: async params => (await axios.get(route(`api.${name}.index`), { params })).data,
        /** @param {Partial<T>} data @returns {Promise<T>} */
        create: async data => (await axios.post(route(`api.${name}.store`), data)).data,
        /** @param {number} id @param {Partial<T>} data @returns {Promise<T>} */
        update: async (id, data) => (await axios.patch(route(`api.${name}.update`, { [param]: id }), data)).data,
        /** @param {number} id @returns {Promise<void>} */
        remove: async (id) => { await axios.delete(route(`api.${name}.destroy`, { [param]: id })); },
    };
}

export const api = {
    /** @type {ReturnType<typeof resource<Department>>} */
    departments: resource('departments', 'department'),
    /** @type {ReturnType<typeof resource<Level>>} */
    levels: resource('levels', 'level'),
    /** @type {ReturnType<typeof resource<Position>>} */
    positions: resource('positions', 'position'),
    users: {
        /** @type {ReturnType<typeof resource<User>>} */
        ...resource('users', 'user'),
        /**
         * Server-side page for DataTable (Laravel paginator + JsonResource).
         * @param {TableQuery} query
         * @returns {Promise<TablePage>}
         */
        async page(query) {
            const { data } = await axios.get(route('api.users.index'), { params: query });
            return { data: data.data, total: data.meta.total };
        },
        /** @param {number[]} ids @returns {Promise<{ deleted: number }>} */
        async removeMany(ids) {
            return (await axios.delete(route('api.users.destroy-many'), { data: { ids } })).data;
        },
    },
    /** @returns {Promise<Lookups>} */
    lookups: async () => (await axios.get(route('api.lookups'))).data,
    spaces: {
        /** @type {ReturnType<typeof resource<Space>>} */
        ...resource('spaces', 'space'),
        /** @param {string} key @returns {Promise<PageNode[]>} */
        tree: async key => (await axios.get(route('api.spaces.tree', { space: key }))).data,
    },
    pages: {
        /** @param {Partial<Page>} data @returns {Promise<Page>} */
        create: async data => (await axios.post(route('api.pages.store'), data)).data,
        /** @param {number} id @param {Partial<Page>} data @returns {Promise<Page>} */
        update: async (id, data) => (await axios.patch(route('api.pages.update', { page: id }), data)).data,
        /** Deletes the page and its subtree. @param {number} id @returns {Promise<{ redirect: string }>} */
        remove: async id => (await axios.delete(route('api.pages.destroy', { page: id }))).data,
        /** @param {number} id @returns {Promise<{ liked: boolean, likes_count: number }>} */
        like: async id => (await axios.post(route('api.pages.like', { page: id }))).data,
        /** @param {number} id @returns {Promise<{ liked: boolean, likes_count: number }>} */
        unlike: async id => (await axios.delete(route('api.pages.unlike', { page: id }))).data,
    },
    /** @type {ReturnType<typeof resource<Project>>} */
    projects: resource('projects', 'project'),
    issues: {
        /** @param {IssueQuery} query @returns {Promise<Issue[]>} */
        list: async query => (await axios.get(route('api.issues.index'), { params: query })).data,
        /** @param {Partial<Issue>} data @returns {Promise<Issue>} */
        create: async data => (await axios.post(route('api.issues.store'), data)).data,
        /** Partial update: send only the fields that changed. @param {number} id @param {Partial<Issue>} data @returns {Promise<Issue>} */
        update: async (id, data) => (await axios.patch(route('api.issues.update', { issue: id }), data)).data,
        /** @param {number} id @returns {Promise<{ redirect: string }>} */
        remove: async id => (await axios.delete(route('api.issues.destroy', { issue: id }))).data,
        /** @param {number} id @returns {Promise<Issue>} */
        watch: async id => (await axios.post(route('api.issues.watch', { issue: id }))).data,
        /** @param {number} id @returns {Promise<Issue>} */
        unwatch: async id => (await axios.delete(route('api.issues.unwatch', { issue: id }))).data,
    },
    /** @type {ReturnType<typeof resource<IssueStatus>>} */
    issueStatuses: resource('issue-statuses', 'status'),
    /** @type {ReturnType<typeof resource<IssuePriority>>} */
    issuePriorities: resource('issue-priorities', 'priority'),
    comments: {
        /** @param {{ commentable_type: CommentableType, commentable_id: number, body: string }} data @returns {Promise<Comment>} */
        create: async data => (await axios.post(route('api.comments.store'), data)).data,
        /** @param {number} id @param {{ body: string }} data @returns {Promise<Comment>} */
        update: async (id, data) => (await axios.patch(route('api.comments.update', { comment: id }), data)).data,
        /** @param {number} id @returns {Promise<void>} */
        remove: async id => { await axios.delete(route('api.comments.destroy', { comment: id })); },
    },    /** @returns {Promise<{ users_total: number, cards: { key: string, label: string, value: number, icon: string, appearance: Appearance }[], departments: Department[], recent: User[] }>} */
    dashboard: async () => (await axios.get(route('api.dashboard'))).data,
    account: {
        /** @param {{ current_password: string, password: string, password_confirmation: string }} data */
        updatePassword: async (data) => { await axios.put(route('api.account.password'), data); },
        /** @returns {Promise<{ id: string, ip_address: string|null, browser: string, platform: string, last_activity: string, is_current: boolean }[]>} */
        sessions: async () => (await axios.get(route('api.account.sessions.index'))).data,
        /** @param {string} id */
        removeSession: async (id) => { await axios.delete(route('api.account.sessions.destroy', { session: id })); },
        removeOtherSessions: async () => { await axios.delete(route('api.account.sessions.destroy-others')); },
    },
    auth: {
        /** @param {{ username: string, password: string, remember: boolean }} credentials @returns {Promise<{ redirect: string }>} */
        login: async credentials => (await axios.post(route('login'), credentials)).data,
    },
};

export default api;
