<?php

namespace App\Services;

use App\Exceptions\ImageUploadException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Yuklenen gorseli guvenli hale getirip saklar.
 *
 * Temel ilke: yuklenen dosya OLDUGU GIBI SAKLANMAZ. GD ile okunup
 * yeniden yazilir. Bunun anlami su: cikti, PHP'nin kendi urettigi bir
 * JPEG'dir. Dosyanin icine gizlenmis her sey - PHP kodu, betik, EXIF
 * verisi - yeniden kodlama sirasinda elenir.
 *
 * Neden uzanti ve MIME kontrolu yetmez: ikisi de kandirilabilir. Bir
 * dosya hem gecerli bir JPEG basligi tasiyip hem icinde PHP kodu
 * barindirabilir (polyglot dosya). Uzantiya bakan bir sunucu onu
 * calistirabilir. Yeniden kodlama bu ihtimali tamamen ortadan kaldirir.
 *
 * Yan fayda: EXIF verisi de silinir. Telefonla cekilmis bir fotograf
 * icinde KONUM bilgisi tasir; galeriye koyulan bir fotografin merkezin
 * koordinatlarini sizdirmasi gerekmez.
 */
class ImageUploader
{
    private const MAX_WIDTH = 1920;

    private const QUALITY = 82;

    /** @var array<int, string> */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return string  public diskindeki yol
     *
     * @throws ImageUploadException
     */
    public function store(UploadedFile $file, string $directory = 'photos'): string
    {
        $mime = (string) $file->getMimeType();

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ImageUploadException::unsupportedType();
        }

        $path = (string) $file->getRealPath();

        // Boyutu ACMADAN once oku: getimagesize yalnizca dosya basligini
        // okur, goruntuyu bellege almaz.
        $info = @getimagesize($path);

        if ($info === false) {
            throw ImageUploadException::notAnImage();
        }

        $this->assertFitsInMemory((int) $info[0], (int) $info[1]);

        $image = $this->read($path, $mime);

        if ($image === null) {
            throw ImageUploadException::notAnImage();
        }

        $image = $this->resize($image);

        // Dosya adi KULLANICIDAN GELMEZ. Gelen ad "../../.env" ya da
        // "x.php" olabilir; kendi urettigimiz ad bu sinifi kapatir.
        $target = $directory.'/'.Str::uuid()->toString().'.jpg';

        ob_start();
        imagejpeg($image, null, self::QUALITY);
        $contents = (string) ob_get_clean();

        imagedestroy($image);

        Storage::disk('public')->put($target, $contents);

        return $target;
    }

    /**
     * Gorsel bellege sigacak mi?
     *
     * GD, goruntuyu piksel basina 4 bayt olarak acar: 4000x3000'lik
     * siradan bir telefon fotografi ~48 MB eder. Kaynak ve hedef ayni
     * anda bellekte durdugu icin gercek ihtiyac daha da fazla.
     *
     * Bu kontrol olmadan bellek bitiminde PHP "fatal error" verir - bu
     * yakalanabilir bir istisna DEGILDIR, surec oldugu gibi oler ve
     * kullanici bos bir hata sayfasi gorur. Onceden olcup temiz bir
     * mesaj vermek tek dogru yol.
     */
    public function fitsInMemory(int $width, int $height): bool
    {
        $limit = $this->memoryLimitBytes();

        if ($limit <= 0) {
            return true; // sinirsiz
        }

        // kaynak + hedef + GD'nin kendi payi
        $needed = $width * $height * 4 * 2.2;

        // TOPLAM sinira degil KALAN bellege bakilir: istek buraya
        // gelene kadar Laravel'in kendisi zaten bellek kullanmis olur.
        $available = $limit - memory_get_usage(true);

        return $needed <= $available * 0.8;
    }

    private function assertFitsInMemory(int $width, int $height): void
    {
        if (! $this->fitsInMemory($width, $height)) {
            throw ImageUploadException::tooLargeToProcess();
        }
    }

    private function memoryLimitBytes(): int
    {
        $limit = trim((string) ini_get('memory_limit'));

        if ($limit === '' || $limit === '-1') {
            return 0;
        }

        $birim = strtolower(substr($limit, -1));
        $sayi = (int) $limit;

        return match ($birim) {
            'g' => $sayi * 1024 * 1024 * 1024,
            'm' => $sayi * 1024 * 1024,
            'k' => $sayi * 1024,
            default => $sayi,
        };
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function read(string $path, string $mime): ?\GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };

        return $image instanceof \GdImage ? $image : null;
    }

    private function resize(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        // Seffaf PNG'yi JPEG'e cevirirken arka plan siyah kalmasin
        $canvasWidth = $width > self::MAX_WIDTH ? self::MAX_WIDTH : $width;
        $canvasHeight = (int) round($height * ($canvasWidth / $width));

        $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));

        imagecopyresampled(
            $canvas, $image,
            0, 0, 0, 0,
            $canvasWidth, $canvasHeight, $width, $height,
        );

        imagedestroy($image);

        return $canvas;
    }
}
