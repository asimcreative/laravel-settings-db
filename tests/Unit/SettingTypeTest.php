<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests\Unit;

use AsimCreative\SettingsDb\Exceptions\InvalidSettingValue;
use AsimCreative\SettingsDb\SettingType;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SettingTypeTest extends TestCase
{
    private Encrypter $encrypter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->encrypter = new Encrypter(str_repeat('a', 32), 'AES-256-CBC');
    }

    /**
     * @return iterable<string, array{mixed, SettingType}>
     */
    public static function inferredTypes(): iterable
    {
        yield 'null' => [null, SettingType::Null];
        yield 'true' => [true, SettingType::Boolean];
        yield 'false' => [false, SettingType::Boolean];
        yield 'int' => [42, SettingType::Integer];
        yield 'float' => [9.5, SettingType::Float];
        yield 'array' => [['a' => 1], SettingType::Array];
        yield 'collection' => [new Collection([1, 2]), SettingType::Array];
        yield 'string' => ['hello', SettingType::String];
        yield 'numeric string stays a string' => ['42', SettingType::String];
    }

    #[Test]
    #[DataProvider('inferredTypes')]
    public function it_infers_the_type_from_the_php_value(mixed $value, SettingType $expected): void
    {
        $this->assertSame($expected, SettingType::infer($value));
    }

    #[Test]
    public function it_resolves_names_and_aliases(): void
    {
        $this->assertSame(SettingType::Boolean, SettingType::fromName('boolean'));
        $this->assertSame(SettingType::Integer, SettingType::fromName('INTEGER'));
        $this->assertSame(SettingType::Float, SettingType::fromName('double'));
        $this->assertSame(SettingType::Array, SettingType::fromName('json'));
        $this->assertSame(SettingType::Encrypted, SettingType::fromName(' encrypted '));
        $this->assertSame(SettingType::String, SettingType::fromName(SettingType::String));
    }

    #[Test]
    public function it_rejects_unknown_type_names(): void
    {
        $this->expectException(InvalidSettingValue::class);
        $this->expectExceptionMessage('Unknown setting type [money]');

        SettingType::fromName('money');
    }

    /**
     * @return iterable<string, array{SettingType, mixed, mixed}>
     */
    public static function roundTrips(): iterable
    {
        yield 'string' => [SettingType::String, 'Asim & Co', 'Asim & Co'];
        yield 'unicode string' => [SettingType::String, 'خوش آمدید', 'خوش آمدید'];
        yield 'bool true' => [SettingType::Boolean, true, true];
        yield 'bool false' => [SettingType::Boolean, false, false];
        yield 'int' => [SettingType::Integer, -15, -15];
        yield 'float' => [SettingType::Float, 2.0, 2.0];
        yield 'array' => [SettingType::Array, ['a' => [1, 2], 'b' => null], ['a' => [1, 2], 'b' => null]];
        yield 'list' => [SettingType::Array, ['x', 'y'], ['x', 'y']];
        yield 'encrypted' => [SettingType::Encrypted, 's3cr3t', 's3cr3t'];
        yield 'null' => [SettingType::Null, null, null];
    }

    #[Test]
    #[DataProvider('roundTrips')]
    public function it_round_trips_values_through_json(SettingType $type, mixed $value, mixed $expected): void
    {
        $encoded = $type->encode($value, $this->encrypter);

        $this->assertSame($expected, $type->decode($encoded, $this->encrypter));
    }

    #[Test]
    public function floats_keep_their_fraction_when_encoded(): void
    {
        $this->assertSame('2.0', SettingType::Float->encode(2, $this->encrypter));
        $this->assertSame(2.0, SettingType::Float->decode('2', $this->encrypter));
    }

    /**
     * @return iterable<string, array{mixed, bool}>
     */
    public static function booleanStrings(): iterable
    {
        foreach (['true', '1', 'yes', 'on', 1] as $truthy) {
            yield 'truthy '.var_export($truthy, true) => [$truthy, true];
        }

        foreach (['false', '0', 'no', 'off', '', 0] as $falsy) {
            yield 'falsy '.var_export($falsy, true) => [$falsy, false];
        }
    }

    #[Test]
    #[DataProvider('booleanStrings')]
    public function it_coerces_boolean_strings(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, SettingType::Boolean->coerce($value));
    }

    #[Test]
    public function it_coerces_numeric_strings(): void
    {
        $this->assertSame(10, SettingType::Integer->coerce('10'));
        $this->assertSame(10, SettingType::Integer->coerce(10.0));
        $this->assertSame(PHP_INT_MIN, SettingType::Integer->coerce((float) PHP_INT_MIN));
        $this->assertSame(1.25, SettingType::Float->coerce('1.25'));
        $this->assertSame(3.0, SettingType::Float->coerce(3));
        $this->assertSame(['a' => 1], SettingType::Array->coerce('{"a":1}'));
        $this->assertSame('12', SettingType::String->coerce(12));
    }

    /**
     * @return iterable<string, array{SettingType, mixed}>
     */
    public static function invalidValues(): iterable
    {
        yield 'word as int' => [SettingType::Integer, 'ten'];
        yield 'fraction as int' => [SettingType::Integer, 1.5];
        yield 'infinity as int' => [SettingType::Integer, INF];
        yield 'negative infinity as int' => [SettingType::Integer, -INF];
        yield 'NaN as int' => [SettingType::Integer, NAN];
        yield 'float above the int range' => [SettingType::Integer, 1e20];
        yield 'float at 2^63' => [SettingType::Integer, (float) PHP_INT_MAX];
        yield 'word as float' => [SettingType::Float, 'abc'];
        yield 'word as bool' => [SettingType::Boolean, 'maybe'];
        yield 'array as string' => [SettingType::String, ['a']];
        yield 'scalar json as array' => [SettingType::Array, '"text"'];
        yield 'array as encrypted' => [SettingType::Encrypted, ['a']];
    }

    #[Test]
    #[DataProvider('invalidValues')]
    public function it_refuses_lossy_coercion(SettingType $type, mixed $value): void
    {
        $this->expectException(InvalidSettingValue::class);

        $type->coerce($value);
    }

    #[Test]
    public function encrypted_values_are_not_stored_in_plain_text(): void
    {
        $encoded = SettingType::Encrypted->encode('top-secret', $this->encrypter);

        $this->assertIsString($encoded);
        $this->assertStringNotContainsString('top-secret', $encoded);
        $this->assertSame('top-secret', $this->encrypter->decryptString(json_decode($encoded, true)));
    }
}
