<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests\Feature;

use AsimCreative\SettingsDb\SettingType;
use AsimCreative\SettingsDb\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class CommandsTest extends TestCase
{
    #[Test]
    public function set_stores_a_string_by_default(): void
    {
        $this->artisan('settings:set', ['key' => 'site.name', 'value' => 'Portfolio'])
            ->expectsOutputToContain('Setting [site.name] saved as string: Portfolio')
            ->assertSuccessful();

        $this->assertSame('Portfolio', $this->settings()->get('site.name'));
    }

    #[Test]
    public function set_accepts_a_type_and_group(): void
    {
        $this->artisan('settings:set', ['key' => 'open', 'value' => 'yes', '--type' => 'bool', '--group' => 'shop'])
            ->assertSuccessful();

        $this->assertTrue($this->settings()->get('open'));
        $this->assertSame(['open' => true], $this->settings()->group('shop'));
    }

    #[Test]
    public function set_keeps_the_existing_type_when_none_is_given(): void
    {
        $this->settings()->set('shop.limit', 10);

        $this->artisan('settings:set', ['key' => 'shop.limit', 'value' => '25'])->assertSuccessful();

        $this->assertSame(25, $this->settings()->get('shop.limit'));
    }

    #[Test]
    public function set_uses_the_casts_config_for_dotted_keys(): void
    {
        $this->configure(['casts' => ['mail.password' => 'encrypted', 'shop.tax_rate' => SettingType::Float]]);

        $this->artisan('settings:set', ['key' => 'mail.password', 'value' => 'hunter2'])
            ->expectsOutputToContain('(encrypted)')
            ->doesntExpectOutputToContain('hunter2')
            ->assertSuccessful();
        $this->artisan('settings:set', ['key' => 'shop.tax_rate', 'value' => '17.5'])->assertSuccessful();

        $this->assertSame(SettingType::Encrypted, $this->settings()->typeOf('mail.password'));
        $this->assertSame('hunter2', $this->settings()->get('mail.password'));
        $this->assertSame(17.5, $this->settings()->get('shop.tax_rate'));
    }

    #[Test]
    public function set_parses_json_for_arrays(): void
    {
        $this->artisan('settings:set', ['key' => 'shop.currencies', 'value' => '["PKR","USD"]', '--type' => 'array'])
            ->assertSuccessful();

        $this->assertSame(['PKR', 'USD'], $this->settings()->get('shop.currencies'));
    }

    #[Test]
    public function set_never_prints_an_encrypted_value(): void
    {
        $this->artisan('settings:set', ['key' => 'mail.password', 'value' => 'hunter2', '--type' => 'encrypted'])
            ->expectsOutputToContain('(encrypted)')
            ->doesntExpectOutputToContain('hunter2')
            ->assertSuccessful();

        $this->assertSame(SettingType::Encrypted, $this->settings()->typeOf('mail.password'));
    }

    #[Test]
    public function set_fails_on_invalid_input(): void
    {
        $this->artisan('settings:set', ['key' => 'shop.limit', 'value' => 'lots', '--type' => 'int'])
            ->expectsOutputToContain('cannot be stored as a [int] setting')
            ->assertFailed();

        $this->artisan('settings:set', ['key' => 'shop.limit', 'value' => '1', '--type' => 'money'])
            ->expectsOutputToContain('Unknown setting type [money]')
            ->assertFailed();
    }

    #[Test]
    public function get_prints_formatted_values(): void
    {
        $this->settings()->set(['site.name' => 'Portfolio', 'site.open' => false, 'site.tags' => ['php', 'laravel']]);

        $this->artisan('settings:get', ['key' => 'site.name'])->expectsOutput('Portfolio')->assertSuccessful();
        $this->artisan('settings:get', ['key' => 'site.open'])->expectsOutput('false')->assertSuccessful();
        $this->artisan('settings:get', ['key' => 'site.tags'])->expectsOutputToContain('"laravel"')->assertSuccessful();
    }

    #[Test]
    public function get_fails_for_missing_keys(): void
    {
        $this->artisan('settings:get', ['key' => 'nope'])
            ->expectsOutputToContain('Setting [nope] does not exist.')
            ->assertFailed();
    }

    #[Test]
    public function list_shows_a_table_and_masks_encrypted_values(): void
    {
        $this->settings()->set(['site.name' => 'Portfolio', 'shop.limit' => 10]);
        $this->settings()->set('mail.password', 'hunter2', type: 'encrypted');

        $this->artisan('settings:list')
            ->expectsTable(['Key', 'Group', 'Type', 'Value'], [
                ['mail.password', 'mail', 'encrypted', '********'],
                ['shop.limit', 'shop', 'int', '10'],
                ['site.name', 'site', 'string', 'Portfolio'],
            ])
            ->assertSuccessful();
    }

    #[Test]
    public function list_can_filter_by_group_and_reveal_secrets(): void
    {
        $this->settings()->set(['site.name' => 'Portfolio', 'shop.limit' => 10]);
        $this->settings()->set('mail.password', 'hunter2', type: 'encrypted');

        $this->artisan('settings:list', ['--group' => 'mail', '--reveal' => true])
            ->expectsTable(['Key', 'Group', 'Type', 'Value'], [
                ['mail.password', 'mail', 'encrypted', 'hunter2'],
            ])
            ->assertSuccessful();
    }

    #[Test]
    public function list_reports_when_empty(): void
    {
        $this->artisan('settings:list')->expectsOutputToContain('No settings found.')->assertSuccessful();
    }

    #[Test]
    public function forget_deletes_keys(): void
    {
        $this->settings()->set(['a.one' => 1, 'a.two' => 2, 'a.three' => 3]);

        $this->artisan('settings:forget', ['key' => ['a.one', 'a.two']])->assertSuccessful();

        $this->assertSame(['a.three' => 3], $this->settings()->all());
    }
}
