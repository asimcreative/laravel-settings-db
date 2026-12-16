<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Exceptions;

use AsimCreative\SettingsDb\SettingType;
use InvalidArgumentException;
use Throwable;

final class InvalidSettingValue extends InvalidArgumentException
{
    public static function unknownType(string $type): self
    {
        $supported = implode(', ', array_map(
            static fn (SettingType $case): string => $case->value,
            array_filter(SettingType::cases(), static fn (SettingType $case): bool => $case !== SettingType::Null),
        ));

        return new self("Unknown setting type [{$type}]. Supported types: {$supported}.");
    }

    public static function cannotCoerce(mixed $value, SettingType $type): self
    {
        $given = get_debug_type($value);

        return new self("A value of type [{$given}] cannot be stored as a [{$type->value}] setting.");
    }

    public static function notEncodable(SettingType $type, Throwable $previous): self
    {
        return new self("The [{$type->value}] setting value could not be encoded as JSON.", 0, $previous);
    }
}
