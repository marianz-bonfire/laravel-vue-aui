# laravel-vue-aui

A starter project for **Laravel 13 + Vue 2.7 + Atlassian UI** ([vue-atlas](https://github.com/vue-atlas/vue-atlas) and a vendored copy of AtlasKit for Vue).
It ships a working sample app: dashboard, users, departments, positions and levels with full CRUD, account settings, and a component gallery that exercises every UI component against live data.

| Stack | Version |
| --- | --- |
| PHP | 8.3+ (developed on 8.5) |
| Laravel | 13 |
| Vue | 2.7 (vue-atlas and AtlasKit are Vue 2 libraries) |
| Build | Vite 7 + `laravel-vite-plugin` + `@vitejs/plugin-vue2` |
| Database | SQLite by default (any Laravel driver works) |

## Getting started

```bash
composer install
cp .env.example .env            # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed      # creates database/database.sqlite if missing
npm install
npm run build                   # or: npm run dev (hot reload)
php artisan serve
```

Open http://127.0.0.1:8000 and sign in with **admin / password**. The login page shows these credentials when `APP_DEMO=true`. You can change them with `DEMO_USERNAME`, `DEMO_EMAIL` and `DEMO_PASSWORD` before seeding.

`composer dev` runs the server, queue, logs and Vite together. It uses `php artisan pail`, which does not run on Windows, so on Windows start `php artisan serve` and `npm run dev` separately.

Other commands:

| Command | What it does |
| --- | --- |
| `php artisan test` | Feature tests: auth, every page, the JSON API, account endpoints |
| `npm run lang` (`php artisan lang:js`) | Exports `lang/*/*.php` to `resources/js/vue-i18n-locales.generated.js` for vue-i18n |

## How it is put together

The front end has no hardcoded URLs, menus, option lists or entity shapes. The backend provides all of them.

| Concern | Single source | Reaches Vue through |
| --- | --- | --- |
| URLs | Named routes in `routes/web.php` | `window.App.routes` → `route('api.users.update', { user: 5 })` in `resources/js/api.js` (throws on unknown names or missing parameters) |
| Menus (minibar, sidebar, settings tabs, admin settings areas, quick nav) | `config/navigation.php` (route names + translation keys) | `window.App.navigation`, resolved with labels, URLs and an `active` flag by `App\Support\FrontendContext` |
| App name, version, signed-in user | `config/app.php`, `UserResource` | `window.App` |
| Select options (departments, positions, levels, genders, countries, statuses, appearances, spaces, projects, issue statuses and priorities, labels) | The database and `App\Enums\Appearance` | `GET /api/lookups` → shared reactive store `resources/js/stores/lookups.js` |
| Entity shapes | `app/Http/Resources/*` | JSDoc typedefs in `resources/js/api.js` (add `// @ts-check` for editor type checking) |
| Validation | `app/Http/Requests/*` | 422 responses shown per field by `CrudForm` |
| Labels | `lang/en/*.php` | vue-i18n (`$t('label.users')`) |

Departments, positions, levels, spaces, projects, issue statuses and issue priorities are database tables with full CRUD, not enums, so you can add new ones from the UI. Only the visual `Appearance` (lozenge/button color) is an enum, because it has to match the component library's variants.

### Front-end building blocks

* `resources/js/api.js`: the only module that talks to the backend.
* `components/DataTable`: client or server-side table with search, per-column filters, multi-sort, paging, selection and column toggle. It replaces the old VueBootstrap4Table.
* `components/Crud/CrudForm.vue` + `CrudModal.vue`: schema-driven forms. The same user schema (`views/Users/fields.js`) drives the Users create/edit modal, the user detail page and the Profile settings page.
* `mixins/crud.js`: shared create/edit/delete flow (confirm dialog, notifications, refreshing lookups).
* `components/Page/AppPage.vue`, `components/LinkButton.vue`: page shell with breadcrumbs, and a navigating vue-atlas button.
* `components/Page/AppCard.vue`: the one card style (border, header, padding variants).
* `components/Page/SidePanelLayout.vue`: product layout with a side panel (context header, navigation, footer) next to the content; used by the docs, project, issue and admin settings pages.
* `components/Comments/CommentThread.vue`: comments for any commentable entity (pages and issues share one `comments` table and one endpoint).
* `components/Markdown`: a safe Markdown renderer (escapes first; code blocks with line numbers, tables, lists) and an editor with preview.
* `views/entities.js`: form and table schema for spaces, projects, statuses and priorities, shared by the browse pages, admin settings and dialogs.

### Pages

| Page | Shows |
| --- | --- |
| Dashboard | KPI cards described by the API, people per department, recently active users (AtlasKit Table) |
| Users | Server-side DataTable (search, filters, multi-sort, bulk delete), create/edit modal, inline status toggle |
| User detail | Profile, job, raw JSON tabs; edit, delete, activate |
| Departments | Client-side DataTable with CRUD |
| Positions | AtlasKit Table (sort, sticky header, infinite scroll) with CRUD, plus Levels CRUD |
| Components | Every vue-atlas and AtlasKit component fed by the API, with a Spotlight tour |
| Settings | Profile (self-edit), Security (password change, signs out other sessions), Recent devices (list and revoke sessions) |
| Spaces / docs | Knowledge base: page tree, Markdown pages with code blocks, edit, child pages, move, delete, likes and comments |
| Projects / issues | Issue list with quick views (open, mine, by status) and filters; issue view with inline-editable status, assignee, priority, labels, due date and estimate, watchers and comments |
| Admin settings | Switchable settings areas with CRUD for statuses, priorities, projects and spaces, record shortcuts and an Invite people dialog |

## Upgrade notes (from Laravel 5.8 / Vue 2.6 / Laravel Mix)

* Rebuilt on the Laravel 13 skeleton: `bootstrap/app.php` routing, PHP attribute models (`#[Fillable]`, `#[Hidden]`, `#[Appends]`), SQLite, database sessions.
* Laravel Mix replaced by Vite. `martinlindhe/laravel-vue-i18n-generator` replaced by the built-in `lang:js` command.
* Fixes to the vendored AtlasKit components:
  * Table: rewritten. Fixes key collisions, `fr` column widths and the infinite-scroll observer leak. Adds keyboard sorting and `aria-sort`, `row-click`, and empty and busy states.
  * Popper: tolerates a missing target on first render.
  * Spotlight hints: fixed an inverted destroy guard.
  * TreeSelect: the menu no longer stays open.
  * Tree: labels were blank.
  * RichTextEditor: registers the marks required by `@atlaskit/adf-schema` 12.
  * Checkbox, Toggle and LockSwitch: unique ids.
  * Icons: `::v-deep` selectors.
  * Tooltip: registered as a directive.
  * The page-top progress bar class is exported as `TopProgress` instead of being registered as a component.
* Removed: the unused bootstrap table, mock settings pages (tokens, two-step verification, connected apps, preferences, email), demo menus, the 290 KB static user list and unused images.

## Screenshots

| Dashboard | Users |
| :---: | :---: |
| ![Dashboard](public/images/screenshots/dashboard.png) | ![Users](public/images/screenshots/users-create-modal.png) |
| **Positions** | **User detail** |
| ![Positions](public/images/screenshots/positions.png) | ![User detail](public/images/screenshots/user-detail.png) |
| **Component gallery** | **Recent devices** |
| ![Components](public/images/screenshots/gallery-0.png) | ![Recent devices](public/images/screenshots/settings-devices.png) |
| **Docs page** | **Issue view** |
| ![Docs page](public/images/screenshots/docs-page.png) | ![Issue view](public/images/screenshots/issue.png) |
| **Project issues** | **Admin settings** |
| ![Project issues](public/images/screenshots/project-issues.png) | ![Admin settings](public/images/screenshots/admin-priorities.png) |
