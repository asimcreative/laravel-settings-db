# Laravel Settings DB: typed, cached application settings stored in the database

Laravel Settings DB is a free, open-source package for Laravel 12 and 13 that stores application settings in your database, returns each value with its real PHP type (`bool`, `int`, `float`, `array`, `string` or `encrypted`), and serves them all from one query and one cache key. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

[![CI](https://github.com/asimcreative/laravel-settings-db/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/laravel-settings-db/actions/workflows/ci.yml) [![Latest Version](https://img.shields.io/packagist/v/asimcreative/laravel-settings-db.svg)](https://packagist.org/packages/asimcreative/laravel-settings-db) [![Total Downloads](https://img.shields.io/packagist/dt/asimcreative/laravel-settings-db.svg)](https://packagist.org/packages/asimcreative/laravel-settings-db) [![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net) [![Laravel](https://img.shields.io/badge/laravel-12.x%20%7C%2013.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)

```bash
composer require asimcreative/laravel-settings-db
```

Site name, maintenance flags, tax rates, feature toggles, API secrets: the values an admin should be able to change without a deploy. This package keeps them in one table, gives every value a real PHP type back (`bool`, `int`, `float`, `array`, `string`, or an `encrypted` string), loads everything with **one query**, caches it under **one key**, and clears that key on every write.

```php
settings('site.name', 'My App');           // "Asim Saleem"
Settings::set('shop.tax_rate', 17.5);      // stored as float
Settings::set('mail.password', $secret, type: 'encrypted');
Settings::group('site');                   // ['site.name' => ..., 'site.open' => true]
```

## Features

- `settings()` helper, `Settings` facade and an optional `@setting()` Blade directive
- Values come back with the type they went in with, including `false`, `0` and `null`
- Encrypted values through Laravel's encrypter (`APP_KEY`); the cache only ever holds ciphertext
- Groups from the key prefix (`site.name` is in `site`) or set explicitly
- Single-query load, single cache key, invalidated on write; configurable store, key and TTL
- Artisan: `settings:set`, `settings:get`, `settings:list`, `settings:forget`
- Scoped binding, so Octane and queue workers never serve stale values from memory
- Laravel 12 and 13, PHP 8.2+

## Installation

```bash
composer require asimcreative/laravel-settings-db
```

The service provider and the `Settings` facade alias are registered automatically.

Publish and run the migration:

```bash
php artisan vendor:publish --tag=settings-db-migrations
php artisan migrate
```

Optionally publish the config file:

```bash
php artisan vendor:publish --tag=settings-db-config
```

## Configuration

`config/settings-db.php`:

```php
return [
    'connection' => env('SETTINGS_DB_CONNECTION'),   // null = default connection
    'table' => env('SETTINGS_DB_TABLE', 'settings'),

    'cache' => [
        'enabled' => (bool) env('SETTINGS_DB_CACHE', true),
        'store' => env('SETTINGS_DB_CACHE_STORE'),   // null = default store
        'key' => env('SETTINGS_DB_CACHE_KEY', 'settings-db.all'),
        'ttl' => null,                                // null = forever, or seconds
    ],

    // Force a type for specific keys
    'casts' => [
        'mail.password' => 'encrypted',
        'shop.tax_rate' => 'float',
    ],

    // "site.name" goes into the "site" group when no group is given
    'group_from_key' => true,

    // @setting('site.name', 'Default'); null disables the directive
    'blade_directive' => 'setting',
];
```

The table looks like this:

| column       | type                | notes                                  |
|--------------|---------------------|----------------------------------------|
| `id`         | big integer         |                                        |
| `group`      | string(64), null    | indexed                                |
| `key`        | string(191)         | unique                                 |
| `value`      | json, null          | the encoded value (ciphertext if encrypted) |
| `type`       | string(16)          | `string`, `bool`, `int`, `float`, `array`, `encrypted`, `null` |
| `created_at` / `updated_at` | timestamps |                                    |

## Usage

### Reading

```php
use AsimCreative\SettingsDb\Facades\Settings;

settings('site.name');                    // null if missing
settings('site.name', 'My App');          // default if missing
settings('site.name', fn () => config('app.name')); // lazy default

Settings::get('shop.items_per_page', 12); // int
Settings::has('shop.items_per_page');     // bool
Settings::all();                          // ['key' => value, ...] sorted by key
Settings::group('shop');                  // only the "shop" group
Settings::groups();                       // ['shop', 'site']
```

A stored `false`, `0` or `null` is returned as is; the default is only used when the key does not exist.

### Writing

```php
Settings::set('site.name', 'Asim Saleem');
Settings::set('site.open', true);
Settings::set('shop.currencies', ['PKR', 'USD']);

// Many at once (one upsert, one cache flush)
Settings::set([
    'site.name' => 'Asim Saleem',
    'site.url' => 'https://www.asimsaleem.dev',
]);
settings(['site.tagline' => 'Laravel developer']);

// Explicit group
Settings::set('mail.from', 'hello@example.com', group: 'notifications');

// Explicit type (the value is coerced, or an exception is thrown)
Settings::set('shop.open', 'yes', type: 'bool');   // true
Settings::set('shop.limit', '25', type: 'int');    // 25

Settings::forget('site.tagline');
Settings::forget(['site.a', 'site.b']);
```

### Types

| type        | stored from                                   | returned as |
|-------------|-----------------------------------------------|-------------|
| `string`    | strings, numbers, `Stringable`                | `string`    |
| `bool`      | booleans, `"true"`, `"yes"`, `"on"`, `"1"`, `"false"`, `"no"`, `"off"`, `"0"`, `""` | `bool` |
| `int`       | integers, integer strings, whole floats       | `int`       |
| `float`     | floats, integers, numeric strings             | `float`     |
| `array`     | arrays, `Arrayable`, `JsonSerializable`, JSON strings | `array` |
| `encrypted` | strings (encrypted with `Crypt::encryptString`) | `string`  |
| `null`      | `null` (always, whatever the cast)            | `null`      |

The type is chosen in this order: the `type:` argument, then the `casts` config entry for the key, then the PHP type of the value. Aliases such as `boolean`, `integer`, `double`, `json` and `secret` are accepted. A value that cannot be converted without losing information (`"ten"` as `int`, `1.5` as `int`) throws `AsimCreative\SettingsDb\Exceptions\InvalidSettingValue` and nothing is written.

### Encrypted settings

```php
Settings::set('payments.stripe_secret', 'sk_live_...', type: 'encrypted');

Settings::get('payments.stripe_secret'); // "sk_live_..."
```

The database and the cache only contain the ciphertext produced by Laravel's encrypter. Rotating `APP_KEY` without `APP_PREVIOUS_KEYS` makes old values unreadable: reading one throws `Illuminate\Contracts\Encryption\DecryptException`.

### Caching

The first read in a request runs one `select` for all rows and stores them under the cache key (`settings-db.all` by default). Later requests read the cache, not the database. `set()` and `forget()` remove the key, so the next read reloads. If you change the table by hand, call:

```php
Settings::flushCache();
```

### Blade

```blade
<title>@setting('site.name', 'My App')</title>
<footer>{{ settings('site.footer') }}</footer>
```

`@setting` echoes the value escaped, like `{{ }}`.

### Artisan

```bash
php artisan settings:set site.name "Asim Saleem"
php artisan settings:set shop.open false --type=bool
php artisan settings:set shop.currencies '["PKR","USD"]' --type=array
php artisan settings:set mail.password "secret" --type=encrypted --group=mail

php artisan settings:get site.name
php artisan settings:list
php artisan settings:list --group=shop
php artisan settings:list --reveal        # show decrypted values
php artisan settings:forget site.tagline shop.limit
```

Without `--type`, `settings:set` keeps the existing type of the key (or uses its `casts` entry), and falls back to `string` for new keys. Encrypted values are never printed by `settings:set` and are masked by `settings:list` unless `--reveal` is passed.

## API

`AsimCreative\SettingsDb\SettingsManager` (resolved by the facade, the helper and the `settings-db` container alias):

| method | description |
|--------|-------------|
| `get(string $key, mixed $default = null): mixed` | Value or default (a Closure default is called lazily) |
| `has(string $key): bool` | Whether the key exists |
| `set(string\|array $key, mixed $value = null, ?string $group = null, SettingType\|string\|null $type = null): void` | Create or update one or many settings |
| `forget(string\|array $keys): void` | Delete one or many settings |
| `all(): array` | Every setting, sorted by key |
| `group(string $group): array` | Settings in one group |
| `groups(): array` | Distinct group names |
| `typeOf(string $key): ?SettingType` | Stored type |
| `records(): array` | Raw rows: encoded value, type and group |
| `flushCache(): void` | Forget the cache key and the in-memory copy |
| `cacheKey(): string` | The cache key in use |

## FAQ

### Is Laravel Settings DB free?

Yes. It is open source under the MIT License and installs from Packagist with `composer require asimcreative/laravel-settings-db`. The service provider and the `Settings` facade alias are registered automatically.

### Which Laravel and PHP versions are supported?

Laravel 12 and 13 on PHP 8.2 or newer. CI runs the tests on PHP 8.2, 8.3 and 8.4 with Laravel 12, on PHP 8.3 and 8.4 with Laravel 13, and once with the lowest allowed dependency versions.

### Why store settings in the database instead of config files or `.env`?

Config files and `.env` need a deploy or a server login to change. Values such as the site name, tax rates, maintenance flags or API keys can live in this table instead, so an admin panel or an artisan command can change them at runtime.

### How is this different from spatie/laravel-settings?

Spatie's package defines settings as classes with typed properties and changes them through settings migrations. This package uses plain dotted keys (`site.name`) with a stored type, a `settings()` helper and a facade, so there are no classes to write.

### Are encrypted settings safe in the cache?

Yes. Values of type `encrypted` go through Laravel's encrypter with your `APP_KEY`, and the cache only ever holds the ciphertext.

### Does it work with Laravel Octane and queue workers?

Yes. The settings manager is a scoped binding, so long-running workers do not keep serving stale values from memory, and every write clears the cache key.

## Testing

```bash
composer install
composer test
```

The suite runs on SQLite in memory with Orchestra Testbench and covers casts, caching, encryption, groups, the helper, the facade, the Blade directive and the artisan commands.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE).

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
