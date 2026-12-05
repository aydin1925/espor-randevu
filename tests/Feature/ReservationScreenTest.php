<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Reservations\Create;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ReservationScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private string $today;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        // Saati sabitle ki "gecmis saat secilemez" kurali deterministik olsun
        $this->travelTo(CarbonImmutable::parse('today')->setTime(8, 0));

        // Bu sinif ekran kurallarini sinar, bildirimleri degil.
        Queue::fake();

        $this->student = User::factory()->create(['role' => UserRole::Student]);
        $this->today = CarbonImmutable::now()->toDateString();
    }

    public function test_ogrenci_randevu_ekranini_gorur(): void
    {
        $this->actingAs($this->student)
            ->get('/randevu')
            ->assertOk()
            ->assertSee('Randevu al');
    }

    public function test_giris_yapmamis_kullanici_yonlendirilir(): void
    {
        $this->get('/randevu')->assertRedirect();
    }

    public function test_bir_saate_tiklamak_tek_saatlik_secim_yapar(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 20)
            ->assertSet('startsAt', $this->today.' 20:00:00')
            ->assertSet('endsAt', $this->today.' 21:00:00');
    }

    public function test_sonraki_saate_tiklamak_araligi_uzatir(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 20)
            ->call('selectHour', $this->today, 22)
            ->assertSet('startsAt', $this->today.' 20:00:00')
            ->assertSet('endsAt', $this->today.' 23:00:00');
    }

    public function test_secimin_icine_tiklamak_secimi_sifirlar(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 20)
            ->call('selectHour', $this->today, 23)
            ->call('selectHour', $this->today, 21)   // secimin icinde
            ->assertSet('startsAt', $this->today.' 21:00:00')
            ->assertSet('endsAt', $this->today.' 22:00:00');
    }

    public function test_en_uzun_sure_asilinca_uyarir(): void
    {
        Setting::put('max_reservation_hours', 6);

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 10)
            ->call('selectHour', $this->today, 17)   // 8 saat olurdu
            ->assertSet('endsAt', $this->today.' 11:00:00')
            ->assertSee('en fazla 6 saat');
    }

    public function test_gecmis_saat_secilemez(): void
    {
        // Saat 08:00'e sabitlendi; 06:00 gecmiste
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 6)
            ->assertSet('startsAt', null);
    }

    public function test_yeterli_cihaz_yoksa_saat_secilemez(): void
    {
        // 10 bilgisayar var; 11 kisi icin hicbir saat secilemez
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->set('personCount', 11)
            ->call('selectHour', $this->today, 20)
            ->assertSet('startsAt', null);
    }

    public function test_cihaz_turu_degisince_secim_temizlenir(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 20)
            ->set('deviceType', 'console')
            ->assertSet('startsAt', null)
            ->assertSet('endsAt', null);
    }

    public function test_kisi_sayisi_grup_formunu_olusturur(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->set('personCount', 3)
            ->assertCount('people', 2);   // kendisi haric 2 kisi
    }

    public function test_grup_randevusu_olusturulur(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->set('personCount', 2)
            ->call('selectHour', $this->today, 20)
            ->call('selectHour', $this->today, 21)
            ->set('people.0.first_name', 'Mehmet')
            ->set('people.0.last_name', 'Yilmaz')
            ->set('people.0.department', 'Bilgisayar Muh.')
            ->set('people.0.phone', '05550001122')
            ->set('rulesAccepted', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Talebin alındı');

        $reservation = Reservation::first();

        $this->assertSame(2, $reservation->person_count);
        $this->assertSame(2, $reservation->device_count);
        $this->assertSame(4, $reservation->slots()->count());  // 2 cihaz x 2 saat
        $this->assertCount(1, $reservation->people);
    }

    public function test_eksik_kisi_bilgisi_dogrulamada_takilir(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->set('personCount', 2)
            ->call('selectHour', $this->today, 20)
            ->set('rulesAccepted', true)
            ->call('submit')
            ->assertHasErrors(['people.0.first_name', 'people.0.last_name', 'people.0.phone']);

        $this->assertSame(0, Reservation::count());
    }

    /**
     * Kural onayi ekranda dugmeyi kapatiyor ama dugme bir kolayliktir.
     * Livewire metodu tarayicidan dogrudan cagrilabildigi icin sunucu
     * tarafinin da reddetmesi gerekir; bu test onu tutuyor.
     */
    public function test_kurallar_onaylanmadan_gonderilemez(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 20)
            ->call('submit')
            ->assertSee('kullanım kurallarını onayla');

        $this->assertSame(0, Reservation::count());
    }

    /** Onay HANGI metne verildi? Kural degisirse eskisi gecerli sayilmamali. */
    public function test_onaylanan_kural_surumu_randevuya_yazilir(): void
    {
        config()->set('espor.rules_version', '3.7');

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectHour', $this->today, 20)
            ->set('rulesAccepted', true)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('3.7', Reservation::first()->rules_version);
    }

    /** Gun seridi disindaki tarihler kabul edilmemeli. */
    public function test_serit_disindaki_gun_secilemez(): void
    {
        $uzak = CarbonImmutable::now()->addDays(30)->toDateString();
        $dun = CarbonImmutable::now()->subDay()->toDateString();

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('selectDay', $uzak)
            ->assertSet('date', $this->today)
            ->call('selectDay', $dun)
            ->assertSet('date', $this->today);
    }

    /**
     * Gun seridi 7 gunu birden gosteriyor. Doluluk hesabi gun basina
     * sorgu atmaya baslarsa ekran her tiklamada yavaslar; bu test o
     * gerilemeyi yakalar.
     *
     * Belirli bir SAYI beklemiyor, sayinin GUN SAYISINDAN BAGIMSIZ
     * olmasini bekliyor. Onceden "4" yaziliydi; sisteme sabit maliyetli
     * yeni bir kaynak (ana salter) eklenince kirilan sey testin kendi
     * sihirli sayisiydi, olcmek istedigi davranis degil.
     */
    public function test_gun_seridi_sabit_sayida_sorgu_atar(): void
    {
        $sorgular = 0;
        \Illuminate\Support\Facades\DB::listen(function () use (&$sorgular): void {
            $sorgular++;
        });

        // Her olcum KENDI servisiyle: servis sorgu sonuclarini kendi
        // icinde onbellege aliyor, ayni ornekle ikinci olcum sifir cikardi.
        $olc = function (int $gunSayisi) use (&$sorgular): int {
            $sorgular = 0;

            (new \App\Services\AvailabilityService)->dayLoad(
                collect(range(0, $gunSayisi - 1))
                    ->map(fn (int $i): string => CarbonImmutable::now()->addDays($i)->toDateString())
                    ->all(),
                \App\Enums\DeviceType::Pc,
            );

            return $sorgular;
        };

        $birGun = $olc(1);
        $yediGun = $olc(7);

        $this->assertSame($birGun, $yediGun, 'dayLoad gun basina sorgu atmamali');

        // Ust sinir: "esit ama ikisi de 50" durumunu da yakalamak icin.
        $this->assertLessThanOrEqual(8, $yediGun, 'dayLoad sorgu sayisi beklenenden yuksek');
    }

    public function test_saat_secilmeden_gonderilemez(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->call('submit')
            ->assertSee('Önce bir saat aralığı seç');

        $this->assertSame(0, Reservation::count());
    }

    public function test_cakisma_olursa_form_verisi_korunur(): void
    {
        // PlayStation tek cihaz: once baskasi alsin
        $digerOgrenci = User::factory()->create(['role' => UserRole::Student]);

        app(\App\Services\ReservationService::class)->create($digerOgrenci, [
            'starts_at' => $this->today.' 20:00:00',
            'ends_at' => $this->today.' 21:00:00',
            'device_type' => 'console',
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);

        $component = Livewire::actingAs($this->student)
            ->test(Create::class)
            ->set('deviceType', 'console')
            ->set('personCount', 2)
            ->set('people.0.first_name', 'Ayse')
            ->set('people.0.last_name', 'Kaya');

        // Ekranin bilmedigi bir sekilde dolu saati zorla: bilesen durumunu
        // dogrudan ayarliyoruz, tipki tarayici isteginin degistirilmesi gibi
        $component->set('startsAt', $this->today.' 20:00:00')
            ->set('endsAt', $this->today.' 21:00:00')
            ->call('submit');

        $this->assertSame(0, Reservation::where('user_id', $this->student->id)->count());

        // Girilen bilgiler kaybolmamali
        $component->assertSet('people.0.first_name', 'Ayse')
            ->assertSet('people.0.last_name', 'Kaya');
    }
}
