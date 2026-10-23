<?php

namespace Tests\Feature;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Exceptions\ReservationException;
use App\Models\CalendarBlock;
use App\Models\Device;
use App\Models\OpeningHour;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Setting;
use App\Models\User;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private CarbonImmutable $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        // Bu sinif randevu KURALLARINI sinar, bildirimleri degil.
        // Kuyrugu sahte tutmak testi hem hizlandirir hem de konusuna odakli kilar.
        Queue::fake();

        $this->service = app(ReservationService::class);
        $this->tomorrow = CarbonImmutable::parse('tomorrow')->setTime(10, 0);
    }

    private function student(): User
    {
        return User::factory()->create(['role' => UserRole::Student]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'starts_at' => $this->tomorrow,
            'ends_at' => $this->tomorrow->addHours(3),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ], $overrides);
    }

    public function test_randevu_olusturulur_ve_slotlar_yazilir(): void
    {
        $student = $this->student();

        $reservation = $this->service->create($student, $this->payload([
            'device_count' => 2,
        ]));

        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertSame(3, $reservation->hourCount());

        // 2 cihaz x 3 saat = 6 satir
        $this->assertSame(6, $reservation->slots()->count());

        // iki farkli cihaza atanmis olmali
        $this->assertSame(2, $reservation->slots()->distinct()->count('device_id'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'reservation.created',
            'user_id' => $student->id,
        ]);
    }

    public function test_bekleyen_talep_omru_ayardan_okunur(): void
    {
        Setting::put('pending_expire_hours', 12);

        $reservation = $this->service->create($this->student(), $this->payload());

        $this->assertNotNull($reservation->expires_at);
        $this->assertEqualsWithDelta(
            12,
            now()->diffInHours($reservation->expires_at),
            0.1,
        );
    }

    public function test_gece_yarisini_gecen_randevu_iki_tarihe_dagilir(): void
    {
        $startsAt = CarbonImmutable::parse('tomorrow')->setTime(23, 0);

        $reservation = $this->service->create($this->student(), $this->payload([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHours(3), // ertesi gun 02:00
        ]));

        $slots = $reservation->slots()->orderBy('date')->orderBy('hour')->get();

        $this->assertCount(3, $slots);
        $this->assertSame([23, 0, 1], $slots->pluck('hour')->all());
        $this->assertSame(
            2,
            $slots->pluck('date')->map->toDateString()->unique()->count(),
            'Randevu iki ayri tarihe dagilmaliydi',
        );
    }

    public function test_tum_cihazlar_doluyken_talep_reddedilir(): void
    {
        // 10 bilgisayarin hepsini ayni saat araligi icin doldur
        for ($i = 0; $i < 10; $i++) {
            $this->service->create($this->student(), $this->payload());
        }

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('boş değil');

        $this->service->create($this->student(), $this->payload());
    }

    public function test_veritabani_ayni_cihaza_ayni_saati_iki_kez_yazdirmaz(): void
    {
        $reservation = $this->service->create($this->student(), $this->payload());
        $slot = $reservation->slots()->first();

        $this->expectException(QueryException::class);

        // Servisi atlayip dogrudan ayni kombinasyonu yazmayi dene
        ReservationSlot::create([
            'reservation_id' => $reservation->id,
            'device_id' => $slot->device_id,
            'date' => $slot->date->toDateString(),
            'hour' => $slot->hour,
        ]);
    }

    public function test_merkez_kapaliyken_randevu_alinamaz(): void
    {
        $weekday = $this->tomorrow->dayOfWeek;

        OpeningHour::where('weekday', $weekday)->update(['is_closed' => true]);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('merkez kapalı');

        $this->service->create($this->student(), $this->payload());
    }

    public function test_takvim_kapanisi_randevuyu_engeller(): void
    {
        CalendarBlock::create([
            'device_id' => null, // tum merkez
            'starts_on' => $this->tomorrow->toDateString(),
            'ends_on' => $this->tomorrow->toDateString(),
            'starts_hour' => null,
            'ends_hour' => null,
            'reason' => 'Turnuva',
        ]);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('merkez kapalı');

        $this->service->create($this->student(), $this->payload());
    }

    public function test_bakimdaki_cihaz_atlanir(): void
    {
        // PC-01 haric butun bilgisayarlari bakima al
        Device::where('type', DeviceType::Pc)
            ->where('code', '!=', 'PC-01')
            ->update(['status' => DeviceStatus::Maintenance]);

        $reservation = $this->service->create($this->student(), $this->payload());

        $this->assertSame('PC-01', $reservation->slots()->first()->device->code);
    }

    public function test_tek_bos_cihaz_varken_iki_cihazlik_talep_reddedilir(): void
    {
        Device::where('type', DeviceType::Pc)
            ->where('code', '!=', 'PC-01')
            ->update(['status' => DeviceStatus::Maintenance]);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('boş değil');

        $this->service->create($this->student(), $this->payload(['device_count' => 2]));
    }

    public function test_gunluk_kota_asilamaz(): void
    {
        Setting::put('daily_quota_hours', 2);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('randevu hakkını');

        $this->service->create($this->student(), $this->payload()); // 3 saat
    }

    public function test_kota_onceki_randevulari_da_sayar(): void
    {
        Setting::put('daily_quota_hours', 4);
        Setting::put('max_reservation_hours', 6);

        $student = $this->student();

        $this->service->create($student, $this->payload([
            'starts_at' => $this->tomorrow,
            'ends_at' => $this->tomorrow->addHours(3),
        ]));

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('randevu hakkını');

        // ayni gun 2 saat daha => toplam 5 > 4
        $this->service->create($student, $this->payload([
            'starts_at' => $this->tomorrow->addHours(5),
            'ends_at' => $this->tomorrow->addHours(7),
        ]));
    }

    public function test_en_uzun_sure_asilamaz(): void
    {
        Setting::put('max_reservation_hours', 6);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('en fazla 6 saat');

        $this->service->create($this->student(), $this->payload([
            'ends_at' => $this->tomorrow->addHours(7),
        ]));
    }

    public function test_gecmis_saate_randevu_alinamaz(): void
    {
        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('Geçmiş');

        $this->service->create($this->student(), $this->payload([
            'starts_at' => CarbonImmutable::parse('yesterday')->setTime(10, 0),
            'ends_at' => CarbonImmutable::parse('yesterday')->setTime(13, 0),
        ]));
    }

    public function test_tam_saat_disinda_randevu_alinamaz(): void
    {
        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('tam saat');

        $this->service->create($this->student(), $this->payload([
            'starts_at' => $this->tomorrow->setTime(10, 17),
            'ends_at' => $this->tomorrow->setTime(13, 43),
        ]));
    }

    public function test_grup_randevusunda_kisi_bilgileri_kaydedilir(): void
    {
        $reservation = $this->service->create($this->student(), $this->payload([
            'device_count' => 3,
            'person_count' => 3,
            'people' => [
                ['first_name' => 'Mehmet', 'last_name' => 'Yilmaz', 'department' => 'Bilgisayar Muh.'],
                ['first_name' => 'Ayse', 'last_name' => 'Kaya', 'department' => 'Elektrik Muh.', 'is_external' => false],
            ],
        ]));

        $this->assertCount(2, $reservation->people);
        $this->assertSame('Mehmet Yilmaz', $reservation->people->first()->fullName());
    }

    public function test_kisi_sayisi_girilen_bilgilerle_uyusmazsa_reddedilir(): void
    {
        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('2 kişinin bilgisini');

        $this->service->create($this->student(), $this->payload([
            'device_count' => 3,
            'person_count' => 3,
            'people' => [
                ['first_name' => 'Mehmet', 'last_name' => 'Yilmaz'],
            ],
        ]));
    }

    public function test_playstation_kapasitesi_kisi_sayisini_sinirlar(): void
    {
        // PS-01 kapasitesi 4; 5 kisi icin yetmemeli
        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('kişiliktir');

        $this->service->create($this->student(), $this->payload([
            'device_type' => DeviceType::Console,
            'device_count' => 1,
            'person_count' => 5,
            'people' => [
                ['first_name' => 'A', 'last_name' => 'A'],
                ['first_name' => 'B', 'last_name' => 'B'],
                ['first_name' => 'C', 'last_name' => 'C'],
                ['first_name' => 'D', 'last_name' => 'D'],
            ],
        ]));
    }

    public function test_playstationda_dort_kisi_kabul_edilir(): void
    {
        $reservation = $this->service->create($this->student(), $this->payload([
            'device_type' => DeviceType::Console,
            'device_count' => 1,
            'person_count' => 4,
            'people' => [
                ['first_name' => 'A', 'last_name' => 'A'],
                ['first_name' => 'B', 'last_name' => 'B'],
                ['first_name' => 'C', 'last_name' => 'C'],
            ],
        ]));

        $this->assertSame('PS-01', $reservation->slots()->first()->device->code);
        $this->assertSame(4, $reservation->person_count);
    }

    public function test_basarisiz_talep_yarim_kayit_birakmaz(): void
    {
        Setting::put('daily_quota_hours', 24);

        // Butun bilgisayarlari doldur
        for ($i = 0; $i < 10; $i++) {
            $this->service->create($this->student(), $this->payload());
        }

        $reservationCount = Reservation::count();
        $slotCount = ReservationSlot::count();

        try {
            $this->service->create($this->student(), $this->payload());
        } catch (ReservationException) {
            // beklenen
        }

        $this->assertSame($reservationCount, Reservation::count(), 'Basarisiz talep randevu kaydi birakmis');
        $this->assertSame($slotCount, ReservationSlot::count(), 'Basarisiz talep slot kaydi birakmis');
    }
}
