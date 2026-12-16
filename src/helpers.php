<?php

declare(strict_types=1);

use AsimCreative\SettingsDb\SettingsManager;

if (! function_exists('settings')) {
    /**
     * settings()                      -> the SettingsManager
     * settings('site.name', 'App')    -> a value, or the default
     * settings(['site.name' => 'X'])  -> store one or more values
     *
     * @param  string|array<string, mixed>|null  $key
     */
    function settings(string|array|null $key = null, mixed $default = null): mixed
    {
        $manager = app(SettingsManager::class);

        if ($key === null) {
            return $manager;
        }

        if (is_array($key)) {
            $manager->set($key);

            return null;
        }

        return $manager->get($key, $default);
    }
}
