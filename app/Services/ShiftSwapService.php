<?php

namespace App\Services;

use App\Enums\SwapStatus;
use App\Exceptions\ShiftSwapException;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwapRequest;
use App\Models\User;
use App\Notifications\ShiftSwapRequested;
use App\Notifications\ShiftSwapResolved;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Nobet devri ve takasi.
 *
 * Burasi tam anlamiyla bir is yeri degil - ekip zaten nobeti olmadigi
 * saatlerde de gelip oynuyor. Bu yuzden takas yonetici onayi
 * gerektirmiyor: iki kisi kendi arasinda anlasiyor, sistem yalnizca
 * cizelgenin tutarli kalmasini sagliyor.
 *
 * Onemli ozellik: takas MERKEZIN ACIK SAATLERINI DEGISTIRMEZ. Ayni
 * saatlerin sorumlusu degisiyor, sayisi degil. Dolayisiyla takas
 * yuzunden bir ogrencinin randevusu gecersiz kalmiyor.
 */
class ShiftSwapService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Teklif acar.
     *
     * $targetAssignment null ise devir (saat karsi tarafa gecer),
     * dolu ise takas (iki saat yer degistirir).
     */
    public function request(
        ShiftAssignment $assignment,
        User $actor,
        User $target,
        ?ShiftAssignment $targetAssignment = null,
    ): ShiftSwapRequest {
        $this->assertOwnFutureShift($assignment, $actor);

        if ($target->id === $actor->id || ! $target->isStaff() || ! $target->is_active) {
            throw ShiftSwapException::invalidTarget();
        }

        if ($targetAssignment) {
            if ($targetAssignment->user_id !== $target->id
                || $targetAssignment->work_week_id !== $assignment->work_week_id) {
                throw ShiftSwapException::targetShiftMismatch();
            }

            $this->assertFuture($targetAssignment);
        }

        $pending = ShiftSwapRequest::query()
            ->where('assignment_id', $assignment->id)
            ->where('status', SwapStatus::Pending)
            ->exists();

        if ($pending) {
            throw ShiftSwapException::alreadyPending();
        }

        $request = ShiftSwapRequest::create([
            'work_week_id' => $assignment->work_week_id,
            'assignment_id' => $assignment->id,
            'requested_by' => $actor->id,
            'target_user_id' => $target->id,
            'target_assignment_id' => $targetAssignment?->id,
            'status' => SwapStatus::Pending,
        ]);

        $target->notify(new ShiftSwapRequested($request));

        return $request;
    }

    /**
     * Teklifi kabul eder: sorumluluk el degistirir.
     *
     * Carpismaya bakiliyor - karsi tarafin o saatte zaten nobeti varsa
     * takas ayni kisiyi ayni saate iki kez yazardi ve veritabani
     * kisiti bunu teknik bir hata olarak dondururdu. Kullaniciya
     * anlasilir bir cumle soylemek daha dogru.
     */
    public function accept(ShiftSwapRequest $request, User $actor): void
    {
        $this->assertAnswerable($request, $actor);

        $request->loadMissing(['assignment', 'targetAssignment']);

        $this->assertFuture($request->assignment);

        $this->assertNoCollision($request->target_user_id, $request->assignment, $request->targetAssignment);

        if ($request->targetAssignment) {
            $this->assertFuture($request->targetAssignment);
            $this->assertNoCollision($request->requested_by, $request->targetAssignment, $request->assignment);
        }

        DB::transaction(function () use ($request): void {
            $request->assignment->update(['user_id' => $request->target_user_id]);

            $request->targetAssignment?->update(['user_id' => $request->requested_by]);

            $request->update([
                'status' => SwapStatus::Accepted,
                'responded_at' => now(),
            ]);
        });

        $this->logger->log(
            action: 'shift.swapped',
            subject: $request->assignment,
            description: sprintf(
                '%s saatinin sorumlulugu devredildi.%s',
                $request->assignment->label(),
                $request->isSwap()
                    ? ' Karsiliginda '.$request->targetAssignment->label().' alindi.'
                    : '',
            ),
            meta: [
                'from' => $request->requested_by,
                'to' => $request->target_user_id,
                'swap' => $request->isSwap(),
            ],
            actor: $actor,
        );

        $request->requester?->notify(new ShiftSwapResolved($request->refresh()));
    }

    public function decline(ShiftSwapRequest $request, User $actor): void
    {
        $this->assertAnswerable($request, $actor);

        $request->update([
            'status' => SwapStatus::Declined,
            'responded_at' => now(),
        ]);

        $request->requester?->notify(new ShiftSwapResolved($request->refresh()));
    }

    /** Teklifi acan geri cekebilir; karsi tarafa bildirim gitmez. */
    public function cancel(ShiftSwapRequest $request, User $actor): void
    {
        if ($request->requested_by !== $actor->id) {
            throw ShiftSwapException::notYourShift();
        }

        if (! $request->status->isOpen()) {
            throw ShiftSwapException::notPending();
        }

        $request->update([
            'status' => SwapStatus::Cancelled,
            'responded_at' => now(),
        ]);
    }

    // ----------------------------------------------------------- kontroller

    private function assertOwnFutureShift(ShiftAssignment $assignment, User $actor): void
    {
        if ($assignment->user_id !== $actor->id) {
            throw ShiftSwapException::notYourShift();
        }

        if (! $assignment->workWeek->isPublished()) {
            throw ShiftSwapException::weekNotPublished();
        }

        $this->assertFuture($assignment);
    }

    /**
     * Gecmis saat takas edilemez.
     *
     * Edilebilseydi "o nobete gitmedim ama baskasinin ustune yazdim"
     * mumkun olurdu; cizelgenin gecmisi de bir kayit.
     */
    private function assertFuture(ShiftAssignment $assignment): void
    {
        $start = CarbonImmutable::parse($assignment->date)->setTime($assignment->hour, 0);

        if ($start->isPast()) {
            throw ShiftSwapException::inThePast();
        }
    }

    private function assertAnswerable(ShiftSwapRequest $request, User $actor): void
    {
        if ($request->target_user_id !== $actor->id) {
            throw ShiftSwapException::invalidTarget();
        }

        if (! $request->status->isOpen()) {
            throw ShiftSwapException::notPending();
        }
    }

    /**
     * Kisi o saatte zaten nobetci mi?
     *
     * $ignore: takasta karsi tarafin verecegi saat hesaba katilmamali,
     * cunku o saat zaten elinden cikiyor.
     */
    private function assertNoCollision(int $userId, ShiftAssignment $incoming, ?ShiftAssignment $ignore): void
    {
        $exists = ShiftAssignment::query()
            ->where('user_id', $userId)
            ->whereDate('date', CarbonImmutable::parse($incoming->date)->toDateString())
            ->where('hour', $incoming->hour)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->exists();

        if ($exists) {
            throw ShiftSwapException::collision($incoming->label());
        }
    }
}
