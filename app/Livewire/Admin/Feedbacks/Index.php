<?php

namespace App\Livewire\Admin\Feedbacks;

use App\Models\Feedback;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Geri bildirimler')]
class Index extends Component
{
    use AuthorizesRequests, WithPagination;

    /** 'pending' | 'approved' | 'hidden' | 'all' */
    public string $filter = 'pending';

    public string $message = '';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function moderate(int $feedbackId, string $status, ActivityLogger $logger): void
    {
        $this->authorize('feedback.moderate');

        if (! in_array($status, ['approved', 'hidden'], true)) {
            return;
        }

        $feedback = Feedback::findOrFail($feedbackId);

        $feedback->update([
            'status' => $status,
            'moderated_by' => Auth::id(),
            'moderated_at' => now(),
        ]);

        $logger->log(
            action: 'feedback.moderated',
            subject: $feedback,
            description: '#'.$feedback->id.' numarali geri bildirim '
                .($status === 'approved' ? 'onaylandi' : 'gizlendi').'.',
            actor: Auth::user(),
        );

        $this->message = $status === 'approved'
            ? 'Geri bildirim onaylandı.'
            : 'Geri bildirim gizlendi.';
    }

    public function render(): View
    {
        $this->authorize('feedback.moderate');

        $query = Feedback::with(['user', 'reservation', 'moderatedBy'])->latest();

        if ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        return view('livewire.admin.feedbacks.index', [
            'feedbacks' => $query->paginate(15),
            'pendingCount' => Feedback::pending()->count(),
            'average' => round((float) Feedback::approved()->avg('rating'), 1),
            'approvedCount' => Feedback::approved()->count(),
            // Filtre cipleri sayiyi da gosteriyor: yoneticinin
            // "gizlenende bir sey var mi" diye tiklamasi gerekmesin.
            'hiddenCount' => Feedback::where('status', 'hidden')->count(),
            'allCount' => Feedback::count(),
        ]);
    }
}
