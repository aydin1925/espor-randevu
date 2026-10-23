<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Test ortaminin dis dunyaya cikmadigini garanti eder.
 *
 * Bu sinif bir ozellik sinamiyor; bir KAZAYI onluyor. Gecmiste testler
 * .env'deki gercek Telegram token'ini okudu ve her calistirmada yuzlerce
 * gercek mesaj gonderdi. Ayni hata tekrar yapilirsa burada yakalanir.
 */
class TestEnvironmentTest extends TestCase
{
    public function test_telegram_test_ortaminda_kapali(): void
    {
        $this->assertBlank(
            config('espor.telegram.bot_token'),
            'Testlerde Telegram token dolu! phpunit.xml icinde bosa cekilmeli.',
        );

        $this->assertBlank(config('espor.telegram.chat_id'));
    }

    /**
     * Saat dilimi hatasi hata vermez, sadece yanlis sonuc uretir: gecmis
     * saat filtresi, expires_at ve butun zaman damgalari kayar. Bir kere
     * yasandi (config/app.php'de sabit 'UTC' yaziyordu), tekrar etmesin.
     */
    public function test_saat_dilimi_istanbul(): void
    {
        $this->assertSame('Europe/Istanbul', config('app.timezone'));
        $this->assertSame('Europe/Istanbul', date_default_timezone_get());
    }

    public function test_mail_gercekten_gonderilmiyor(): void
    {
        $this->assertSame('array', config('mail.default'));
    }

    public function test_veritabani_gelistirme_veritabani_degil(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    private function assertBlank(mixed $value, string $message = ''): void
    {
        $this->assertTrue(blank($value), $message !== '' ? $message : 'Deger bos olmaliydi.');
    }
}
