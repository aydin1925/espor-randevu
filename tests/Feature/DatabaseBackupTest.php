<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        config(['espor.backup.disk' => 'local', 'espor.backup.keep' => 3]);
    }

    private function icerik(string $dosya): string
    {
        return (string) gzdecode((string) Storage::disk('local')->get($dosya));
    }

    public function test_yedek_alinir_ve_sikistirilir(): void
    {
        $dosya = app(DatabaseBackup::class)->run();

        Storage::disk('local')->assertExists($dosya);

        $this->assertStringStartsWith('backups/', $dosya);
        $this->assertStringEndsWith('.sql.gz', $dosya);

        // Gercekten gzip olmali
        $this->assertNotFalse(gzdecode((string) Storage::disk('local')->get($dosya)));
    }

    public function test_yedek_gercek_veri_icerir(): void
    {
        User::factory()->create([
            'name' => 'Yedek Deneme Kullanicisi',
            'role' => UserRole::Student,
        ]);

        $icerik = $this->icerik(app(DatabaseBackup::class)->run());

        $this->assertStringContainsString('users', $icerik);
        $this->assertStringContainsString('Yedek Deneme Kullanicisi', $icerik);
        $this->assertStringContainsString('INSERT INTO', $icerik);
    }

    public function test_tablo_yapisi_da_yedeklenir(): void
    {
        $icerik = $this->icerik(app(DatabaseBackup::class)->run());

        // Yalnizca veri degil sema da olmali, yoksa geri yuklenemez
        $this->assertStringContainsString('CREATE TABLE', $icerik);
        $this->assertStringContainsString('reservation_slots', $icerik);
    }

    /**
     * MySQL'de Schema::getTables() SUNUCUDAKI BUTUN veritabanlarinin
     * tablolarini dondurur. Filtrelenmezse yedek, ayni sunucudaki diger
     * projelerin verisini de icine alir. Gelistirme makinesinde 196 tablo
     * donuyordu; dogru sayi 17.
     */
    public function test_yalnizca_kendi_tablolarimiz_yedeklenir(): void
    {
        $tablolar = app(DatabaseBackup::class)->tables();

        $this->assertContains('users', $tablolar);
        $this->assertContains('reservations', $tablolar);

        // Her tablo bu baglantida gercekten var olmali.
        // getTableListing() surucuye gore "main.users" gibi sema onekli
        // donebiliyor; karsilastirmadan once onek atiliyor.
        $mevcut = array_map(
            fn (string $ad): string => str_contains($ad, '.') ? substr($ad, strrpos($ad, '.') + 1) : $ad,
            \Illuminate\Support\Facades\Schema::getTableListing(),
        );

        foreach ($tablolar as $tablo) {
            $this->assertContains($tablo, $mevcut, "Tablo baska bir veritabanindan gelmis: {$tablo}");
        }
    }

    /** Oturum ve kuyruk tablolari gecici veridir, yedeklenmesi anlamsiz. */
    public function test_gecici_tablolar_yedege_girmez(): void
    {
        $icerik = $this->icerik(app(DatabaseBackup::class)->run());

        $this->assertStringNotContainsString('-- Tablo: sessions', $icerik);
        $this->assertStringNotContainsString('-- Tablo: cache', $icerik);
        $this->assertStringNotContainsString('-- Tablo: jobs', $icerik);
    }

    /**
     * Rotasyon olmazsa disk yillar icinde dolar ve yedekleme SESSIZCE
     * durur - yani en cok ihtiyac duyulan anda yedek olmaz.
     */
    public function test_eski_yedekler_temizlenir(): void
    {
        $backup = app(DatabaseBackup::class);

        // 5 eski yedek birak
        foreach (range(1, 5) as $gun) {
            Storage::disk('local')->put(
                'backups/yedek-2026-01-0'.$gun.'_030000.sql.gz',
                gzencode('eski yedek'),
            );
        }

        $this->assertCount(5, $backup->listBackups());

        $backup->run();   // yeni yedek + temizlik

        // keep = 3
        $this->assertCount(3, $backup->listBackups());
    }

    public function test_en_yeni_yedekler_korunur(): void
    {
        $backup = app(DatabaseBackup::class);

        Storage::disk('local')->put('backups/yedek-2020-01-01_030000.sql.gz', gzencode('cok eski'));
        Storage::disk('local')->put('backups/yedek-2026-12-31_030000.sql.gz', gzencode('en yeni'));

        $backup->prune();

        $kalan = $backup->listBackups();

        $this->assertContains('backups/yedek-2026-12-31_030000.sql.gz', $kalan);
    }

    /**
     * Yedek dosyasi ogrenci adlari, telefonlar ve randevu gecmisi icerir.
     * Web'e acik diske yazilmasi ciddi bir sizinti olurdu.
     */
    public function test_yedek_web_e_acik_diske_yazilmaz(): void
    {
        $dosya = app(DatabaseBackup::class)->run();

        Storage::disk('public')->assertMissing($dosya);
        $this->assertSame('local', app(DatabaseBackup::class)->disk());
    }

    public function test_komut_calisir(): void
    {
        $this->artisan('backup:database')
            ->expectsOutputToContain('Yedek alindi')
            ->assertSuccessful();

        $this->assertCount(1, app(DatabaseBackup::class)->listBackups());
    }

    public function test_zamanlama_tanimli(): void
    {
        $komutlar = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->map(fn ($event) => $event->command)
            ->filter();

        $this->assertTrue(
            $komutlar->contains(fn (string $c): bool => str_contains($c, 'backup:database')),
            'backup:database zamanlanmis gorevlerde tanimli olmali',
        );
    }
}
