<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | The database connection (null means the default connection) and the
    | table that holds the settings. Publish and run the migration with:
    |
    |   php artisan vendor:publish --tag=settings-db-migrations
    |   php artisan migrate
    |
    */

    'connection' => env('SETTINGS_DB_CONNECTION'),

    'table' => env('SETTINGS_DB_TABLE', 'settings'),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Every setting is loaded with one query and stored under a single cache
    | key. Any write (set or forget) through this package invalidates that
    | key. A null "ttl" caches forever; otherwise it is a number of seconds.
    |
    */

    'cache' => [
        'enabled' => (bool) env('SETTINGS_DB_CACHE', true),
        'store' => env('SETTINGS_DB_CACHE_STORE'),
        'key' => env('SETTINGS_DB_CACHE_KEY', 'settings-db.all'),
        'ttl' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Casts
    |--------------------------------------------------------------------------
    |
    | Force a type for specific keys. Without an entry here (or an explicit
    | type passed to set()), the type is inferred from the PHP value.
    |
    | Supported: string, bool, int, float, array, encrypted
    |
    */

    'casts' => [
        // 'mail.password' => 'encrypted',
        // 'shop.tax_rate' => 'float',
    ],

    /*
    |--------------------------------------------------------------------------
    | Groups
    |--------------------------------------------------------------------------
    |
    | When no group is passed to set(), use the part of the key before the
    | first dot as the group ("site.name" goes into "site"). Set to false
    | to leave such settings without a group.
    |
    */

    'group_from_key' => true,

    /*
    |--------------------------------------------------------------------------
    | Blade directive
    |--------------------------------------------------------------------------
    |
    | Name of the Blade directive that echoes an escaped setting, for example
    | @setting('site.name', 'My App'). Set to null to skip registering it.
    |
    */

    'blade_directive' => 'setting',

];
