<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Console;

use AsimCreative\SettingsDb\SettingsManager;
use AsimCreative\SettingsDb\SettingType;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class SetSettingCommand extends Command
{
    use FormatsSettingValues;

    protected $signature = 'settings:set
        {key : The setting key, for example site.name}
        {value : The value to store}
        {--type= : string, bool, int, float, array (JSON) or encrypted}
        {--group= : Group name (defaults to the key prefix)}';

    protected $description = 'Create or update a database setting';

    public function handle(SettingsManager $settings): int
    {
        $key = (string) $this->argument('key');
        $value = (string) $this->argument('value');
        $option = $this->option('type');
        $group = $this->option('group');

        // Without --type, an existing setting keeps its current type so that
        // "settings:set shop.open false" stays a boolean.
        $type = is_string($option) && $option !== ''
            ? $option
            : ($this->configuredCast($key) ?? $settings->typeOf($key)?->value ?? SettingType::String->value);

        if ($type === SettingType::Null->value) {
            $type = SettingType::String->value;
        }

        try {
            $settings->set($key, $value, is_string($group) && $group !== '' ? $group : null, $type);
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $stored = $settings->typeOf($key);
        $shown = $stored === SettingType::Encrypted ? '(encrypted)' : $this->formatValue($settings->get($key));

        $this->components->info("Setting [{$key}] saved as {$stored?->value}: {$shown}");

        return self::SUCCESS;
    }

    private function configuredCast(string $key): ?string
    {
        // The key itself contains dots, so it cannot be part of a config path:
        // config('settings-db.casts.mail.password') looks for casts > mail > password.
        $cast = $this->laravel['config']->get('settings-db.casts', [])[$key] ?? null;

        return $cast instanceof SettingType ? $cast->value : (is_string($cast) ? $cast : null);
    }
}
