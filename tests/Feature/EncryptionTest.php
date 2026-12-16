<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb\Tests\Feature;

use AsimCreative\SettingsDb\SettingType;
use AsimCreative\SettingsDb\Tests\TestCase;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;

final class EncryptionTest extends TestCase
{
    #[Test]
    public function encrypted_settings_are_stored_as_ciphertext(): void
    {
        $this->settings()->set('mail.password', 'p@ssw0rd!', type: 'encrypted');

        $raw = DB::table('settings')->where('key', 'mail.password')->value('value');

        $this->assertIsString($raw);
        $this->assertStringNotContainsString('p@ssw0rd!', $raw);
        $this->assertSame('encrypted', DB::table('settings')->where('key', 'mail.password')->value('type'));
        $this->assertSame('p@ssw0rd!', Crypt::decryptString(json_decode($raw, true)));
    }

    #[Test]
    public function encrypted_settings_are_decrypted_on_read(): void
    {
        $this->settings()->set('mail.password', 'p@ssw0rd!', type: SettingType::Encrypted);

        $this->assertSame('p@ssw0rd!', $this->settings()->get('mail.password'));
        $this->assertSame(SettingType::Encrypted, $this->settings()->typeOf('mail.password'));
    }

    #[Test]
    public function the_cache_only_holds_ciphertext(): void
    {
        $this->settings()->set('payments.secret', 'sk_live_123', type: 'encrypted');
        $this->settings()->get('payments.secret');

        $cached = serialize(Cache::get('settings-db.all'));

        $this->assertStringContainsString('payments.secret', $cached);
        $this->assertStringNotContainsString('sk_live_123', $cached);
    }

    #[Test]
    public function keys_can_be_encrypted_through_the_casts_config(): void
    {
        $settings = $this->configure(['casts' => ['payments.secret' => 'encrypted']]);

        $settings->set('payments.secret', 'sk_live_123');

        $this->assertSame(SettingType::Encrypted, $settings->typeOf('payments.secret'));
        $this->assertSame('sk_live_123', $settings->get('payments.secret'));
        $this->assertStringNotContainsString(
            'sk_live_123',
            (string) DB::table('settings')->where('key', 'payments.secret')->value('value'),
        );
    }

    #[Test]
    public function every_write_uses_a_fresh_ciphertext(): void
    {
        $this->settings()->set('a.secret', 'same', type: 'encrypted');
        $first = DB::table('settings')->where('key', 'a.secret')->value('value');

        $this->settings()->set('a.secret', 'same', type: 'encrypted');
        $second = DB::table('settings')->where('key', 'a.secret')->value('value');

        $this->assertNotSame($first, $second);
    }

    #[Test]
    public function a_value_encrypted_with_another_key_cannot_be_read(): void
    {
        $foreign = new \Illuminate\Encryption\Encrypter(str_repeat('z', 32), 'AES-256-CBC');

        DB::table('settings')->insert([
            'key' => 'a.secret',
            'group' => 'a',
            'type' => 'encrypted',
            'value' => json_encode($foreign->encryptString('hidden')),
        ]);

        $this->expectException(DecryptException::class);

        $this->settings()->get('a.secret');
    }
}
