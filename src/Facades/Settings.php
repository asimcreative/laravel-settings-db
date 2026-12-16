<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Facades;

use AsimCreative\SettingsDb\SettingsManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed get(string $key, mixed $default = null)
 * @method static bool has(string $key)
 * @method static void set(string|array<string, mixed> $key, mixed $value = null, ?string $group = null, \AsimCreative\SettingsDb\SettingType|string|null $type = null)
 * @method static void forget(string|array<int, string> $keys)
 * @method static array<string, mixed> all()
 * @method static array<string, mixed> group(string $group)
 * @method static list<string> groups()
 * @method static \AsimCreative\SettingsDb\SettingType|null typeOf(string $key)
 * @method static array<string, array{value: ?string, type: string, group: ?string}> records()
 * @method static void flushCache()
 * @method static string cacheKey()
 *
 * @see SettingsManager
 */
final class Settings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SettingsManager::class;
    }
}
