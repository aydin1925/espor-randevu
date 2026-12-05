<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Models\OpeningHour;
use App\Models\ShiftAssignment;
use App\Models\StaffAvailability;
use App\Models\StaffWeekResponse;
use App\Models\User;
use App\Models\WorkWeek;
use App\Notifications\AvailabilityReminder;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Cizelgenin zamanlanmis gorevleri.
 *
 * Ikisi birden calisiyor ve sirasi onemli: hatirlatma CUMA, taslak
 * PAZAR. Arada iki gun var ki hatirlatmayi alan kisi saatlerini
 * girecek zamani bulsun.
 *
 * Cron kurulmazsa bu isler hata vermez, yalnizca hic calismaz -
 * sessiz basarisizlik. Testler en azindan komutlarin kendisinin
 * dogru isi yaptigini sabitliyor.
 */
class ShiftCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(DeviceSeeder::class);

        Notification::fake();

        for ($weekday = 0; $weekday <= 6; $weekday++) {
            OpeningHour::updateOrCreate(
                ['weekday' => $weekday],
                ['opens_hour' => 10, 'closes_hour' => 12, 'is_closed' => false],
            );
        }

        CarbonImmutable::setTestNow('2027-01-08 19:00'); // cuma
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function staff(string $name, bool $active = true): User
    {
        return User::factory()->create([
            'role' => UserRole::Moderator,
            'name' => $name,
            'is_active' => $active,
        ]);
    }

    // ------------------------------------------------------ shifts:remind

    /** Hatirlatma GELECEK haftaya bakiyor, icinde bulundugumuza degil. */
    public function test_hatirlatma_gelecek_hafta_icin_gonderilir(): void
    {
        $ali = $this->staff('Ali');

        $this->artisan('shifts:remind')->assertSuccessful();

        Notification::assertSentTo($ali, AvailabilityReminder::class);

        $this->assertSame('2027-01-11', WorkWeek::first()->starts_on->toDateString());
    }

    /**
     * Tek saat girmis kisi de hatirlatma almamali.
     *
     * Burasi tam anlamiyla bir is yeri degil; kimse az saat verdigi
     * icin durtulmemeli.
     */
    public function test_tek_saat_girmis_kisiye_hatirlatma_gitmez(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));

        StaffAvailability::create([
            'work_week_id' => $week->id,
            'user_id' => $ali->id,
            'date' => '2027-01-11',
            'hour' => 10,
        ]);

        StaffWeekResponse::record($week->id, $ali->id);

        $this->artisan('shifts:remind')->assertSuccessful();

        Notification::assertNotSentTo($ali, AvailabilityReminder::class);
        Notification::assertSentTo($veli, AvailabilityReminder::class);
    }

    /**
     * "Bu hafta hic musait degilim" de bir cevap.
     *
     * Olcut saat sayisi olsaydi bu kisi her hafta hatirlatma alirdi:
     * cevap verdigi halde cevapsiz sayilirdi. Geride satir
     * birakmayan bir cevabin kendi kaydi var.
     */
    public function test_hic_musait_degilim_diyene_hatirlatma_gitmez(): void
    {
        $ali = $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));
        StaffWeekResponse::record($week->id, $ali->id);

        $this->artisan('shifts:remind')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(0, StaffAvailability::count());
    }

    /**
     * Komut, hatirlatmanin gonderildigini haftaya isaretliyor.
     *
     * Panel kilidi bu isarete bakiyor: gonderilmemis bir istegin
     * cezasi kimseye kesilmemeli.
     */
    public function test_hatirlatma_haftaya_isaretlenir(): void
    {
        $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));

        $this->assertNull($week->reminded_at);

        $this->artisan('shifts:remind')->assertSuccessful();

        $this->assertNotNull($week->fresh()->reminded_at);
    }

    public function test_ogrenciye_ve_askidaki_hesaba_hatirlatma_gitmez(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $suspended = $this->staff('Askıda', active: false);

        $this->artisan('shifts:remind')->assertSuccessful();

        Notification::assertNotSentTo($student, AvailabilityReminder::class);
        Notification::assertNotSentTo($suspended, AvailabilityReminder::class);
    }

    public function test_yayinlanmis_haftaya_hatirlatma_gitmez(): void
    {
        $ali = $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));
        $week->update(['status' => WorkWeekStatus::Published, 'published_at' => now()]);

        $this->artisan('shifts:remind')->assertSuccessful();

        Notification::assertNothingSent();
    }

    // ------------------------------------------------------- shifts:draft

    public function test_taslak_gelecek_hafta_icin_uretilir(): void
    {
        $ali = $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));

        foreach ([10, 11] as $hour) {
            StaffAvailability::create([
                'work_week_id' => $week->id,
                'user_id' => $ali->id,
                'date' => '2027-01-11',
                'hour' => $hour,
            ]);
        }

        $this->artisan('shifts:draft')->assertSuccessful();

        $this->assertSame(WorkWeekStatus::Draft, $week->fresh()->status);
        $this->assertSame(2, ShiftAssignment::where('user_id', $ali->id)->count());
    }

    /**
     * Taslak YAYINLANMIYOR.
     *
     * Yayinlamak randevu saatlerini daraltiyor; kimsenin bakmadigi bir
     * uretim, formu doldurmayi unutan iki kisi yuzunden merkezi yarim
     * gun kapatabilirdi. Karar insanda kaliyor.
     */
    public function test_taslak_yayinlanmaz(): void
    {
        $ali = $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));

        StaffAvailability::create([
            'work_week_id' => $week->id,
            'user_id' => $ali->id,
            'date' => '2027-01-11',
            'hour' => 10,
        ]);

        $this->artisan('shifts:draft')->assertSuccessful();

        $this->assertFalse($week->fresh()->isPublished());
        $this->assertNull($week->fresh()->published_at);
        Notification::assertNothingSent();
    }

    public function test_yayinlanmis_hafta_icin_taslak_uretilmez(): void
    {
        $ali = $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));
        $week->update(['status' => WorkWeekStatus::Published, 'published_at' => now()]);

        StaffAvailability::create([
            'work_week_id' => $week->id,
            'user_id' => $ali->id,
            'date' => '2027-01-11',
            'hour' => 10,
        ]);

        $this->artisan('shifts:draft')->assertSuccessful();

        $this->assertSame(0, ShiftAssignment::count());
    }

    /**
     * Ikinci calistirma ilkinin ustune eklemiyor.
     *
     * Uretim saf bir fonksiyon: ayni girdiden ayni cikti. Ustune
     * eklemeye calissaydi pazar aksami iki kez calisan cron ayni
     * saate iki sorumlu yazardi.
     */
    public function test_ikinci_calistirma_atamalari_cogaltmaz(): void
    {
        $ali = $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));

        StaffAvailability::create([
            'work_week_id' => $week->id,
            'user_id' => $ali->id,
            'date' => '2027-01-11',
            'hour' => 10,
        ]);

        $this->artisan('shifts:draft')->assertSuccessful();
        $this->artisan('shifts:draft')->assertSuccessful();

        $this->assertSame(1, ShiftAssignment::count());
    }

    /** --week ile baska bir hafta uretilebilir. */
    public function test_week_secenegi_belirtilen_haftayi_uretir(): void
    {
        $ali = $this->staff('Ali');

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-18'));

        StaffAvailability::create([
            'work_week_id' => $week->id,
            'user_id' => $ali->id,
            'date' => '2027-01-20',
            'hour' => 11,
        ]);

        $this->artisan('shifts:draft', ['--week' => '2027-01-20'])->assertSuccessful();

        $this->assertSame(WorkWeekStatus::Draft, $week->fresh()->status);
        $this->assertSame(1, ShiftAssignment::where('work_week_id', $week->id)->count());
    }

    /** Kimse saat girmemisse hafta bos kalir, komut hata vermez. */
    public function test_hic_beyan_yoksa_cizelge_bos_kalir(): void
    {
        $this->staff('Ali');

        $this->artisan('shifts:draft')->assertSuccessful();

        $this->assertSame(0, ShiftAssignment::count());
        $this->assertSame(WorkWeekStatus::Draft, WorkWeek::first()->status);
    }
}
