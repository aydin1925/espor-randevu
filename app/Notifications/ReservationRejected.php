<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Reservation $reservation) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Randevu talebin reddedildi — HRÜ Espor Merkezi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line('Aşağıdaki randevu talebin maalesef karşılanamadı.')
            ->line('**Tarih:** '.$this->reservation->starts_at->format('d.m.Y'))
            ->line('**Saat:** '.$this->reservation->starts_at->format('H:i').' – '.$this->reservation->ends_at->format('H:i'))
            ->line('**Gerekçe:** '.$this->reservation->reject_reason)
            ->action('Başka bir saat seç', route('reservations.create'))
            ->salutation('HRÜ Espor Merkezi');
    }
}
