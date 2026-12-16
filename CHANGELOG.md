# Changelog

All notable changes to `asimcreative/laravel-settings-db` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-16

### Changed

- README: install instructions now add the GitHub repository as a Composer VCS repository first, because the package is not on Packagist yet.
- README: removed the Packagist version and download badges, which showed "not found".

## [1.0.0] - 2026-12-16

### Added

- `settings` table migration (publishable) with `key`, JSON `value`, `type` and optional `group` columns.
- `SettingsManager` with `get`, `set` (single or many), `forget`, `has`, `all`, `group`, `groups`, `typeOf`, `records` and `flushCache`.
- Typed values: `string`, `bool`, `int`, `float`, `array` and `encrypted` (via Laravel's encrypter), inferred from the PHP value, forced per call or per key through the `casts` config.
- One query loads every setting into a single cache key; any write invalidates it. Configurable store, key and TTL, or turn caching off.
- Groups taken from the key prefix (`site.name` belongs to `site`) or passed explicitly.
- `settings()` helper, `Settings` facade and `@setting('key', 'default')` Blade directive.
- Artisan commands: `settings:set`, `settings:get`, `settings:list` and `settings:forget`.
- Support for Laravel 12 and 13 on PHP 8.2+.

[1.0.1]: https://github.com/asimcreative/laravel-settings-db/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/laravel-settings-db/releases/tag/v1.0.0
