<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Talep karara baglanmadan suresi dolunca gonderilir.
 * Bu mail olmazsa ogrenci talebinin sessizce kayboldugunu sanir.
 */
class ReservationExpired extends Notification implements ShouldQueue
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
            ->subject('Randevu talebinin süresi doldu — HRÜ Espor Merkezi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line('Aşağıdaki talebin zamanında karara bağlanamadı ve düştü.')
            ->line('**Tarih:** '.$this->reservation->starts_at->format('d.m.Y'))
            ->line('**Saat:** '.$this->reservation->starts_at->format('H:i').' – '.$this->reservation->ends_at->format('H:i'))
            ->line('O saatler yeniden randevuya açıldı, dilersen tekrar talep oluşturabilirsin.')
            ->action('Randevu al', route('reservations.create'))
            ->salutation('HRÜ Espor Merkezi');
    }
}
