<?php

namespace App\Livewire\Admin\Photos;

use App\Exceptions\ImageUploadException;
use App\Models\Photo;
use App\Models\Reservation;
use App\Services\ActivityLogger;
use App\Services\ImageUploader;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Galeri')]
class Index extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public ?TemporaryUploadedFile $upload = null;

    public string $caption = '';

    public string $message = '';

    public string $errorMessage = '';

    public function save(ImageUploader $uploader, ActivityLogger $logger): void
    {
        $this->authorize('viewAny', Reservation::class);

        $this->message = '';
        $this->errorMessage = '';

        $this->validate([
            // Bu kurallar ILK eleme. Asil koruma ImageUploader icindeki
            // yeniden kodlama; buradaki kontroller kullaniciya hizli ve
            // anlasilir bir hata vermek icin.
            'upload' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:150'],
        ], attributes: [
            'upload' => 'görsel',
            'caption' => 'açıklama',
        ]);

        try {
            $path = $uploader->store($this->upload);
        } catch (ImageUploadException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $photo = Photo::create([
            'path' => $path,
            'caption' => $this->caption !== '' ? $this->caption : null,
            'sort_order' => (int) Photo::max('sort_order') + 1,
            'is_active' => true,
            'uploaded_by' => Auth::id(),
        ]);

        $logger->log(
            action: 'photo.uploaded',
            subject: $photo,
            description: 'Galeriye fotograf eklendi.',
            actor: Auth::user(),
        );

        $this->reset('upload', 'caption');
        $this->message = 'Fotoğraf yüklendi.';
    }

    public function toggle(int $photoId, ActivityLogger $logger): void
    {
        $this->authorize('viewAny', Reservation::class);

        $photo = Photo::findOrFail($photoId);
        $photo->update(['is_active' => ! $photo->is_active]);

        $logger->log(
            action: 'photo.toggled',
            subject: $photo,
            description: 'Fotograf '.($photo->is_active ? 'yayina alindi' : 'yayindan kaldirildi').'.',
            actor: Auth::user(),
        );

        $this->message = $photo->is_active ? 'Fotoğraf yayına alındı.' : 'Fotoğraf yayından kaldırıldı.';
    }

    /** Silme hem kaydi hem DOSYAYI kaldirir, yoksa diskte coplenir. */
    public function delete(int $photoId, ImageUploader $uploader, ActivityLogger $logger): void
    {
        $this->authorize('viewAny', Reservation::class);

        $photo = Photo::findOrFail($photoId);

        $logger->log(
            action: 'photo.deleted',
            subject: $photo,
            description: 'Galeriden fotograf silindi.',
            actor: Auth::user(),
        );

        $uploader->delete($photo->path);
        $photo->delete();

        $this->message = 'Fotoğraf silindi.';
    }

    public function move(int $photoId, int $direction): void
    {
        $this->authorize('viewAny', Reservation::class);

        $photo = Photo::findOrFail($photoId);

        $neighbour = Photo::query()
            ->when($direction < 0, fn ($q) => $q->where('sort_order', '<', $photo->sort_order)->orderByDesc('sort_order'))
            ->when($direction > 0, fn ($q) => $q->where('sort_order', '>', $photo->sort_order)->orderBy('sort_order'))
            ->first();

        if (! $neighbour) {
            return;
        }

        $siraNo = $photo->sort_order;
        $photo->update(['sort_order' => $neighbour->sort_order]);
        $neighbour->update(['sort_order' => $siraNo]);
    }

    public function render(): View
    {
        $this->authorize('viewAny', Reservation::class);

        return view('livewire.admin.photos.index', [
            'photos' => Photo::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}
