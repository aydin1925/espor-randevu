<?php

namespace App\Notifications;

use App\Models\WorkWeek;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Gelecek haftaki bos saatlerini henuz girmedin" hatirlatmasi.
 *
 * Yalnizca HIC satir girmemis olanlara gidiyor. Az saat girene de
 * gonderilseydi "az musaitim" diyen kisi her hafta uyarilirdi; burasi
 * tam anlamiyla bir is yeri degil, kimse az saat verdigi icin
 * durtulmemeli.
 */
class AvailabilityReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly WorkWeek $week) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Gelecek hafta hangi saatler müsaitsin? — HRÜ Espor Merkezi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line($this->week->label().' haftası için henüz boş saat girmedin.')
            ->line('Çizelge oluşturulurken yalnızca girilen saatler dikkate alınıyor; kimsenin müsait olmadığı saatlerde merkez randevuya kapalı kalıyor.')
            ->action('Boş saatlerimi gir', route('panel.availability.index'))
            ->line('Ders programın yoğunsa az saat girmen de sorun değil, çizelge yükü kendi arasında dengeliyor.')
            ->salutation('HRÜ Espor Merkezi');
    }
}
