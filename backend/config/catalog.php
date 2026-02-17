<?php

return [
    'cache' => [
        'enabled' => env('CATALOG_CACHE_ENABLED', true),
        'ttl_seconds' => (int) env('CATALOG_CACHE_TTL', 300),
        'prefix' => 'catalog:',
    ],
    'search' => [
        'driver' => env('CATALOG_SEARCH_DRIVER', 'postgres'),
    ],
];
