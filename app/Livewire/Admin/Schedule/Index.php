<?php

namespace App\Livewire\Admin\Schedule;

use App\Enums\Ability;
use App\Enums\SwapStatus;
use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Exceptions\ShiftSwapException;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwapRequest;
use App\Models\StaffWeekResponse;
use App\Models\User;
use App\Models\WorkWeek;
use App\Services\AvailabilityService;
use App\Services\ShiftPlanner;
use App\Services\ShiftSwapService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Haftalik nobet cizelgesi.
 *
 * Uc isi bir arada yapiyor, cunku ucu de ayni tabloya bakarak yapiliyor:
 * cizelgeyi GORMEK (butun ekip), YAYINLAMAK (schedule.publish) ve
 * kendi nobetini TAKAS ETMEK (herkes kendi satiri icin).
 *
 * Ayri ekranlara bolunseydi takas teklif etmek icin once cizelgeye
 * bakip saati bulmak, sonra baska bir ekrana gidip ayni saati yeniden
 * secmek gerekirdi.
 */
#[Title('Haftalık çizelge')]
class Index extends Component
{
    use AuthorizesRequests;

    public string $weekStart = '';

    public string $message = '';

    public string $errorMessage = '';

    // ---- takas formu ----

    public ?int $swapAssignmentId = null;

    public string $swapTargetUserId = '';

    /** Bos string = devir, dolu = takas. */
    public string $swapTargetAssignmentId = '';

    public function mount(): void
    {
        $this->authorize('availability.declare');

        $this->weekStart = WorkWeek::mondayOf(now())->toDateString();
    }

    public function goToWeek(int $offset): void
    {
        $this->weekStart = WorkWeek::mondayOf($this->weekStart)->addWeeks($offset)->toDateString();
        $this->clearMessages();
    }

    // ----------------------------------------------------- uretim/yayin

    public function generate(ShiftPlanner $planner): void
    {
        $this->authorize('schedule.publish');
        $this->clearMessages();

        $week = WorkWeek::forWeekOf($this->weekStart);

        if ($week->isPublished()) {
            $this->errorMessage = 'Yayınlanmış bir hafta yeniden üretilemez.';

            return;
        }

        $sonuc = $planner->generate($week);

        $this->message = sprintf(
            'Taslak hazır: %d saate sorumlu atandı, %d saat sahipsiz kaldı.',
            $sonuc['assigned'],
            count($sonuc['uncovered']),
        );
    }

    public function publish(ShiftPlanner $planner): void
    {
        $this->authorize('schedule.publish');
        $this->clearMessages();

        $week = WorkWeek::query()->whereDate('starts_on', $this->weekStart)->first();

        if (! $week || $week->status !== WorkWeekStatus::Draft) {
            $this->errorMessage = 'Yayınlanacak bir taslak yok.';

            return;
        }

        $planner->publish($week, Auth::user());

        Flux::toast('Çizelge yayınlandı, nöbetçilere bildirim gitti.', variant: 'success');
    }

    // ------------------------------------------------------------ takas

    public function openSwap(int $assignmentId): void
    {
        $this->clearMessages();

        $assignment = ShiftAssignment::find($assignmentId);

        // Kendi nobeti degilse pencere hic acilmasin; servis zaten
        // reddederdi ama kullaniciya bos bir form gostermenin anlami yok.
        if (! $assignment || $assignment->user_id !== Auth::id()) {
            return;
        }

        $this->swapAssignmentId = $assignmentId;
        $this->swapTargetUserId = '';
        $this->swapTargetAssignmentId = '';

        Flux::modal('swap')->show();
    }

    public function sendSwap(ShiftSwapService $swaps): void
    {
        $this->clearMessages();

        $assignment = ShiftAssignment::find($this->swapAssignmentId);
        $target = User::find($this->swapTargetUserId);

        if (! $assignment || ! $target) {
            $this->errorMessage = 'Önce devredilecek kişiyi seç.';

            return;
        }

        $targetAssignment = $this->swapTargetAssignmentId !== ''
            ? ShiftAssignment::find($this->swapTargetAssignmentId)
            : null;

        try {
            $swaps->request($assignment, Auth::user(), $target, $targetAssignment);
        } catch (ShiftSwapException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        Flux::modal('swap')->close();
        $this->reset('swapAssignmentId', 'swapTargetUserId', 'swapTargetAssignmentId');

        Flux::toast('Teklif gönderildi.', variant: 'success');
    }

    public function acceptSwap(int $requestId, ShiftSwapService $swaps): void
    {
        $this->respond($requestId, fn (ShiftSwapRequest $request) => $swaps->accept($request, Auth::user()));
    }

    public function declineSwap(int $requestId, ShiftSwapService $swaps): void
    {
        $this->respond($requestId, fn (ShiftSwapRequest $request) => $swaps->decline($request, Auth::user()));
    }

    public function cancelSwap(int $requestId, ShiftSwapService $swaps): void
    {
        $this->respond($requestId, fn (ShiftSwapRequest $request) => $swaps->cancel($request, Auth::user()));
    }

    private function respond(int $requestId, callable $action): void
    {
        $this->clearMessages();

        $request = ShiftSwapRequest::find($requestId);

        if (! $request) {
            return;
        }

        try {
            $action($request);
        } catch (ShiftSwapException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->message = 'Teklif işlendi.';
    }

    // ----------------------------------------------------------- goruntu

    private function clearMessages(): void
    {
        $this->message = '';
        $this->errorMessage = '';
    }

    public function render(): View
    {
        $this->authorize('availability.declare');

        $week = WorkWeek::query()->whereDate('starts_on', $this->weekStart)->first()
            ?? new WorkWeek(['starts_on' => $this->weekStart, 'status' => WorkWeekStatus::Collecting]);

        $availability = app(AvailabilityService::class);
        $dates = $week->dates();

        // Saat ekseni: haftanin herhangi bir gununde acik olan saatlerin
        // birlesimi. Gun gun farkli saat araliklari olabilir ve izgaranin
        // tek bir dikey ekseni olmali.
        $hours = [];

        foreach ($dates as $date) {
            foreach ($availability->baseOpenHours($date) as $hour) {
                $hours[$hour] = true;
            }
        }

        ksort($hours);
        $hours = array_keys($hours);

        $assignments = $week->exists
            ? ShiftAssignment::with('user')->where('work_week_id', $week->id)->get()
            : collect();

        $mine = $assignments->where('user_id', Auth::id())->sortBy(['date', 'hour'])->values();

        $cells = [];

        foreach ($assignments as $assignment) {
            $cells[$assignment->date->toDateString()][$assignment->hour][] = [
                'id' => $assignment->id,
                'name' => $assignment->user?->name ?? '—',
                'initials' => $assignment->user?->initials() ?? '?',
                'mine' => $assignment->user_id === Auth::id(),
            ];
        }

        return view('livewire.admin.schedule.index', [
            'week' => $week,
            'days' => array_map(fn (string $date): array => [
                'date' => $date,
                'short' => CarbonImmutable::parse($date)->translatedFormat('D'),
                'num' => CarbonImmutable::parse($date)->format('d'),
                'open' => $availability->baseOpenHours($date),
            ], $dates),
            'hours' => $hours,
            'cells' => $cells,
            'mine' => $mine,
            'mineDays' => $this->groupByDay($mine),
            'load' => $this->loadSummary($assignments),
            'silent' => $week->exists ? $this->staffWithoutAvailability($week) : collect(),
            'incoming' => $this->incomingSwaps(),
            'outgoing' => $this->outgoingSwaps(),
            'canPublish' => Auth::user()->hasAbility(Ability::PublishSchedule),
            'swapOptions' => $this->swapOptions($week),
        ]);
    }

    /**
     * Kisinin kendi nobetleri, GUNE gore toplanmis.
     *
     * Saat saat listelenince yogun bir hafta yirmi uc satir ediyordu ve
     * ekranin asil isi olan izgarayi ekranin disina itiyordu. Gun basina
     * tek satir, icinde saat dugmeleri: ayni bilgi, yedi satir.
     *
     * @param  Collection<int, ShiftAssignment>  $mine
     * @return array<int, array{label: string, shifts: array<int, array{id: int, hour: int}>}>
     */
    private function groupByDay(Collection $mine): array
    {
        return $mine
            ->groupBy(fn (ShiftAssignment $shift): string => $shift->date->toDateString())
            ->map(fn (Collection $rows, string $date): array => [
                'label' => CarbonImmutable::parse($date)->translatedFormat('d F, l'),
                'shifts' => $rows->map(fn (ShiftAssignment $shift): array => [
                    'id' => $shift->id,
                    'hour' => $shift->hour,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Kisi basina toplam saat.
     *
     * Cizelgenin adil olup olmadigi ancak boyle gorunuyor; izgaraya
     * bakarak kimin kac saat aldigini saymak mumkun degil.
     *
     * @param  Collection<int, ShiftAssignment>  $assignments
     * @return array<int, array{name: string, hours: int}>
     */
    private function loadSummary(Collection $assignments): array
    {
        return $assignments
            ->groupBy('user_id')
            ->map(fn (Collection $rows): array => [
                'name' => $rows->first()->user?->name ?? '—',
                'hours' => $rows->count(),
            ])
            ->sortByDesc('hours')
            ->values()
            ->all();
    }

    /**
     * Hic bos saat girmemis personel.
     *
     * Yayinlamadan once gorulmesi gereken tek sey bu: eksik kalan
     * saatlerin sebebi cogunlukla formu doldurmamis biri.
     *
     * @return Collection<int, User>
     */
    private function staffWithoutAvailability(WorkWeek $week): Collection
    {
        // Olcut CEVAP VERMIS olmak: "bu hafta hic musait degilim"
        // diyen kisi geride satir birakmiyor ama cevabini vermis,
        // yoneticinin beklemesi gereken biri degil.
        $girenler = StaffWeekResponse::query()
            ->where('work_week_id', $week->id)
            ->pluck('user_id')
            ->all();

        return User::query()
            ->whereIn('role', array_map(
                fn (UserRole $role): string => $role->value,
                array_filter(UserRole::cases(), fn (UserRole $role): bool => $role->isStaff()),
            ))
            ->where('is_active', true)
            ->whereNotIn('id', $girenler)
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, ShiftSwapRequest> */
    private function incomingSwaps(): Collection
    {
        return ShiftSwapRequest::with(['assignment', 'targetAssignment', 'requester'])
            ->where('target_user_id', Auth::id())
            ->where('status', SwapStatus::Pending)
            ->latest()
            ->get();
    }

    /** @return Collection<int, ShiftSwapRequest> */
    private function outgoingSwaps(): Collection
    {
        return ShiftSwapRequest::with(['assignment', 'targetAssignment', 'targetUser'])
            ->where('requested_by', Auth::id())
            ->where('status', SwapStatus::Pending)
            ->latest()
            ->get();
    }

    /**
     * Takas penceresinin secenekleri: kim, ve o kisinin hangi saatleri.
     *
     * @return array<int, array{id: int, name: string, shifts: array<int, array{id: int, label: string}>}>
     */
    private function swapOptions(WorkWeek $week): array
    {
        if (! $week->exists || ! $week->isPublished()) {
            return [];
        }

        $assignments = ShiftAssignment::with('user')
            ->where('work_week_id', $week->id)
            ->where('user_id', '!=', Auth::id())
            ->get();

        $staff = User::query()
            ->whereIn('role', array_map(
                fn (UserRole $role): string => $role->value,
                array_filter(UserRole::cases(), fn (UserRole $role): bool => $role->isStaff()),
            ))
            ->where('is_active', true)
            ->whereKeyNot(Auth::id())
            ->orderBy('name')
            ->get();

        return $staff->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            // Nobeti olmayan birine de devredilebilir; o yuzden liste
            // bos olabilir ve kisi yine secilebilir durumda kalir.
            'shifts' => $assignments
                ->where('user_id', $user->id)
                ->sortBy(['date', 'hour'])
                ->map(fn (ShiftAssignment $a): array => ['id' => $a->id, 'label' => $a->label()])
                ->values()
                ->all(),
        ])->values()->all();
    }
}
