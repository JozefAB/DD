<?php

return [
    [
        'key' => 'studio',
        'name' => 'studio::app.admin.acl.studio',
        'route' => 'admin.studio.index',
        'sort' => 7,
    ],
    [
        'key' => 'studio.editorial',
        'name' => 'studio::app.admin.acl.editorial',
        'route' => [
            'admin.studio.editorial.index',
            'admin.studio.timeline.store',
            'admin.studio.timeline.update',
            'admin.studio.timeline.delete',
            'admin.studio.journal.store',
            'admin.studio.journal.update',
            'admin.studio.journal.delete',
            'admin.studio.settings.update',
        ],
        'sort' => 1,
    ],
    [
        'key' => 'studio.timeline',
        'name' => 'studio::app.admin.acl.timeline',
        'route' => 'admin.studio.index',
        'sort' => 2,
    ],
    [
        'key' => 'studio.newsletter',
        'name' => 'studio::app.admin.acl.newsletter',
        'route' => ['admin.studio.index', 'admin.studio.newsletter.csv'],
        'sort' => 3,
    ],
    [
        'key' => 'studio.visitors',
        'name' => 'studio::app.admin.acl.visitors',
        'route' => 'admin.studio.index',
        'sort' => 4,
    ],
    [
        'key' => 'studio.entitlements',
        'name' => 'studio::app.admin.acl.entitlements',
        'route' => ['admin.studio.index', 'admin.studio.entitlements.update', 'admin.studio.artworks.relist'],
        'sort' => 5,
    ],
    [
        'key' => 'studio.claims',
        'name' => 'studio::app.admin.acl.claims',
        'route' => 'admin.studio.index',
        'sort' => 6,
    ],
    [
        'key' => 'studio.certificates',
        'name' => 'studio::app.admin.acl.certificates',
        'route' => ['admin.studio.index', 'admin.studio.certificates.replace'],
        'sort' => 7,
    ],
    [
        'key' => 'studio.production',
        'name' => 'studio::app.admin.acl.production',
        'route' => [
            'admin.studio.index',
            'admin.studio.production.update',
            'admin.studio.production-assets.store',
            'admin.studio.production-assets.show',
        ],
        'sort' => 8,
    ],
    [
        'key' => 'studio.reservations',
        'name' => 'studio::app.admin.acl.reservations',
        'route' => ['admin.studio.index', 'admin.studio.reservations.release'],
        'sort' => 9,
    ],
    [
        'key' => 'studio.merchandise',
        'name' => 'studio::app.admin.acl.merchandise',
        'route' => ['admin.studio.index', 'admin.studio.merchandise-offers.store'],
        'sort' => 10,
    ],
];
