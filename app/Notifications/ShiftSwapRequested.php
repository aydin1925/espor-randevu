<?php

namespace App\Notifications;

use App\Models\ShiftSwapRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "X senden nobet takasi istiyor" bildirimi. */
class ShiftSwapRequested extends Notification implements ShouldQueue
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
        $this->request->loadMissing(['assignment', 'targetAssignment', 'requester']);

        $mail = (new MailMessage)
            ->subject('Nöbet takası teklifi — HRÜ Espor Merkezi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line($this->request->requester->name.' sana bir nöbet teklifi gönderdi.')
            ->line('**Sana geçecek saat:** '.$this->request->assignment->label());

        if ($this->request->isSwap()) {
            $mail->line('**Karşılığında vereceğin saat:** '.$this->request->targetAssignment->label());
        } else {
            $mail->line('Karşılığında senden bir saat istenmiyor; devir teklifi.');
        }

        return $mail
            ->action('Çizelgeyi aç', route('panel.schedule.index'))
            ->line('Kabul etmezsen çizelge olduğu gibi kalır.')
            ->salutation('HRÜ Espor Merkezi');
    }
}
