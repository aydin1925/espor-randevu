<?php

namespace Tests\Feature;

use App\Enums\SwapStatus;
use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Livewire\Admin\Schedule\Index as ScheduleIndex;
use App\Models\OpeningHour;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwapRequest;
use App\Models\StaffAvailability;
use App\Models\StaffWeekResponse;
use App\Models\User;
use App\Models\WorkWeek;
use App\Notifications\ShiftSchedulePublished;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Haftalik cizelge ekrani.
 *
 * Uc isi bir arada yapiyor ve ucu de farkli kapidan geciyor:
 * GORMEK butun ekibe acik ('availability.declare'), URETMEK ve
 * YAYINLAMAK yoneticiye ('schedule.publish'), TAKAS ise herkesin
 * yalnizca kendi satiri icin.
 *
 * Yayinlamanin kritik yani randevu saatlerini DARALTMASI: bu yuzden
 * taslagin daraltmadigi ayrica olculuyor.
 */
class ScheduleScreenTest extends TestCase
{
    use RefreshDatabase;

    private WorkWeek $week;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(DeviceSeeder::class);

        Notification::fake();

        for ($weekday = 0; $weekday <= 6; $weekday++) {
            OpeningHour::updateOrCreate(
                ['weekday' => $weekday],
                ['opens_hour' => 10, 'closes_hour' => 14, 'is_closed' => false],
            );
        }

        // Pazartesi sabahi: ekran varsayilan olarak BU haftaya bakiyor
        // ve haftanin tamami henuz gelecekte - takas kurallari
        // olculebilsin diye.
        CarbonImmutable::setTestNow('2027-01-04 08:00');

        $this->week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-04'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function staff(UserRole $role = UserRole::Moderator, string $name = 'Ali'): User
    {
        return User::factory()->create(['role' => $role, 'name' => $name]);
    }

    /** @param array<int, int> $hours */
    private function free(User $user, string $date, array $hours): void
    {
        foreach ($hours as $hour) {
            StaffAvailability::create([
                'work_week_id' => $this->week->id,
                'user_id' => $user->id,
                'date' => $date,
                'hour' => $hour,
            ]);
        }

        // Gercek akista ekran ikisini birlikte yaziyor: saatler ve
        // "cevap verildi" kaydi. Test yalnizca saatleri yazsaydi
        // kisi cevap vermemis sayilirdi.
        StaffWeekResponse::record($this->week->id, $user->id);
    }

    private function shift(User $user, string $date, int $hour): ShiftAssignment
    {
        return ShiftAssignment::create([
            'work_week_id' => $this->week->id,
            'user_id' => $user->id,
            'date' => $date,
            'hour' => $hour,
        ]);
    }

    private function publish(): void
    {
        $this->week->update(['status' => WorkWeekStatus::Published, 'published_at' => now()]);
    }

    // ------------------------------------------------------------- kapi

    public function test_ogrenci_ekrani_acamaz(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/panel/cizelge')->assertForbidden();
    }

    public function test_moderator_cizelgeyi_gorebilir(): void
    {
        $this->actingAs($this->staff())->get('/panel/cizelge')->assertOk();
    }

    /**
     * Gormek ile yayinlamak ayri.
     *
     * Moderator kendi nobetini gormeli ve takas edebilmeli, ama
     * butun ekibin haftasini yayinlamamali.
     */
    public function test_moderator_cizelge_uretemez(): void
    {
        $moderator = $this->staff();

        Livewire::actingAs($moderator)
            ->test(ScheduleIndex::class)
            ->call('generate')
            ->assertForbidden();
    }

    public function test_moderator_cizelge_yayinlayamaz(): void
    {
        $this->week->update(['status' => WorkWeekStatus::Draft]);

        Livewire::actingAs($this->staff())
            ->test(ScheduleIndex::class)
            ->call('publish')
            ->assertForbidden();
    }

    public function test_yonetici_uretme_dugmesini_gorur(): void
    {
        Livewire::actingAs($this->staff(UserRole::Admin))
            ->test(ScheduleIndex::class)
            ->assertSet('weekStart', '2027-01-04')
            ->assertViewHas('canPublish', true);
    }

    public function test_moderator_uretme_dugmesini_gormez(): void
    {
        Livewire::actingAs($this->staff())
            ->test(ScheduleIndex::class)
            ->assertViewHas('canPublish', false);
    }

    // --------------------------------------------------------- uretim

    public function test_yonetici_taslak_uretir(): void
    {
        $admin = $this->staff(UserRole::Admin);
        $this->free($admin, '2027-01-04', [10, 11]);

        Livewire::actingAs($admin)
            ->test(ScheduleIndex::class)
            ->call('generate')
            ->assertSee('Taslak hazır');

        $this->assertSame(WorkWeekStatus::Draft, $this->week->fresh()->status);
        $this->assertSame(2, ShiftAssignment::count());
    }

    public function test_yayinlanmis_hafta_yeniden_uretilemez(): void
    {
        $admin = $this->staff(UserRole::Admin);
        $this->free($admin, '2027-01-04', [10]);
        $this->publish();

        Livewire::actingAs($admin)
            ->test(ScheduleIndex::class)
            ->call('generate')
            ->assertSee('yeniden üretilemez');

        $this->assertSame(0, ShiftAssignment::count());
    }

    public function test_taslak_olmadan_yayinlanamaz(): void
    {
        Livewire::actingAs($this->staff(UserRole::Admin))
            ->test(ScheduleIndex::class)
            ->call('publish')
            ->assertSee('Yayınlanacak bir taslak yok');

        $this->assertSame(WorkWeekStatus::Collecting, $this->week->fresh()->status);
    }

    public function test_yayinlamak_nobetcilere_bildirim_gonderir(): void
    {
        $admin = $this->staff(UserRole::Admin, 'Yonetici');
        $veli = $this->staff(name: 'Veli');

        $this->free($veli, '2027-01-04', [10, 11]);

        Livewire::actingAs($admin)
            ->test(ScheduleIndex::class)
            ->call('generate')
            ->call('publish');

        $this->assertSame(WorkWeekStatus::Published, $this->week->fresh()->status);
        $this->assertSame($admin->id, $this->week->fresh()->published_by);

        Notification::assertSentTo($veli, ShiftSchedulePublished::class);
        Notification::assertNotSentTo($admin, ShiftSchedulePublished::class);
    }

    // ------------------------------------------------- randevuya etkisi

    /**
     * TASLAK randevu saatlerini daraltmaz.
     *
     * Daraltsaydi yonetici taslagi inceledigi sure boyunca merkez
     * yarim kapali gorunurdu - hem de kimsenin onaylamadigi bir
     * cizelge yuzunden.
     */
    public function test_taslak_randevu_saatlerini_daraltmaz(): void
    {
        $admin = $this->staff(UserRole::Admin);
        $this->free($admin, '2027-01-04', [10]);

        Livewire::actingAs($admin)->test(ScheduleIndex::class)->call('generate');

        $this->assertSame(
            [10, 11, 12, 13],
            app(AvailabilityService::class)->openHours('2027-01-04'),
        );
    }

    /** Yayinlanan cizelge daraltir: sorumlusu olmayan saat kapali. */
    public function test_yayinlanan_cizelge_randevu_saatlerini_daraltir(): void
    {
        $admin = $this->staff(UserRole::Admin);
        $this->free($admin, '2027-01-04', [10]);

        Livewire::actingAs($admin)
            ->test(ScheduleIndex::class)
            ->call('generate')
            ->call('publish');

        $this->assertSame(
            [10],
            app(AvailabilityService::class)->openHours('2027-01-04'),
        );
    }

    // ------------------------------------------------------------ takas

    public function test_kendi_nobeti_icin_takas_teklifi_gonderilebilir(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');

        $nobet = $this->shift($ali, '2027-01-05', 10);
        $this->publish();

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->call('openSwap', $nobet->id)
            ->assertSet('swapAssignmentId', $nobet->id)
            ->set('swapTargetUserId', (string) $veli->id)
            ->call('sendSwap');

        $this->assertSame(1, ShiftSwapRequest::count());
        $this->assertSame($veli->id, ShiftSwapRequest::first()->target_user_id);
    }

    /** Baskasinin satiri icin pencere hic acilmasin. */
    public function test_baskasinin_nobeti_icin_takas_penceresi_acilmaz(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');

        $velininki = $this->shift($veli, '2027-01-05', 10);
        $this->publish();

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->call('openSwap', $velininki->id)
            ->assertSet('swapAssignmentId', null);
    }

    public function test_kisi_secilmeden_teklif_gonderilemez(): void
    {
        $ali = $this->staff(name: 'Ali');
        $nobet = $this->shift($ali, '2027-01-05', 10);
        $this->publish();

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->call('openSwap', $nobet->id)
            ->call('sendSwap')
            ->assertSee('Önce devredilecek kişiyi seç');

        $this->assertSame(0, ShiftSwapRequest::count());
    }

    /** Servisin reddi ekranda cumle olarak gorunmeli, patlamamali. */
    public function test_servisin_reddi_ekranda_gosterilir(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');

        $nobet = $this->shift($ali, '2027-01-05', 10);
        // Hafta TASLAK: takas yayinlanmamis haftada yapilamaz.
        $this->week->update(['status' => WorkWeekStatus::Draft]);

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->call('openSwap', $nobet->id)
            ->set('swapTargetUserId', (string) $veli->id)
            ->call('sendSwap')
            ->assertSee('yayınlan');

        $this->assertSame(0, ShiftSwapRequest::count());
    }

    public function test_gelen_teklif_kabul_edilince_saat_el_degistirir(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');

        $nobet = $this->shift($ali, '2027-01-05', 10);
        $this->publish();

        $request = ShiftSwapRequest::create([
            'work_week_id' => $this->week->id,
            'assignment_id' => $nobet->id,
            'requested_by' => $ali->id,
            'target_user_id' => $veli->id,
            'status' => SwapStatus::Pending,
        ]);

        Livewire::actingAs($veli)
            ->test(ScheduleIndex::class)
            ->assertViewHas('incoming', fn ($incoming) => $incoming->count() === 1)
            ->call('acceptSwap', $request->id);

        $this->assertSame($veli->id, $nobet->fresh()->user_id);
        $this->assertSame(SwapStatus::Accepted, $request->fresh()->status);
    }

    public function test_baskasina_gelen_teklif_kabul_edilemez(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');
        $can = $this->staff(name: 'Can');

        $nobet = $this->shift($ali, '2027-01-05', 10);
        $this->publish();

        $request = ShiftSwapRequest::create([
            'work_week_id' => $this->week->id,
            'assignment_id' => $nobet->id,
            'requested_by' => $ali->id,
            'target_user_id' => $veli->id,
            'status' => SwapStatus::Pending,
        ]);

        Livewire::actingAs($can)
            ->test(ScheduleIndex::class)
            ->call('acceptSwap', $request->id);

        $this->assertSame($ali->id, $nobet->fresh()->user_id);
        $this->assertSame(SwapStatus::Pending, $request->fresh()->status);
    }

    public function test_acilan_teklif_geri_cekilebilir(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');

        $nobet = $this->shift($ali, '2027-01-05', 10);
        $this->publish();

        $request = ShiftSwapRequest::create([
            'work_week_id' => $this->week->id,
            'assignment_id' => $nobet->id,
            'requested_by' => $ali->id,
            'target_user_id' => $veli->id,
            'status' => SwapStatus::Pending,
        ]);

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->assertViewHas('outgoing', fn ($outgoing) => $outgoing->count() === 1)
            ->call('cancelSwap', $request->id);

        $this->assertSame(SwapStatus::Cancelled, $request->fresh()->status);
    }

    // ----------------------------------------------------------- goruntu

    public function test_izgara_yalnizca_kendi_haftasinin_nobetlerini_gosterir(): void
    {
        $ali = $this->staff(name: 'Ali');

        $this->shift($ali, '2027-01-05', 10);

        $gelecek = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));
        ShiftAssignment::create([
            'work_week_id' => $gelecek->id,
            'user_id' => $ali->id,
            'date' => '2027-01-11',
            'hour' => 12,
        ]);

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->assertViewHas('cells', fn (array $cells) => array_keys($cells) === ['2027-01-05'])
            ->call('goToWeek', 1)
            ->assertViewHas('cells', fn (array $cells) => array_keys($cells) === ['2027-01-11']);
    }

    /**
     * Dagilim paneli: kim kac saat aldi.
     *
     * Izgaraya bakarak saymak mumkun degil; cizelgenin adil olup
     * olmadigi ancak boyle gorunuyor.
     */
    public function test_dagilim_kisi_basina_saat_sayisini_gosterir(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');

        $this->shift($ali, '2027-01-05', 10);
        $this->shift($ali, '2027-01-05', 11);
        $this->shift($veli, '2027-01-06', 10);

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->assertViewHas('load', fn (array $load) => $load === [
                ['name' => 'Ali', 'hours' => 2],
                ['name' => 'Veli', 'hours' => 1],
            ]);
    }

    /**
     * Bos saatini girmemis personel yayinlamadan once gorunmeli.
     *
     * Eksik kalan saatlerin sebebi cogunlukla formu doldurmamis biri;
     * yoneticinin bakacagi ilk yer bu.
     */
    public function test_bos_saatini_girmeyenler_listelenir(): void
    {
        $ali = $this->staff(UserRole::Admin, 'Ali');
        $veli = $this->staff(name: 'Veli');

        $this->free($ali, '2027-01-04', [10]);

        Livewire::actingAs($ali)
            ->test(ScheduleIndex::class)
            ->assertViewHas('silent', fn ($silent) => $silent->pluck('name')->all() === ['Veli']);
    }

    public function test_takas_secenekleri_yalnizca_yayinlanmis_haftada_dolu(): void
    {
        $ali = $this->staff(name: 'Ali');
        $veli = $this->staff(name: 'Veli');

        $this->shift($ali, '2027-01-05', 10);
        $this->shift($veli, '2027-01-05', 11);

        $component = Livewire::actingAs($ali)->test(ScheduleIndex::class);

        $component->assertViewHas('swapOptions', []);

        $this->publish();

        $component->call('goToWeek', 0)->assertViewHas(
            'swapOptions',
            fn (array $options) => count($options) === 1
                && $options[0]['name'] === 'Veli'
                && count($options[0]['shifts']) === 1,
        );
    }
}
