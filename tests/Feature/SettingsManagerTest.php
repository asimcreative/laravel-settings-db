<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests\Feature;

use AsimCreative\SettingsDb\Exceptions\InvalidSettingValue;
use AsimCreative\SettingsDb\SettingType;
use AsimCreative\SettingsDb\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class SettingsManagerTest extends TestCase
{
    #[Test]
    public function it_returns_the_default_for_missing_keys(): void
    {
        $this->assertNull($this->settings()->get('site.name'));
        $this->assertSame('Fallback', $this->settings()->get('site.name', 'Fallback'));
        $this->assertSame('Lazy', $this->settings()->get('site.name', fn () => 'Lazy'));
        $this->assertFalse($this->settings()->has('site.name'));
    }

    #[Test]
    public function it_stores_and_reads_typed_values(): void
    {
        $settings = $this->settings();

        $settings->set('site.name', 'Asim Saleem');
        $settings->set('site.maintenance', false);
        $settings->set('shop.items_per_page', 24);
        $settings->set('shop.tax_rate', 17.0);
        $settings->set('shop.currencies', ['PKR', 'USD']);
        $settings->set('shop.notice', null);

        $this->assertSame('Asim Saleem', $settings->get('site.name'));
        $this->assertFalse($settings->get('site.maintenance', true));
        $this->assertSame(24, $settings->get('shop.items_per_page'));
        $this->assertSame(17.0, $settings->get('shop.tax_rate'));
        $this->assertSame(['PKR', 'USD'], $settings->get('shop.currencies'));
        $this->assertNull($settings->get('shop.notice', 'not used'));
        $this->assertTrue($settings->has('shop.notice'));

        $this->assertSame(SettingType::Boolean, $settings->typeOf('site.maintenance'));
        $this->assertSame(SettingType::Float, $settings->typeOf('shop.tax_rate'));
        $this->assertNull($settings->typeOf('missing'));
    }

    #[Test]
    public function it_persists_one_row_per_key_with_json_values(): void
    {
        $this->settings()->set('shop.items_per_page', 24);
        $this->settings()->set('shop.items_per_page', 48);

        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseHas('settings', [
            'key' => 'shop.items_per_page',
            'group' => 'shop',
            'type' => 'int',
            'value' => '48',
        ]);
    }

    #[Test]
    public function an_explicit_type_coerces_the_value(): void
    {
        $this->settings()->set('shop.open', 'yes', type: 'bool');
        $this->settings()->set('shop.limit', '15', type: SettingType::Integer);

        $this->assertTrue($this->settings()->get('shop.open'));
        $this->assertSame(15, $this->settings()->get('shop.limit'));
    }

    #[Test]
    public function configured_casts_apply_without_an_explicit_type(): void
    {
        $settings = $this->configure(['casts' => ['shop.tax_rate' => 'float']]);

        $settings->set('shop.tax_rate', '16');

        $this->assertSame(16.0, $settings->get('shop.tax_rate'));
        $this->assertSame(SettingType::Float, $settings->typeOf('shop.tax_rate'));
    }

    #[Test]
    public function invalid_values_for_a_type_are_rejected_and_nothing_is_written(): void
    {
        try {
            $this->settings()->set('shop.limit', 'many', type: 'int');
            $this->fail('Expected an exception.');
        } catch (InvalidSettingValue) {
            // expected
        }

        $this->assertDatabaseCount('settings', 0);
    }

    #[Test]
    public function it_sets_many_values_at_once(): void
    {
        $this->settings()->set([
            'site.name' => 'Portfolio',
            'site.url' => 'https://www.asimsaleem.dev',
            'theme' => 'dark',
        ]);

        $this->assertSame([
            'site.name' => 'Portfolio',
            'site.url' => 'https://www.asimsaleem.dev',
            'theme' => 'dark',
        ], $this->settings()->all());
    }

    #[Test]
    public function it_forgets_one_or_many_keys(): void
    {
        $this->settings()->set(['a.one' => 1, 'a.two' => 2, 'a.three' => 3]);

        $this->settings()->forget('a.one');
        $this->assertFalse($this->settings()->has('a.one'));

        $this->settings()->forget(['a.two', 'a.three']);
        $this->assertSame([], $this->settings()->all());
    }

    #[Test]
    public function all_returns_every_setting_sorted_by_key(): void
    {
        $this->settings()->set('b', 2);
        $this->settings()->set('a', 1);
        $this->settings()->set('c.flag', true);

        $this->assertSame(['a' => 1, 'b' => 2, 'c.flag' => true], $this->settings()->all());
    }

    #[Test]
    public function keys_made_of_digits_can_be_listed(): void
    {
        $this->settings()->set('2026', 'Budget year');
        $this->settings()->set('404', 'Not found text', group: 'pages');

        $this->assertSame(['2026' => 'Budget year', '404' => 'Not found text'], $this->settings()->all());
        $this->assertSame(['404' => 'Not found text'], $this->settings()->group('pages'));
        $this->artisan('settings:list')
            ->expectsTable(['Key', 'Group', 'Type', 'Value'], [
                ['2026', '-', 'string', 'Budget year'],
                ['404', 'pages', 'string', 'Not found text'],
            ])
            ->assertSuccessful();
    }

    #[Test]
    public function the_table_and_connection_are_configurable(): void
    {
        $this->app['config']->set('settings-db.table', 'app_options');
        $migration = require __DIR__.'/../../database/migrations/create_settings_table.php';
        $migration->up();

        $settings = $this->configure(['table' => 'app_options']);
        $settings->set('site.name', 'Custom table');

        $this->assertDatabaseHas('app_options', ['key' => 'site.name']);
        $this->assertDatabaseCount('settings', 0);

        $migration->down();
    }
}
