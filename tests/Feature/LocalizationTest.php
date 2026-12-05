<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * View'larda dogrudan Turkce yazilmis, cevrilmesine gerek olmayan
     * anahtarlar. Yeni bir Turkce anahtar eklenirse buraya yazilir;
     * boylece "unuttum" ile "bilerek Turkce" ayrimi acik kalir.
     *
     * @var array<int, string>
     */
    private const ZATEN_TURKCE = [
        'Menü',
        'Yönetim',
        'Randevu al',
        'Randevularım',
        'Randevular',
        'Cihazlar',
        'Takvim',
        'Duyurular',
        'Galeri',
        'Galeri yönetimi',
        'Geri bildirimler',
        'Kullanıcılar',
        'Sistem ayarları',
        'Boş saatlerim',
        'Nöbet çizelgesi',
        'Aydınlatma metni',
        'E-posta adresi',
    ];

    public function test_uygulama_dili_turkce(): void
    {
        $this->assertSame('tr', config('app.locale'));
    }

    public function test_giris_ekrani_turkce(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Giriş yap')
            ->assertSee('Beni hatırla')
            ->assertDontSee('Remember me')
            ->assertDontSee('Log in to your account');
    }

    public function test_kayit_ekrani_turkce(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Hesap oluştur')
            ->assertDontSee('Create an account');
    }

    public function test_dogrulama_mesajlari_turkce(): void
    {
        $this->post('/register', ['name' => '', 'email' => ''])
            ->assertSessionHasErrors();

        $errors = session('errors')->getBag('default');

        $this->assertStringContainsString('zorunludur', $errors->first('name'));
        $this->assertStringContainsString('e-posta adresi', $errors->first('email'));
    }

    public function test_yanlis_sifre_mesaji_turkce(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'yanlis-sifre'])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'eşleşen bir hesap bulunamadı',
            session('errors')->getBag('default')->first('email'),
        );
    }

    /**
     * Bekci testi: view'lardaki her ceviri anahtari ya sozlukte olmali
     * ya da bilerek Turkce yazilmis olmali.
     *
     * Yeni bir ekran eklenip Ingilizce metin birakilirsa bu test duser.
     * Ingilizce bir arayuz, ogrencinin gordugu ilk seyin yabanci olmasi
     * demek; gozden kacmasi kolay, duzeltmesi zor bir eksiklik.
     */
    public function test_cevrilmemis_metin_kalmadi(): void
    {
        $sozluk = json_decode((string) file_get_contents(lang_path('tr.json')), true);

        $this->assertIsArray($sozluk, 'lang/tr.json gecerli JSON degil');

        $eksikler = [];

        foreach ($this->viewDosyalari() as $dosya) {
            $icerik = (string) file_get_contents($dosya);

            // Kacirilmis kesme isaretini de yakala: __('Don\'t have ...')
            // Onceki desen ilk tirnakta duruyordu ve boyle anahtarlari
            // hic gormuyordu - testin kendi kor noktasiydi.
            preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'\)/", $icerik, $eslesmeler);

            foreach ($eslesmeler[1] as $anahtar) {
                $anahtar = str_replace("\\'", "'", $anahtar);

                if (isset($sozluk[$anahtar]) || in_array($anahtar, self::ZATEN_TURKCE, true)) {
                    continue;
                }

                $eksikler[$anahtar] = basename($dosya);
            }
        }

        $this->assertSame([], $eksikler, sprintf(
            "Cevrilmemis metinler var. lang/tr.json dosyasina ekle:\n%s",
            collect($eksikler)->map(fn ($dosya, $anahtar) => "  \"{$anahtar}\"  ({$dosya})")->implode("\n"),
        ));
    }

    /** @return array<int, string> */
    private function viewDosyalari(): array
    {
        $dosyalar = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views')),
        );

        foreach ($iterator as $dosya) {
            if ($dosya->isFile() && str_ends_with($dosya->getFilename(), '.blade.php')) {
                $dosyalar[] = $dosya->getPathname();
            }
        }

        return $dosyalar;
    }
}
