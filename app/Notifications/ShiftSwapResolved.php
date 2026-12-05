<?php

namespace App\Notifications;

use App\Enums\SwapStatus;
use App\Models\ShiftSwapRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Teklifi acana cevabi bildirir.
 *
 * Atlanabilir gorunuyor ama atlanamaz: teklifi acan kisi cevap
 * gelmezse o saatin hala kendisinde oldugunu dusunur. Kabul
 * edildiyse gitmemesi, reddedildiyse gitmesi gerekiyor - ikisi de
 * bilinmeden olmaz.
 */
class ShiftSwapResolved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly ShiftSwapRequest $request) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->request->loadMissing(['assignment', 'targetAssignment', 'targetUser']);

        $kabul = $this->request->status === SwapStatus::Accepted;

        $mail = (new MailMessage)
            ->subject($kabul ? 'Nöbet takasın kabul edildi' : 'Nöbet takasın reddedildi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line(sprintf(
                '%s, %s saatine dair teklifini %s.',
                $this->request->targetUser->name,
                $this->request->assignment->label(),
                $kabul ? 'kabul etti' : 'reddetti',
            ));

        if ($kabul && $this->request->isSwap()) {
            $mail->line('**Artık senin saatin:** '.$this->request->targetAssignment->label());
        }

        if (! $kabul) {
            $mail->line('Saat sende kalmaya devam ediyor.');
        }

        return $mail
            ->action('Çizelgeyi aç', route('panel.schedule.index'))
            ->salutation('HRÜ Espor Merkezi');
    }
}
