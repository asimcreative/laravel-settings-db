<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Console;

use AsimCreative\SettingsDb\SettingsManager;
use Illuminate\Console\Command;

final class GetSettingCommand extends Command
{
    use FormatsSettingValues;

    protected $signature = 'settings:get
        {key : The setting key, for example site.name}';

    protected $description = 'Print the value of a database setting';

    public function handle(SettingsManager $settings): int
    {
        $key = (string) $this->argument('key');

        if (! $settings->has($key)) {
            $this->components->error("Setting [{$key}] does not exist.");

            return self::FAILURE;
        }

        $this->line($this->formatValue($settings->get($key), pretty: true));

        return self::SUCCESS;
    }
}
