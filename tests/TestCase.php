<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests;

use AsimCreative\SettingsDb\SettingsManager;
use AsimCreative\SettingsDb\SettingsServiceProvider;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [SettingsServiceProvider::class];
    }

    /**
     * @param  Application  $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['Settings' => \AsimCreative\SettingsDb\Facades\Settings::class];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
    }

    protected function defineDatabaseMigrations(): void
    {
        $migration = require __DIR__.'/../database/migrations/create_settings_table.php';
        $migration->up();

        $this->beforeApplicationDestroyed(static fn () => $migration->down());
    }

    protected function settings(): SettingsManager
    {
        return $this->app->make(SettingsManager::class);
    }

    /**
     * Apply config changes and drop the resolved manager so the next
     * resolution picks them up.
     *
     * @param  array<string, mixed>  $config
     */
    protected function configure(array $config): SettingsManager
    {
        foreach ($config as $key => $value) {
            $this->app['config']->set("settings-db.{$key}", $value);
        }

        $this->app->forgetScopedInstances();

        return $this->settings();
    }
}
