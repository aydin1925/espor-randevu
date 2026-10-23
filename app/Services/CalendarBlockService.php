<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\CalendarBlock;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kapanis ekleme ve kaldirma.
 *
 * Kapanis eklemek masum bir kayit degil: o araliktaki onayli randevular
 * gecersiz hale gelir. Bu servis ikisini tek bir is olarak ele alir -
 * kapanis eklenirse cakisan randevular da iptal edilir, yoksa ogrenciler
 * kapali merkeze gelir.
 */
class CalendarBlockService
{
    public function __construct(
        private readonly ReservationService $reservations,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Verilen kapanis araligiyla cakisan, hala yer tutan randevular.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, Reservation>
     */
    public function conflictingReservations(array $data): Collection
    {
        $activeStatuses = [];

        foreach (ReservationStatus::cases() as $status) {
            if ($status->holdsSlots()) {
                $activeStatuses[] = $status->value;
            }
        }

        $query = ReservationSlot::query()
            ->whereDate('date', '>=', $data['starts_on'])
            ->whereDate('date', '<=', $data['ends_on'])
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', $activeStatuses))
            ->with('reservation.user');

        // Tek cihazlik kapanis yalnizca o cihazin randevularini etkiler
        if (! empty($data['device_id'])) {
            $query->where('device_id', $data['device_id']);
        }

        // Kismi saat araligi verildiyse yalnizca o saatler
        if (isset($data['starts_hour'], $data['ends_hour'])) {
            $query->where('hour', '>=', (int) $data['starts_hour'])
                ->where('hour', '<', (int) $data['ends_hour']);
        }

        return $query->get()
            ->pluck('reservation')
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Kapanisi kaydeder ve cakisan randevulari iptal eder.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): CalendarBlock
    {
        $conflicts = $this->conflictingReservations($data);

        return DB::transaction(function () use ($data, $admin, $conflicts): CalendarBlock {
            $block = CalendarBlock::create([
                'device_id' => $data['device_id'] ?: null,
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'starts_hour' => $data['starts_hour'] ?? null,
                'ends_hour' => $data['ends_hour'] ?? null,
                'reason' => $data['reason'],
                'created_by' => $admin->id,
            ]);

            foreach ($conflicts as $reservation) {
                $this->reservations->cancel($reservation, $admin, $data['reason']);
            }

            $this->logger->log(
                action: 'calendar_block.created',
                subject: $block,
                description: sprintf(
                    '%s - %s arasi kapanis eklendi (%s). %d randevu iptal edildi.',
                    $block->starts_on->format('d.m.Y'),
                    $block->ends_on->format('d.m.Y'),
                    $block->reason,
                    $conflicts->count(),
                ),
                meta: [
                    'cancelled_reservations' => $conflicts->pluck('id')->all(),
                    'device_id' => $block->device_id,
                ],
                actor: $admin,
            );

            return $block;
        });
    }

    public function delete(CalendarBlock $block, User $admin): void
    {
        $this->logger->log(
            action: 'calendar_block.deleted',
            subject: $block,
            description: sprintf(
                '%s - %s arasi kapanis kaldirildi (%s).',
                $block->starts_on->format('d.m.Y'),
                $block->ends_on->format('d.m.Y'),
                $block->reason,
            ),
            actor: $admin,
        );

        // Iptal edilen randevular GERI GELMEZ: kapanis kaldirilinca
        // yalnizca saatler yeniden randevuya acilir.
        $block->delete();
    }
}
