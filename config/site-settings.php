<?php

return [
    'initialAdminId' => env('INITIAL_ADMIN_ID'),
    'initialAdminUser' => env('INITIAL_ADMIN_USER'),

    // Logo information for the site header
    'logo' => [
        'imagePath' => '/storage/logo.webp',
        'altText' => 'Simon Bennett',
    ],

    'markdownImageHosts' => array_map(trim(...), explode(',', (string) env('MARKDOWN_IMAGE_HOSTS'))),

    // Image storage path
    'imageStoragePath' => '/storage/public/images/',

    // the cache key used for the admin navigation.
    // app:build-admin-menu uses this to cache the admin navigation.
    'adminMenuCacheKey' => 'admin-navigation',
];
