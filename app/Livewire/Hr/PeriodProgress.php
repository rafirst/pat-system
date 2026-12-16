<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Period;
use App\Models\PeriodExtension;
use App\Services\Pat\EvaluationService;
use App\Services\Pat\EvaluatorProgressService;
use App\Services\Pat\PeriodService;
use DomainException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Progres Penilai')]
class PeriodProgress extends Component
{
    use WithFlash;
    use WithPagination;

    private const TEAMS_PER_PAGE = 15;

    public ?int $periodId = null;

    public function updatedPeriodId(): void
    {
        $this->resetPage();
    }

    public function mount(PeriodService $periodService, ?int $period = null): void
    {
        $this->authorizeAccess();

        if ($period !== null) {
            $selectedPeriod = Period::findOrFail($period);
            $this->periodId = $period;
            if ($selectedPeriod->isOpen()) {
                $periodService->syncOpenPeriodRoster($selectedPeriod);
            }

            return;
        }

        $this->periodId = Period::query()
            ->where('status', '!=', Period::DRAFT)
            ->orderByDesc('tahun')
            ->value('id')
            ?? Period::query()->orderByDesc('tahun')->value('id');

        if ($this->periodId) {
            $selectedPeriod = Period::findOrFail($this->periodId);
            if ($selectedPeriod->isOpen()) {
                $periodService->syncOpenPeriodRoster($selectedPeriod);
            }
        }
    }

    public function setExtension(int $evaluatorId, string $date, EvaluationService $service): void
    {
        $this->clearFlash();
        $period = Period::findOrFail($this->periodId);

        if (! $period->isOpen()) {
            $this->fail('Perpanjangan deadline hanya dapat diubah saat periode berjalan.');

            return;
        }

        if ($date !== '') {
            Validator::make(
                ['date' => $date],
                ['date' => ['required', 'date_format:Y-m-d']],
                [],
                ['date' => 'Tanggal deadline'],
            )->validate();
        }

        try {
            $service->setExtension($period, $evaluatorId, $date === '' ? null : $date);
        } catch (DomainException $exception) {
            $this->fail($exception->getMessage());

            return;
        }

        $this->success($date === '' ? 'Perpanjangan dihapus.' : 'Perpanjangan deadline tersimpan.');
    }

    public function render()
    {
        $periods = Period::orderByDesc('tahun')->get();
        $period = $this->periodId ? Period::findOrFail($this->periodId) : null;
        $teams = collect();
        $names = collect();
        $extensions = collect();

        if ($period && ! $period->isDraft()) {
            $teams = app(EvaluatorProgressService::class)->forPeriod($period);
            $names = Employee::whereIn('id', $teams->pluck('evaluator_employee_id')->filter())->pluck('nama', 'id');
            $extensions = PeriodExtension::where('period_id', $period->id)->get()->keyBy('evaluator_employee_id');

            $sortedTeams = $teams->sortBy(fn ($team) => $names[$team->evaluator_employee_id] ?? '')->values();
            $lastPage = max(1, (int) ceil($sortedTeams->count() / self::TEAMS_PER_PAGE));
            $currentPage = min(max(1, $this->getPage()), $lastPage);
            $teams = new LengthAwarePaginator(
                $sortedTeams->forPage($currentPage, self::TEAMS_PER_PAGE)->values(),
                $sortedTeams->count(),
                self::TEAMS_PER_PAGE,
                $currentPage,
                ['path' => LengthAwarePaginator::resolveCurrentPath()],
            );
        }

        return view('livewire.hr.period-progress', [
            'period' => $period,
            'periods' => $periods,
            'teams' => $teams,
            'names' => $names,
            'extensions' => $extensions,
        ]);
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->is_active && $user->canManageHr(), 403);
    }
}
