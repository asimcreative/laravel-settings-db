<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb;

use AsimCreative\SettingsDb\Console\ForgetSettingCommand;
use AsimCreative\SettingsDb\Console\GetSettingCommand;
use AsimCreative\SettingsDb\Console\ListSettingsCommand;
use AsimCreative\SettingsDb\Console\SetSettingCommand;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;

final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/settings-db.php', 'settings-db');

        // Scoped rather than singleton so long-running workers (Octane, queues)
        // start each request or job with a fresh in-memory copy.
        $this->app->scoped(SettingsManager::class, static fn (Application $app): SettingsManager => new SettingsManager(
            $app->make('db'),
            $app->make('cache'),
            $app->make('encrypter'),
            (array) $app->make('config')->get('settings-db', []),
        ));

        $this->app->alias(SettingsManager::class, 'settings-db');
    }

    public function boot(): void
    {
        $this->registerBladeDirective();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/settings-db.php' => $this->app->configPath('settings-db.php'),
        ], 'settings-db-config');

        $this->publishesMigrations([
            __DIR__.'/../database/migrations/create_settings_table.php' => $this->app->databasePath('migrations/create_settings_table.php'),
        ], 'settings-db-migrations');

        $this->commands([
            SetSettingCommand::class,
            GetSettingCommand::class,
            ListSettingsCommand::class,
            ForgetSettingCommand::class,
        ]);
    }

    private function registerBladeDirective(): void
    {
        $name = $this->app->make('config')->get('settings-db.blade_directive');

        if (! is_string($name) || $name === '') {
            return;
        }

        $this->callAfterResolving('blade.compiler', static function (BladeCompiler $blade) use ($name): void {
            $blade->directive($name, static fn (string $expression): string => '<?php echo e(app(\\'.SettingsManager::class.'::class)->get('.$expression.')); ?>');
        });
    }
}
