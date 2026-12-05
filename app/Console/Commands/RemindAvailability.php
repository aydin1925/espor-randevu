<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\StaffWeekResponse;
use App\Models\User;
use App\Models\WorkWeek;
use App\Notifications\AvailabilityReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Gelecek hafta icin hic bos saat girmemis personele hatirlatma.
 *
 * Taslak uretilmeden once calismasi gerekiyor, yoksa hatirlatma
 * cizelge hazirlandiktan sonra gelir ve bir ise yaramaz.
 *
 * Hic satir girmemis olanlara gidiyor, az girmis olanlara degil.
 * Gerekcesi AvailabilityReminder bildiriminin basinda yazili.
 */
class RemindAvailability extends Command
{
    protected $signature = 'shifts:remind {--week= : Hangi haftanin hatirlatmasi (Y-m-d). Varsayilan: gelecek hafta}';

    protected $description = 'Gelecek haftaya bos saat girmemis personele hatirlatma gonderir';

    public function handle(): int
    {
        $date = $this->option('week')
            ? CarbonImmutable::parse($this->option('week'))
            : CarbonImmutable::now()->addWeek();

        $week = WorkWeek::forWeekOf($date);

        if ($week->isPublished()) {
            $this->warn($week->label().' yayinlanmis, hatirlatma gonderilmedi.');

            return self::SUCCESS;
        }

        /*
         * Olcut bos saat sayisi degil CEVAP VERMIS olmak.
         *
         * Eskiden staff_availabilities'e bakiliyordu ve "bu hafta hic
         * musait degilim" diyen kisi de hatirlatma aliyordu: geride
         * satir birakmayan gecerli bir cevap, cevapsizliktan ayirt
         * edilemiyordu. Artik ayri bir tablo tutuyor.
         */
        $declared = StaffWeekResponse::query()
            ->where('work_week_id', $week->id)
            ->pluck('user_id')
            ->all();

        $silent = User::query()
            ->whereIn('role', array_map(
                fn (UserRole $role): string => $role->value,
                array_filter(UserRole::cases(), fn (UserRole $role): bool => $role->isStaff()),
            ))
            ->where('is_active', true)
            ->whereNotIn('id', $declared)
            ->get();

        foreach ($silent as $user) {
            $user->notify(new AvailabilityReminder($week));
        }

        /*
         * Isaret, kimseye mail gitmese bile konuyor: panel kilidini
         * aciyor ve "bu hafta icin soruldu" demek istiyor. Herkesin
         * cevapladigi bir haftada kilit zaten kimseyi tutmuyor, ama
         * sonradan ise alinan biri cikarsa o da cevap vermeden
         * panele girmemeli.
         */
        $week->update(['reminded_at' => now()]);

        $this->info($silent->isEmpty()
            ? $week->label().': herkes bos saatlerini girmis.'
            : $week->label().': '.$silent->count().' kisiye hatirlatma gonderildi.');

        return self::SUCCESS;
    }
}
