<?php

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
|
| Single source for every menu in the UI. Items reference *route names*
| (resolved to URLs by App\Support\FrontendContext) and *translation keys*,
| so neither URLs nor labels are hardcoded in JavaScript.
|
| main:     minibar entries. An entry with "groups" opens the sidebar;
|           an entry with "route" navigates directly.
| bottom:   minibar entries pinned to the bottom.
| settings: tabs of the settings top bar.
| admin:    areas of the admin settings panel.
|
| "children" lists extra route names that mark an entry active (e.g. a detail page).
|
*/

return [
    'main' => [
        ['label' => 'label.dashboard', 'icon' => 'tachometer-alt', 'route' => 'dashboard'],
        [
            'label' => 'label.organization',
            'icon' => 'sitemap',
            'groups' => [
                [
                    'title' => 'label.organization',
                    'items' => [
                        ['label' => 'label.users', 'icon' => 'users', 'route' => 'users.index', 'children' => ['users.show']],
                        ['label' => 'label.departments', 'icon' => 'building', 'route' => 'departments.index'],
                        ['label' => 'label.positions', 'icon' => 'id-badge', 'route' => 'positions.index'],
                    ],
                ],
            ],
        ],
        ['label' => 'label.spaces', 'icon' => 'book', 'route' => 'spaces.index', 'children' => ['spaces.show', 'pages.show']],
        ['label' => 'label.projects', 'icon' => 'tasks', 'route' => 'projects.index', 'children' => ['projects.show', 'issues.show']],
        ['label' => 'label.components', 'icon' => 'th-large', 'route' => 'components'],
    ],

    'bottom' => [
        ['label' => 'label.admin_settings', 'icon' => 'sliders-h', 'route' => 'admin.statuses', 'children' => ['admin.priorities', 'admin.projects', 'admin.spaces']],
        ['label' => 'label.settings', 'icon' => 'cog', 'route' => 'settings.profile'],
    ],

    /*
    | Admin settings areas (the "Switch settings" select). "records" names a lookups list
    | (/api/lookups) whose entries are listed under the area's links, e.g. every project.
    */
    'admin' => [
        [
            'label' => 'label.work_items',
            'icon' => 'tasks',
            'records' => 'projects',
            'items' => [
                ['label' => 'label.statuses', 'icon' => 'stream', 'route' => 'admin.statuses'],
                ['label' => 'label.priorities', 'icon' => 'sort-amount-up', 'route' => 'admin.priorities'],
                ['label' => 'label.projects', 'icon' => 'tasks', 'route' => 'admin.projects'],
            ],
        ],
        [
            'label' => 'label.knowledge_base',
            'icon' => 'book',
            'records' => 'spaces',
            'items' => [
                ['label' => 'label.spaces', 'icon' => 'book', 'route' => 'admin.spaces'],
            ],
        ],
    ],

    'settings' => [
        ['label' => 'label.profile', 'route' => 'settings.profile'],
        ['label' => 'label.security', 'route' => 'settings.security'],
        ['label' => 'label.recent_devices', 'route' => 'settings.devices'],
    ],
];
