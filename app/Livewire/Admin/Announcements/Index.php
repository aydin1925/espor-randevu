<?php

namespace App\Livewire\Admin\Announcements;

use App\Models\Announcement;
use App\Models\Reservation;
use App\Services\ActivityLogger;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Duyurular')]
class Index extends Component
{
    use AuthorizesRequests;

    public ?int $editingId = null;

    public string $title = '';

    public string $body = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public bool $isActive = true;

    public string $message = '';

    public function create(): void
    {
        $this->authorize('viewAny', Reservation::class);

        $this->reset('editingId', 'title', 'body', 'startsAt', 'endsAt');
        $this->isActive = true;
        $this->message = '';
        $this->resetValidation();

        Flux::modal('announcement-form')->show();
    }

    public function edit(int $announcementId): void
    {
        $this->authorize('viewAny', Reservation::class);

        $announcement = Announcement::findOrFail($announcementId);

        $this->editingId = $announcement->id;
        $this->title = $announcement->title;
        $this->body = $announcement->body;
        $this->startsAt = $announcement->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->endsAt = $announcement->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->isActive = $announcement->is_active;
        $this->message = '';
        $this->resetValidation();

        Flux::modal('announcement-form')->show();
    }

    public function save(ActivityLogger $logger): void
    {
        $this->authorize('viewAny', Reservation::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'startsAt' => ['nullable', 'date'],
            'endsAt' => ['nullable', 'date', 'after:startsAt'],
        ], attributes: [
            'title' => 'başlık',
            'body' => 'metin',
            'startsAt' => 'yayın başlangıcı',
            'endsAt' => 'yayın bitişi',
        ]);

        $data = [
            'title' => $validated['title'],
            'body' => $validated['body'],
            'starts_at' => $validated['startsAt'] ?: null,
            'ends_at' => $validated['endsAt'] ?: null,
            'is_active' => $this->isActive,
        ];

        if ($this->editingId) {
            $announcement = Announcement::findOrFail($this->editingId);
            $announcement->update($data);
            $action = 'announcement.updated';
            $this->message = 'Duyuru güncellendi.';
        } else {
            $announcement = Announcement::create($data + ['created_by' => Auth::id()]);
            $action = 'announcement.created';
            $this->message = 'Duyuru eklendi.';
        }

        $logger->log(
            action: $action,
            subject: $announcement,
            description: '"'.$announcement->title.'" duyurusu kaydedildi.',
            actor: Auth::user(),
        );

        Flux::modal('announcement-form')->close();
        $this->reset('editingId', 'title', 'body', 'startsAt', 'endsAt');
    }

    /** Yayindan kaldirir ama SILMEZ: gecmis duyuru kaydi kalsin. */
    public function toggle(int $announcementId, ActivityLogger $logger): void
    {
        $this->authorize('viewAny', Reservation::class);

        $announcement = Announcement::findOrFail($announcementId);
        $announcement->update(['is_active' => ! $announcement->is_active]);

        $logger->log(
            action: 'announcement.toggled',
            subject: $announcement,
            description: '"'.$announcement->title.'" duyurusu '
                .($announcement->is_active ? 'yayina alindi' : 'yayindan kaldirildi').'.',
            actor: Auth::user(),
        );

        $this->message = $announcement->is_active
            ? 'Duyuru yayına alındı.'
            : 'Duyuru yayından kaldırıldı.';
    }

    public function render(): View
    {
        $this->authorize('viewAny', Reservation::class);

        return view('livewire.admin.announcements.index', [
            'announcements' => Announcement::with('createdBy')->latest()->get(),
        ]);
    }
}
