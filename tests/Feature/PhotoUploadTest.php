<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\Photos\Index;
use App\Models\Photo;
use App\Models\User;
use App\Services\ImageUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    /** Icine PHP kodu gomulmus, gecerli bir JPEG. */
    private function zehirliGorsel(): UploadedFile
    {
        $gd = imagecreatetruecolor(60, 40);

        ob_start();
        imagejpeg($gd);
        $jpeg = (string) ob_get_clean();
        imagedestroy($gd);

        $yol = tempnam(sys_get_temp_dir(), 'zehir').'.jpg';
        file_put_contents($yol, $jpeg."\n<?php echo 'ele gecirildi'; ?>");

        return new UploadedFile($yol, 'masum.jpg', 'image/jpeg', null, true);
    }

    // --------------------------------------------------------- yukleme

    public function test_yonetici_fotograf_yukler(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('upload', UploadedFile::fake()->image('merkez.jpg', 800, 600))
            ->set('caption', 'Turnuva alanı')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Fotoğraf yüklendi');

        $photo = Photo::first();

        $this->assertNotNull($photo);
        $this->assertSame('Turnuva alanı', $photo->caption);
        Storage::disk('public')->assertExists($photo->path);

        $this->assertDatabaseHas('activity_logs', ['action' => 'photo.uploaded']);
    }

    public function test_ogrenci_galeri_paneline_giremez(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/panel/galeri')->assertForbidden();
    }

    // -------------------------------------------------------- guvenlik

    /**
     * Dosya adi KULLANICIDAN GELMEZ. Gelen ad "../../.env" ya da "x.php"
     * olabilir; kendi urettigimiz ad bu sinifi tamamen kapatir.
     */
    public function test_dosya_adi_kullanicidan_alinmaz(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('upload', UploadedFile::fake()->image('../../gizli.php.jpg', 400, 300))
            ->call('save')
            ->assertHasNoErrors();

        $path = Photo::first()->path;

        $this->assertStringStartsWith('photos/', $path);
        $this->assertStringEndsWith('.jpg', $path);
        $this->assertStringNotContainsString('gizli', $path);
        $this->assertStringNotContainsString('..', $path);
    }

    /**
     * Asil koruma: dosya oldugu gibi saklanmaz, GD ile yeniden yazilir.
     * Icine gomulmus PHP kodu cikti dosyasinda bulunmamali.
     */
    public function test_gomulu_kod_yeniden_kodlamada_elenir(): void
    {
        $uploader = app(ImageUploader::class);

        $path = $uploader->store($this->zehirliGorsel());

        $icerik = Storage::disk('public')->get($path);

        $this->assertStringNotContainsString('<?php', $icerik);
        $this->assertStringNotContainsString('ele gecirildi', $icerik);

        // Cikti gercekten gecerli bir JPEG olmali
        $this->assertSame('image/jpeg', Storage::disk('public')->mimeType($path));
    }

    public function test_gorsel_olmayan_dosya_reddedilir(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('upload', UploadedFile::fake()->create('belge.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasErrors('upload');

        $this->assertSame(0, Photo::count());
    }

    public function test_cok_buyuk_dosya_reddedilir(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('upload', UploadedFile::fake()->image('dev.jpg')->size(6000))
            ->call('save')
            ->assertHasErrors('upload');

        $this->assertSame(0, Photo::count());
    }

    public function test_buyuk_gorsel_kuculutulur(): void
    {
        $uploader = app(ImageUploader::class);

        $path = $uploader->store(UploadedFile::fake()->image('buyuk.jpg', 2560, 1920));

        [$genislik, $yukseklik] = getimagesizefromstring(Storage::disk('public')->get($path));

        $this->assertSame(1920, $genislik);
        $this->assertSame(1440, $yukseklik, 'En boy orani korunmali');
    }

    public function test_kucuk_gorsel_buyutulmez(): void
    {
        $uploader = app(ImageUploader::class);

        $path = $uploader->store(UploadedFile::fake()->image('kucuk.jpg', 600, 400));

        [$genislik] = getimagesizefromstring(Storage::disk('public')->get($path));

        $this->assertSame(600, $genislik);
    }

    /**
     * Bellege sigmayacak bir gorsel, PHP'yi oldurmek yerine temiz bir
     * istisnayla reddedilmeli. Bellek bitiminde olusan "fatal error"
     * yakalanamaz: surec oler, kullanici bos bir hata sayfasi gorur.
     */
    public function test_bellek_kontrolu_devasa_gorselleri_eler(): void
    {
        $uploader = app(ImageUploader::class);

        // 20000x20000 = 400 megapiksel, GD'de ~1,6 GB eder
        $this->assertFalse($uploader->fitsInMemory(20000, 20000));

        // Siradan bir telefon fotografi gecmeli
        $this->assertTrue($uploader->fitsInMemory(1600, 1200));
    }

    // ---------------------------------------------------------- yonetim

    public function test_silme_dosyayi_da_kaldirir(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('upload', UploadedFile::fake()->image('merkez.jpg'))
            ->call('save');

        $photo = Photo::first();
        $path = $photo->path;

        Storage::disk('public')->assertExists($path);

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('delete', $photo->id)
            ->assertSee('silindi');

        $this->assertSame(0, Photo::count());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_gizlenen_fotograf_galeride_gorunmez(): void
    {
        $photo = Photo::create([
            'path' => 'photos/test.jpg',
            'caption' => 'GIZLI FOTOGRAF',
            'sort_order' => 1,
            'is_active' => false,
            'uploaded_by' => $this->admin->id,
        ]);

        $this->assertSame(0, Photo::visible()->count());

        $this->actingAs($this->admin)
            ->get('/galeri')
            ->assertOk()
            ->assertDontSee('GIZLI FOTOGRAF');

        $photo->update(['is_active' => true]);

        $this->actingAs($this->admin)
            ->get('/galeri')
            ->assertSee('GIZLI FOTOGRAF');
    }

    public function test_siralama_degistirilebilir(): void
    {
        $ilk = Photo::create(['path' => 'photos/a.jpg', 'sort_order' => 1, 'is_active' => true]);
        $ikinci = Photo::create(['path' => 'photos/b.jpg', 'sort_order' => 2, 'is_active' => true]);

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('move', $ikinci->id, -1);

        $this->assertSame(1, $ikinci->refresh()->sort_order);
        $this->assertSame(2, $ilk->refresh()->sort_order);
    }
}
