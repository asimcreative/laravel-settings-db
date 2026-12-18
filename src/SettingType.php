<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb;

use AsimCreative\SettingsDb\Exceptions\InvalidSettingValue;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Support\Arrayable;
use JsonException;
use JsonSerializable;
use Stringable;

/**
 * The type a setting is stored as. Each case knows how to coerce a PHP
 * value into itself, encode it for the JSON column and decode it again.
 */
enum SettingType: string
{
    case String = 'string';
    case Boolean = 'bool';
    case Integer = 'int';
    case Float = 'float';
    case Array = 'array';
    case Encrypted = 'encrypted';
    case Null = 'null';

    private const ALIASES = [
        'str' => 'string',
        'text' => 'string',
        'boolean' => 'bool',
        'integer' => 'int',
        'double' => 'float',
        'decimal' => 'float',
        'json' => 'array',
        'encrypt' => 'encrypted',
        'secret' => 'encrypted',
    ];

    /**
     * Resolve a type from its name or a common alias ("boolean", "json", ...).
     */
    public static function fromName(self|string $type): self
    {
        if ($type instanceof self) {
            return $type;
        }

        $name = strtolower(trim($type));

        return self::tryFrom(self::ALIASES[$name] ?? $name)
            ?? throw InvalidSettingValue::unknownType($type);
    }

    /**
     * Pick a type from the PHP value itself.
     */
    public static function infer(mixed $value): self
    {
        return match (true) {
            $value === null => self::Null,
            is_bool($value) => self::Boolean,
            is_int($value) => self::Integer,
            is_float($value) => self::Float,
            is_array($value), $value instanceof Arrayable, $value instanceof JsonSerializable => self::Array,
            default => self::String,
        };
    }

    /**
     * Coerce a value into this type, throwing when that is not possible
     * without losing information (for example "abc" as an int).
     */
    public function coerce(mixed $value): mixed
    {
        return match ($this) {
            self::Null => null,
            self::String, self::Encrypted => $this->toString($value),
            self::Boolean => $this->toBool($value),
            self::Integer => $this->toInt($value),
            self::Float => $this->toFloat($value),
            self::Array => $this->toArray($value),
        };
    }

    /**
     * Turn a value into the JSON document stored in the value column.
     */
    public function encode(mixed $value, StringEncrypter $encrypter): ?string
    {
        if ($this === self::Null) {
            return null;
        }

        $value = $this->coerce($value);

        if ($this === self::Encrypted) {
            $value = $encrypter->encryptString($value);
        }

        try {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION,
            );
        } catch (JsonException $e) {
            throw InvalidSettingValue::notEncodable($this, $e);
        }
    }

    /**
     * Turn the stored JSON document back into a PHP value of this type.
     */
    public function decode(?string $raw, StringEncrypter $encrypter): mixed
    {
        if ($this === self::Null || $raw === null) {
            return null;
        }

        $value = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        if ($this === self::Encrypted) {
            return $encrypter->decryptString((string) $value);
        }

        return $this->coerce($value);
    }

    private function toString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value) || $value instanceof Stringable) {
            return (string) $value;
        }

        throw InvalidSettingValue::cannotCoerce($value, $this);
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value) || is_string($value)) {
            $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($bool !== null) {
                return $bool;
            }
        }

        throw InvalidSettingValue::cannotCoerce($value, $this);
    }

    private function toInt(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return (int) $value;
        }

        // Only whole floats that fit in an int: (int) INF is 0 and (int) 1e20
        // is an unrelated number, which would silently store the wrong value.
        // (float) PHP_INT_MAX rounds up to 2^63, which no longer fits.
        if (is_float($value) && floor($value) === $value && $value >= PHP_INT_MIN && $value < PHP_INT_MAX) {
            return (int) $value;
        }

        if (is_string($value)) {
            $int = filter_var(trim($value), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);

            if ($int !== null) {
                return $int;
            }
        }

        throw InvalidSettingValue::cannotCoerce($value, $this);
    }

    private function toFloat(mixed $value): float
    {
        if (is_float($value) || is_int($value)) {
            return (float) $value;
        }

        if (is_string($value) && is_numeric(trim($value))) {
            return (float) trim($value);
        }

        throw InvalidSettingValue::cannotCoerce($value, $this);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function toArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if ($value instanceof Arrayable) {
            return $value->toArray();
        }

        if ($value instanceof JsonSerializable) {
            $value = json_encode($value);
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        throw InvalidSettingValue::cannotCoerce($value, $this);
    }
}
