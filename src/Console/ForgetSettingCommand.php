<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Console;

use AsimCreative\SettingsDb\SettingsManager;
use Illuminate\Console\Command;

final class ForgetSettingCommand extends Command
{
    protected $signature = 'settings:forget
        {key* : One or more setting keys}';

    protected $description = 'Delete one or more database settings';

    public function handle(SettingsManager $settings): int
    {
        /** @var array<int, string> $keys */
        $keys = (array) $this->argument('key');

        $settings->forget($keys);

        $this->components->info('Deleted: '.implode(', ', $keys));

        return self::SUCCESS;
    }
}
