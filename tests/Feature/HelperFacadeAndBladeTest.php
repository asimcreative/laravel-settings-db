<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests\Feature;

use AsimCreative\SettingsDb\Facades\Settings;
use AsimCreative\SettingsDb\SettingsManager;
use AsimCreative\SettingsDb\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

final class HelperFacadeAndBladeTest extends TestCase
{
    #[Test]
    public function the_helper_reads_values_with_a_default(): void
    {
        $this->settings()->set('site.name', 'Portfolio');

        $this->assertSame('Portfolio', settings('site.name', 'Default'));
        $this->assertSame('Default', settings('site.tagline', 'Default'));
    }

    #[Test]
    public function the_helper_writes_when_given_an_array(): void
    {
        settings(['site.name' => 'Portfolio', 'site.open' => true]);

        $this->assertTrue(settings('site.open'));
        $this->assertSame('Portfolio', settings('site.name'));
    }

    #[Test]
    public function the_helper_returns_the_manager_without_arguments(): void
    {
        $this->assertInstanceOf(SettingsManager::class, settings());
        $this->assertSame($this->app->make('settings-db'), settings());
    }

    #[Test]
    public function the_facade_proxies_to_the_manager(): void
    {
        Settings::set('site.name', 'Portfolio');
        Settings::set('site.open', true);
        Settings::set('theme', 'dark');

        $this->assertSame('Portfolio', Settings::get('site.name'));
        $this->assertSame(['site.name' => 'Portfolio', 'site.open' => true], Settings::group('site'));
        $this->assertCount(3, Settings::all());

        Settings::forget('theme');

        $this->assertSame('fallback', Settings::get('theme', 'fallback'));
    }

    #[Test]
    public function the_blade_directive_echoes_an_escaped_value(): void
    {
        $this->settings()->set('site.name', '<b>Asim</b> & Co');

        $this->assertSame('&lt;b&gt;Asim&lt;/b&gt; &amp; Co', Blade::render("@setting('site.name')"));
        $this->assertSame('Fallback', Blade::render("@setting('site.tagline', 'Fallback')"));
    }
}
