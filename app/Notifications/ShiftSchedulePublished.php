<?php

namespace App\Notifications;

use App\Models\ShiftAssignment;
use App\Models\WorkWeek;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * "Bu hafta su saatlerden sorumlusun" bildirimi.
 *
 * Herkese ayni cizelgeyi degil, KENDI saatlerini gonderiyor. Tam
 * cizelgeyi gondermek, kisinin kendi satirlarini yirmi satir arasindan
 * bulmasini istemek olurdu; tamamina bakmak isteyen panele giriyor.
 */
class ShiftSchedulePublished extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param Collection<int, ShiftAssignment> $assignments */
    public function __construct(
        private readonly WorkWeek $week,
        private readonly Collection $assignments,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Bu haftaki nöbet saatlerin — HRÜ Espor Merkezi')
            ->greeting('Merhaba '.$notifiable->name.',')
            ->line($this->week->label().' haftasının çizelgesi yayınlandı.')
            ->line('Senin sorumlu olduğun saatler:');

        foreach ($this->groupedByDay() as $line) {
            $mail->line('**'.$line.'**');
        }

        return $mail
            ->action('Haftalık çizelge', route('panel.schedule.index'))
            ->line('Bir saate gelemeyecek olursan çizelge ekranından takas teklif edebilirsin — o saatte merkez randevuya kapanmasın.')
            ->salutation('HRÜ Espor Merkezi');
    }

    /**
     * Ardisik saatleri tek satirda toplar: "Pazartesi 14:00 – 17:00".
     *
     * Saat basina bir satir yazmak teknik olarak dogru ama okunmuyor:
     * ucuncu satirdan sonra insan sayiyor. Aralik, kisinin gercekte
     * sordugu seye ("ne zaman gidecegim") dogrudan cevap veriyor.
     *
     * @return array<int, string>
     */
    private function groupedByDay(): array
    {
        $lines = [];

        foreach ($this->assignments->groupBy(fn (ShiftAssignment $a): string => $a->date->toDateString()) as $date => $rows) {
            $hours = $rows->pluck('hour')->sort()->values()->all();

            $gun = $rows->first()->date->translatedFormat('d F, l');

            foreach ($this->toRanges($hours) as [$start, $end]) {
                $lines[] = sprintf('%s · %02d:00 – %02d:00', $gun, $start, $end);
            }
        }

        return $lines;
    }

    /**
     * [9,10,11,14] -> [[9,12],[14,15]]  (bitis dislayici)
     *
     * @param  array<int, int>  $hours
     * @return array<int, array{0: int, 1: int}>
     */
    private function toRanges(array $hours): array
    {
        $ranges = [];
        $start = null;
        $prev = null;

        foreach ($hours as $hour) {
            if ($start === null) {
                $start = $prev = $hour;

                continue;
            }

            if ($hour === $prev + 1) {
                $prev = $hour;

                continue;
            }

            $ranges[] = [$start, $prev + 1];
            $start = $prev = $hour;
        }

        if ($start !== null) {
            $ranges[] = [$start, $prev + 1];
        }

        return $ranges;
    }
}
