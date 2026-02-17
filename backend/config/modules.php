<?php

return [
    'enabled' => [
        'Auth',
        'Catalog',
        'Cart',
        'Orders',
        'Payments',
        'Prescription',
        'Labs',
        'Realtime',
        'Admin',
        // 'Vendors', 'Support', 'Audit', 'Notifications',
    ],
    'path' => app_path('Modules'),
    'route_prefix' => 'api/v1',
    'route_middleware' => ['api'],
];
