<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests\Feature;

use AsimCreative\SettingsDb\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class GroupsTest extends TestCase
{
    #[Test]
    public function the_group_defaults_to_the_key_prefix(): void
    {
        $this->settings()->set('site.name', 'Portfolio');
        $this->settings()->set('site.social.github', 'asimcreative');
        $this->settings()->set('theme', 'dark');

        $this->assertDatabaseHas('settings', ['key' => 'site.name', 'group' => 'site']);
        $this->assertDatabaseHas('settings', ['key' => 'site.social.github', 'group' => 'site']);
        $this->assertDatabaseHas('settings', ['key' => 'theme', 'group' => null]);
    }

    #[Test]
    public function an_explicit_group_wins_over_the_prefix(): void
    {
        $this->settings()->set('mail.from', 'hello@example.com', group: 'notifications');

        $this->assertSame([], $this->settings()->group('mail'));
        $this->assertSame(['mail.from' => 'hello@example.com'], $this->settings()->group('notifications'));
    }

    #[Test]
    public function group_returns_only_settings_in_that_group(): void
    {
        $this->settings()->set([
            'site.name' => 'Portfolio',
            'site.open' => true,
            'shop.currency' => 'PKR',
        ]);

        $this->assertSame(['site.name' => 'Portfolio', 'site.open' => true], $this->settings()->group('site'));
        $this->assertSame(['shop.currency' => 'PKR'], $this->settings()->group('shop'));
        $this->assertSame([], $this->settings()->group('missing'));
    }

    #[Test]
    public function groups_lists_the_distinct_group_names(): void
    {
        $this->settings()->set(['site.name' => 'x', 'shop.currency' => 'PKR', 'site.url' => 'y', 'theme' => 'dark']);

        $this->assertSame(['shop', 'site'], $this->settings()->groups());
    }

    #[Test]
    public function prefix_grouping_can_be_disabled(): void
    {
        $settings = $this->configure(['group_from_key' => false]);

        $settings->set('site.name', 'Portfolio');

        $this->assertDatabaseHas('settings', ['key' => 'site.name', 'group' => null]);
        $this->assertSame([], $settings->groups());
    }

    #[Test]
    public function changing_a_value_can_move_it_to_another_group(): void
    {
        $this->settings()->set('site.name', 'Portfolio');
        $this->settings()->set('site.name', 'Portfolio', group: 'branding');

        $this->assertSame([], $this->settings()->group('site'));
        $this->assertSame(['site.name' => 'Portfolio'], $this->settings()->group('branding'));
    }
}
