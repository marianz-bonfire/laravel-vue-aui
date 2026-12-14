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
        ['label' => 'label.components', 'icon' => 'th-large', 'route' => 'components'],
    ],

    'bottom' => [
        ['label' => 'label.settings', 'icon' => 'cog', 'route' => 'settings.profile'],
    ],

    'settings' => [
        ['label' => 'label.profile', 'route' => 'settings.profile'],
        ['label' => 'label.security', 'route' => 'settings.security'],
        ['label' => 'label.recent_devices', 'route' => 'settings.devices'],
    ],
];
