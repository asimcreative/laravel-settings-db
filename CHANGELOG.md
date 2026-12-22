# Changelog

All notable changes to `asimcreative/laravel-settings-db` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.2] - 2026-12-21

### Fixed

- Coercing a float to `int` now refuses `INF`, `-INF` and whole floats outside the integer range (such as `1e20`) with `InvalidSettingValue`, like any other lossy coercion. Before, PHP's `(int)` cast silently stored `0` for infinity and an unrelated number for `1e20`.
- `settings:set` never found the `casts` entry of a key that contains a dot, such as `mail.password`. A new key with an `encrypted` cast was stored as **plain text** and printed. The cast is now used, also when it is a `SettingType` case. If you set such a key with the command, run it again to encrypt the value.
- One setting with a key made only of digits, such as `404`, made `all()`, `group()` and `settings:list` fail with a `TypeError`, because PHP turns such array keys into integers.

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

[1.0.2]: https://github.com/asimcreative/laravel-settings-db/releases/tag/v1.0.2
[1.0.1]: https://github.com/asimcreative/laravel-settings-db/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/laravel-settings-db/releases/tag/v1.0.0
