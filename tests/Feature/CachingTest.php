<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests\Feature;

use AsimCreative\SettingsDb\SettingsManager;
use AsimCreative\SettingsDb\Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;

final class CachingTest extends TestCase
{
    private int $selects = 0;

    protected function setUp(): void
    {
        parent::setUp();

        DB::listen(function ($query): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $this->selects++;
            }
        });
    }

    #[Test]
    public function all_settings_are_loaded_with_a_single_query(): void
    {
        $this->settings()->set(['a' => 1, 'b' => 2, 'c' => 3]);
        $this->selects = 0;

        $this->settings()->get('a');
        $this->settings()->get('b');
        $this->settings()->all();
        $this->settings()->group('x');

        $this->assertSame(1, $this->selects);
    }

    #[Test]
    public function the_settings_live_under_one_cache_key(): void
    {
        $this->settings()->set(['site.name' => 'Portfolio', 'site.open' => true]);
        $this->settings()->get('site.name');

        $cached = Cache::get('settings-db.all');

        $this->assertIsArray($cached);
        $this->assertSame(['site.name', 'site.open'], array_keys($cached));
        $this->assertSame(['value' => '"Portfolio"', 'type' => 'string', 'group' => 'site'], $cached['site.name']);
    }

    #[Test]
    public function a_fresh_manager_reads_from_the_cache_instead_of_the_database(): void
    {
        $this->settings()->set('site.name', 'Portfolio');
        $this->settings()->get('site.name');

        $this->app->forgetScopedInstances();
        $this->selects = 0;

        $this->assertSame('Portfolio', $this->settings()->get('site.name'));
        $this->assertSame(0, $this->selects);
    }

    #[Test]
    public function writes_invalidate_the_cache(): void
    {
        $this->settings()->set('site.name', 'Old');
        $this->assertSame('Old', $this->settings()->get('site.name'));
        $this->assertTrue(Cache::has('settings-db.all'));

        $this->settings()->set('site.name', 'New');
        $this->assertFalse(Cache::has('settings-db.all'));
        $this->assertSame('New', $this->settings()->get('site.name'));

        $this->settings()->forget('site.name');
        $this->assertFalse(Cache::has('settings-db.all'));
        $this->assertNull($this->settings()->get('site.name'));
    }

    #[Test]
    public function a_write_from_another_manager_instance_is_seen_after_the_cache_is_cleared(): void
    {
        $first = $this->settings();
        $first->set('site.name', 'Old');
        $first->get('site.name');

        $this->app->forgetScopedInstances();
        $second = $this->settings();
        $second->set('site.name', 'New');

        $this->app->forgetScopedInstances();
        $this->assertSame('New', $this->settings()->get('site.name'));
    }

    #[Test]
    public function the_cache_key_and_store_are_configurable(): void
    {
        $this->app['config']->set('cache.stores.settings', ['driver' => 'array']);

        $settings = $this->configure(['cache.key' => 'my-app.settings', 'cache.store' => 'settings']);
        $settings->set('site.name', 'Portfolio');
        $settings->get('site.name');

        $this->assertSame('my-app.settings', $settings->cacheKey());
        $this->assertTrue(Cache::store('settings')->has('my-app.settings'));
        $this->assertFalse(Cache::store('array')->has('my-app.settings'));
    }

    #[Test]
    public function a_ttl_is_respected(): void
    {
        $settings = $this->configure(['cache.ttl' => 60]);
        $settings->set('site.name', 'Portfolio');
        $settings->get('site.name');

        $this->assertTrue(Cache::has('settings-db.all'));

        $this->travel(61)->seconds();

        $this->assertFalse(Cache::has('settings-db.all'));
    }

    #[Test]
    public function caching_can_be_disabled(): void
    {
        $settings = $this->configure(['cache.enabled' => false]);
        $settings->set('site.name', 'Portfolio');

        $settings->get('site.name');
        $this->assertFalse(Cache::has('settings-db.all'));

        $this->app->forgetScopedInstances();
        $this->selects = 0;
        $this->app->make(SettingsManager::class)->get('site.name');

        $this->assertSame(1, $this->selects);
    }

    #[Test]
    public function flush_cache_forces_a_reload(): void
    {
        $this->settings()->set('site.name', 'Portfolio');
        $this->settings()->get('site.name');

        DB::table('settings')->where('key', 'site.name')->update(['value' => '"Changed outside"']);
        $this->assertSame('Portfolio', $this->settings()->get('site.name'));

        $this->settings()->flushCache();

        $this->assertSame('Changed outside', $this->settings()->get('site.name'));
    }
}
