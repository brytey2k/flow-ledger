<?php

declare(strict_types=1);

/*
 * Only the settings that differ from laravel-data's own config (vendor/spatie/laravel-data/config/data.php); Laravel
 * merges this file over it key by key.
 */
return [
    /*
     * `php artisan optimize` caches the structure of the page props classes (app/Http/Inertia/Data). They are kept in
     * files, not the default store: the default is the database, and the cache is built where there may be no database
     * yet (CI's production cache check, a deploy before its migrations).
     */
    'structure_caching' => [
        'enabled' => true,
        'directories' => [app_path('Http/Inertia/Data')],
        'cache' => [
            'store' => env('DATA_STRUCTURE_CACHE_STORE', 'file'),
            'prefix' => 'laravel-data',
            'duration' => null,
        ],
        'reflection_discovery' => [
            'enabled' => true,
            'base_path' => base_path(),
            'root_namespace' => null,
        ],
    ],
];
