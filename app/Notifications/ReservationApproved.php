<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationApproved extends Notification implements ShouldQueue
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
        $devices = $this->reservation->slots
            ->pluck('device.code')
            ->unique()
            ->sort()
            ->implode(', ');

        return (new MailMessage)
            ->subject('Randevun onaylandı — HRÜ Espor Merkezi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line('Randevu talebin onaylandı.')
            ->line('**Tarih:** '.$this->reservation->starts_at->format('d.m.Y'))
            ->line('**Saat:** '.$this->reservation->starts_at->format('H:i').' – '.$this->reservation->ends_at->format('H:i'))
            ->line('**Cihaz:** '.$this->reservation->device_count.' × '.$this->reservation->device_type->label().($devices !== '' ? ' ('.$devices.')' : ''))
            ->line('**Kişi sayısı:** '.$this->reservation->person_count)
            ->action('Randevularım', route('reservations.index'))
            ->line('Gelemeyecek olursan randevunu iptal et ki yeri başkası kullanabilsin.')
            ->salutation('HRÜ Espor Merkezi');
    }
}
