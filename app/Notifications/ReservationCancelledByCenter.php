<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Ogrencinin kendi iptalinde degil, merkez kaynakli iptallerde gonderilir.
 * "Reddedildi" maili bu duruma uymuyor: talep zamaninda kabul edilmisti,
 * sonradan merkez kaynakli bir sebeple geri alindi.
 */
class ReservationCancelledByCenter extends Notification implements ShouldQueue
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
        $mail = (new MailMessage)
            ->subject('Randevun iptal edildi — HRÜ Espor Merkezi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line('Aşağıdaki randevun merkez tarafından iptal edildi.')
            ->line('**Tarih:** '.$this->reservation->starts_at->format('d.m.Y'))
            ->line('**Saat:** '.$this->reservation->starts_at->format('H:i').' – '.$this->reservation->ends_at->format('H:i'));

        if ($this->reservation->cancel_reason) {
            $mail->line('**Sebep:** '.$this->reservation->cancel_reason);
        }

        return $mail
            ->action('Başka bir saat seç', route('reservations.create'))
            ->line('Yaşanan aksaklık için özür dileriz.')
            ->salutation('HRÜ Espor Merkezi');
    }
}
