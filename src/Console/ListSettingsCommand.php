<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Console;

use AsimCreative\SettingsDb\SettingsManager;
use AsimCreative\SettingsDb\SettingType;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class ListSettingsCommand extends Command
{
    use FormatsSettingValues;

    protected $signature = 'settings:list
        {--group= : Only show settings in this group}
        {--reveal : Show decrypted values of encrypted settings}';

    protected $description = 'List database settings with their group, type and value';

    public function handle(SettingsManager $settings): int
    {
        $group = $this->option('group');
        $rows = [];

        foreach ($settings->records() as $key => $record) {
            if (is_string($group) && $group !== '' && $record['group'] !== $group) {
                continue;
            }

            $type = SettingType::from($record['type']);

            $value = $type === SettingType::Encrypted && ! $this->option('reveal')
                ? '********'
                : Str::limit($this->formatValue($settings->get((string) $key)), 60);

            $rows[] = [$key, $record['group'] ?? '-', $type->value, $value];
        }

        if ($rows === []) {
            $this->components->info('No settings found.');

            return self::SUCCESS;
        }

        $this->table(['Key', 'Group', 'Type', 'Value'], $rows);

        return self::SUCCESS;
    }
}
