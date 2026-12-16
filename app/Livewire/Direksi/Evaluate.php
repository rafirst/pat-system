<?php

namespace App\Livewire\Direksi;

use App\Livewire\Concerns\WithFlash;
use App\Models\Evaluation;
use App\Models\Period;
use App\Services\Pat\EvaluationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Penilaian Head')]
class Evaluate extends Component
{
    use WithFlash;
    use WithPagination;

    #[Locked]
    public ?int $periodId = null;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->isDirector(), 403);

        $period = Period::open()->first();
        $this->periodId = $period?->id;
        $this->ok = session()->pull('evaluate_success');
        $this->err = session()->pull('evaluate_error');
    }

    public function applySearch(): void
    {
        abort_unless(auth()->user()->isDirector(), 403);
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        abort_unless(auth()->user()->isDirector(), 403);
        $this->search = '';
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(auth()->user()->isDirector(), 403);

        $service = app(EvaluationService::class);
        $period = $this->periodId ? Period::with('criteria')->find($this->periodId) : null;
        $individualEvaluations = null;
        $editable = [];
        $hasEditableEvaluations = false;

        if ($period) {
            $query = Evaluation::query()
                ->join('employees', 'evaluations.employee_id', '=', 'employees.id')
                ->select('evaluations.*')
                ->with(['employee', 'scores'])
                ->where('evaluations.period_id', $period->id)
                ->assignedToDirector()
                ->orderBy('employees.nama');

            if ($this->search !== '') {
                $like = '%'.$this->search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('employees.nama', 'like', $like)
                    ->orWhere('employees.id_karyawan', 'like', $like));
            }

            $individualEvaluations = $query->paginate(15);
            foreach ($individualEvaluations as $evaluation) {
                $evaluation->setRelation('period', $period);
                $editable[$evaluation->id] = $service->canEdit($evaluation, auth()->user());
            }
            $hasEditableEvaluations = $period->isOpen()
                && ! $service->isPastDeadline($period, null)
                && Evaluation::where('period_id', $period->id)
                    ->assignedToDirector()
                    ->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED])
                    ->exists();
        }

        return view('livewire.direksi.evaluate', [
            'period' => $period,
            'individualEvaluations' => $individualEvaluations,
            'editable' => $editable,
            'hasEditableEvaluations' => $hasEditableEvaluations,
            'pastDeadline' => $period ? $service->isPastDeadline($period, null) : false,
        ]);
    }
}
