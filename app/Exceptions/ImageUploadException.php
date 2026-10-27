<?php

namespace App\Exceptions;

use RuntimeException;

class ImageUploadException extends RuntimeException
{
    public static function unsupportedType(): self
    {
        return new self('Yalnızca JPG, PNG ve WEBP görseller yüklenebilir.');
    }

    public static function notAnImage(): self
    {
        return new self('Dosya okunamadı. Geçerli bir görsel olduğundan emin ol.');
    }

    public static function tooLargeToProcess(): self
    {
        return new self('Görsel çok büyük. Lütfen daha küçük çözünürlüklü bir fotoğraf yükle.');
    }
}
