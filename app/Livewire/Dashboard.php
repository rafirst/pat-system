<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Period;
use App\Models\User;
use App\Services\Pat\EvaluatorProgressService;
use App\Services\Pat\NotificationService;
use App\Services\Pat\PeriodService;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Beranda')]
class Dashboard extends Component
{
    use WithFlash;
    use WithPagination;

    private const TEAM_ROWS_PER_PAGE = 15;

    public function mount(PeriodService $periodService): void
    {
        $this->ok = session()->pull('dashboard_success');

        if ($period = Period::open()->first()) {
            $periodService->syncOpenPeriodRoster($period);
        }
    }

    public function remind(NotificationService $notifier): void
    {
        abort_unless(auth()->user()->canManageHr(), 403);

        $period = Period::open()->first();
        if (! $period) {
            $this->fail('Tidak ada periode yang sedang berjalan.');

            return;
        }

        $this->success($notifier->notifyEvaluators($period, NotificationService::PENGINGAT).' pengingat diantrikan.');
    }

    public function render()
    {
        $user = auth()->user();
        $period = Period::open()->first() ?? Period::orderByDesc('tahun')->first();

        $teams = collect();
        $names = collect();
        $myTeam = null;

        if ($period && $period->status !== Period::DRAFT && ($user->canManageHr() || $user->isHead() || $user->isDirector())) {
            $teams = app(EvaluatorProgressService::class)->forPeriod($period);

            if ($user->isHead()) {
                $employeeId = $user->employee?->id;
                $teams = $teams->where('evaluator_employee_id', $employeeId ?: 0)->values();
            } elseif ($user->isDirector()) {
                $teams = $teams->filter(fn ($team): bool => $team->evaluator_employee_id === null)->values();
            }

            $names = Employee::whereIn('id', $teams->pluck('evaluator_employee_id')->filter())->pluck('nama', 'id');
            if (($user->isHead() || $user->isDirector()) && $teams->isNotEmpty()) {
                $myTeam = (object) [
                    'total' => $teams->sum('total'),
                    'final_count' => $teams->sum('final_count'),
                    'submitted_count' => $teams->sum('submitted_count'),
                    'returned_count' => $teams->sum('returned_count'),
                    'draft_count' => $teams->sum('draft_count'),
                ];
            }
        }

        $employeeCount = $user->canManageHr()
            ? Employee::where('is_active', true)->count()
            : ($user->isHead()
                ? Employee::where('atasan_id', $user->employee?->id ?? 0)->where('is_active', true)->count()
                : ($user->isDirector()
                    ? Employee::eligibleForPat()
                        ->where('is_active', true)
                        ->where(fn ($query) => $query
                            ->whereNull('atasan_id')
                            ->orWhereHas('atasan.user', fn ($userQuery) => $userQuery
                                ->where('role', User::ROLE_DIREKSI)))
                        ->count()
                    : 0));
        $evaluationTargetCount = $user->canManageHr()
            ? Employee::eligibleForPat()->where('is_active', true)->count()
            : $employeeCount;
        $teamRows = collect();

        if ($user->canManageHr() && $teams->isNotEmpty()) {
            $orderedTeams = $teams->sortBy(fn ($team) => $names[$team->evaluator_employee_id] ?? '')->values();
            $lastPage = max(1, (int) ceil($orderedTeams->count() / self::TEAM_ROWS_PER_PAGE));
            $currentPage = min(max(1, $this->getPage()), $lastPage);
            $teamRows = new LengthAwarePaginator(
                $orderedTeams->forPage($currentPage, self::TEAM_ROWS_PER_PAGE)->values(),
                $orderedTeams->count(),
                self::TEAM_ROWS_PER_PAGE,
                $currentPage,
                ['path' => LengthAwarePaginator::resolveCurrentPath()],
            );
        }

        return view('livewire.dashboard', [
            'user' => $user,
            'period' => $period,
            'teams' => $teams,
            'names' => $names,
            'myTeam' => $myTeam,
            'teamRows' => $teamRows,
            'employeeCount' => $employeeCount,
            'evaluationTargetCount' => $evaluationTargetCount,
            'headWithoutEmployee' => $user->isHead() && ! $user->employee,
        ]);
    }
}
