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
/** @typedef {{ value: any, label: string, appearance?: Appearance, department_id?: number }} Option */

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
 * @typedef {object} Lookups  App\Http\Controllers\LookupController
 * @property {Option[]} appearances
 * @property {Option[]} departments
 * @property {Option[]} levels
 * @property {Option[]} positions
 * @property {Option[]} genders
 * @property {Option[]} countries
 * @property {Option[]} statuses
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
    /** @returns {Promise<{ users_total: number, cards: { key: string, label: string, value: number, icon: string, appearance: Appearance }[], departments: Department[], recent: User[] }>} */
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
