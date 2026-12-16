<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\User;
use App\Services\Pat\EvaluationService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Penilaian Bawahan')]
class Evaluate extends Component
{
    use WithFlash;
    use WithPagination;

    #[Locked]
    public ?int $periodId = null;

    #[Locked]
    public ?int $evaluatorId = null;

    public string $search = '';

    /** @var array<int, array<int, mixed>> evaluation_id => [period_criterion_id => nilai] */
    public array $scores = [];

    public function mount(?string $evaluator = null): void
    {
        $user = auth()->user();
        $period = Period::open()->first();
        $this->periodId = $period?->id;
        $this->ok = session()->pull('evaluate_success');
        $this->err = session()->pull('evaluate_error');

        if ($user->isHead()) {
            $employee = $user->employee;
            abort_unless($employee, 403, 'Akun belum ditautkan ke data karyawan.');
            abort_if($evaluator !== null && (int) $evaluator !== $employee->id, 403);
            $this->evaluatorId = $employee->id;
        } else {
            abort_if($evaluator === null, 404);
            $this->evaluatorId = (int) $evaluator ?: null;
            abort_if($this->evaluatorId === null, 403);
        }

        $this->loadScores();
    }

    public function applySearch(): void
    {
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    private function loadScores(): void
    {
        $this->scores = [];
        if (! $this->periodId) {
            return;
        }

        $evaluations = Evaluation::with('scores')
            ->where('period_id', $this->periodId)
            ->where('evaluator_employee_id', $this->evaluatorId)
            ->get();

        foreach ($evaluations as $evaluation) {
            foreach ($evaluation->scores as $score) {
                $this->scores[$evaluation->id][$score->period_criterion_id] = $score->nilai;
            }
        }
    }

    private function persist(EvaluationService $service): int
    {
        $user = auth()->user();
        $saved = 0;
        $evaluations = Evaluation::where('period_id', $this->periodId)
            ->where('evaluator_employee_id', $this->evaluatorId)
            ->get();

        foreach ($evaluations as $evaluation) {
            if ($service->canEdit($evaluation, $user)) {
                $service->saveScores($evaluation, $this->scores[$evaluation->id] ?? [], $user);
                $saved++;
            }
        }

        return $saved;
    }

    public function save(EvaluationService $service): void
    {
        abort_unless(auth()->user()->canManageHr() && $this->evaluatorId !== null, 403);
        $this->clearFlash();
        try {
            $n = $this->persist($service);
            $this->success("Draft tersimpan ({$n} penilaian).");
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    public function submit(EvaluationService $service): void
    {
        $user = auth()->user();
        abort_unless($user && $user->canManageHr(), 403);

        $this->clearFlash();
        $period = Period::findOrFail($this->periodId);

        try {
            $this->persist($service);
            $n = $service->submitTeam($period, $this->evaluatorId, $user);
            session()->flash('dashboard_success', "{$n} penilaian berhasil dikirim untuk ditinjau.");
            $this->redirectRoute('dashboard');
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    public function render()
    {
        $service = app(EvaluationService::class);
        $user = auth()->user();
        $period = $this->periodId ? Period::with('criteria')->find($this->periodId) : null;

        $evaluations = collect();
        $individualEvaluations = null;
        $editable = [];
        $hasEditableEvaluations = false;
        $isIndividualIndex = $user->isHead();
        $deadline = null;
        $pastDeadline = false;

        if ($period) {
            if ($isIndividualIndex) {
                $query = Evaluation::query()
                    ->join('employees', 'evaluations.employee_id', '=', 'employees.id')
                    ->select('evaluations.*')
                    ->with(['employee', 'scores'])
                    ->where('evaluations.period_id', $period->id)
                    ->where('evaluations.evaluator_employee_id', $this->evaluatorId)
                    ->orderBy('employees.nama');

                if ($this->search !== '') {
                    $like = '%'.$this->search.'%';
                    $query->where(fn ($q) => $q
                        ->where('employees.nama', 'like', $like)
                        ->orWhere('employees.id_karyawan', 'like', $like));
                }

                $individualEvaluations = $query->paginate(15);
                foreach ($individualEvaluations as $evaluation) {
                    $evaluation->setRelation('period', $period);
                    $editable[$evaluation->id] = $service->canEdit($evaluation, $user);
                }
                $hasEditableEvaluations = $period->isOpen()
                    && ($user->canManageHr() || ! $service->isPastDeadline($period, $this->evaluatorId))
                    && Evaluation::where('period_id', $period->id)
                        ->where('evaluator_employee_id', $this->evaluatorId)
                        ->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED])
                        ->exists();
            } else {
                $evaluations = Evaluation::query()
                    ->join('employees', 'evaluations.employee_id', '=', 'employees.id')
                    ->select('evaluations.*')
                    ->with('employee')
                    ->where('period_id', $period->id)
                    ->where('evaluator_employee_id', $this->evaluatorId)
                    ->orderBy('employees.nama')
                    ->paginate(15);

                foreach ($evaluations as $evaluation) {
                    $evaluation->setRelation('period', $period);
                    $editable[$evaluation->id] = $service->canEdit($evaluation, $user);
                }
                $hasEditableEvaluations = $period->isOpen()
                    && Evaluation::where('period_id', $period->id)
                        ->where('evaluator_employee_id', $this->evaluatorId)
                        ->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED])
                        ->exists();
            }

            $deadline = $service->deadlineFor($period, $this->evaluatorId);
            $pastDeadline = $service->isPastDeadline($period, $this->evaluatorId);
        }

        $view = match ($user->role) {
            User::ROLE_HEAD => 'livewire.head.evaluate',
            User::ROLE_HR => 'livewire.hr.evaluate',
            User::ROLE_ADMIN => 'livewire.admin.evaluate',
            default => abort(403),
        };

        return view($view, [
            'period' => $period,
            'criteria' => $period?->criteria ?? collect(),
            'evaluations' => $evaluations,
            'individualEvaluations' => $individualEvaluations,
            'editable' => $editable,
            'hasEditableEvaluations' => $hasEditableEvaluations,
            'deadline' => $deadline,
            'pastDeadline' => $pastDeadline,
            'evaluatorName' => Employee::find($this->evaluatorId)?->nama ?? 'Penilai',
        ]);
    }
}
