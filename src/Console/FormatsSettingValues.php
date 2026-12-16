<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Console;

/**
 * Renders setting values as readable text for the console.
 */
trait FormatsSettingValues
{
    protected function formatValue(mixed $value, bool $pretty = false): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => (string) json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | ($pretty ? JSON_PRETTY_PRINT : 0),
            ),
            default => (string) $value,
        };
    }
}
