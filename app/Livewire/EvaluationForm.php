<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithFlash;
use App\Models\Evaluation;
use App\Services\Pat\EvaluationService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Penilaian Karyawan')]
class EvaluationForm extends Component
{
    use WithFlash;

    #[Locked]
    public int $evaluationId;

    #[Locked]
    public string $mode;

    /** @var array<int, mixed> period_criterion_id => nilai */
    public array $scores = [];

    public function mount(int $evaluation, EvaluationService $service, ?string $mode = null): void
    {
        $this->evaluationId = $evaluation;
        $this->mode = $mode ?? match (true) {
            request()->routeIs('evaluate.create') => 'create',
            request()->routeIs('evaluate.edit') => 'edit',
            default => 'show',
        };
        abort_unless(in_array($this->mode, ['create', 'edit', 'show'], true), 404);

        $record = $this->ownedEvaluation();
        foreach ($record->scores as $score) {
            $this->scores[$score->period_criterion_id] = $score->nilai;
        }

        if ($this->mode !== 'show' && ! $service->canEdit($record, auth()->user())) {
            $this->redirectRoute($this->showRoute(), ['evaluation' => $record->id]);

            return;
        }

        if ($this->mode === 'create' && $record->scores->isNotEmpty()) {
            $this->redirectRoute($this->editRoute(), ['evaluation' => $record->id]);
        }
    }

    public function save(EvaluationService $service): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isHead(), 403);
        abort_unless($this->mode !== 'show', 403);
        $evaluation = $this->ownedEvaluation();

        $rules = ['scores' => ['required', 'array']];
        foreach ($evaluation->period->criteria as $criterion) {
            $rules["scores.{$criterion->id}"] = ['required', 'numeric', 'min:0', 'max:100'];
        }

        $data = $this->validate($rules, [
            'scores.required' => 'Nilai untuk seluruh kriteria wajib diisi.',
            'scores.*.required' => 'Nilai untuk seluruh kriteria wajib diisi.',
            'scores.*.numeric' => 'Nilai harus berupa angka.',
            'scores.*.min' => 'Nilai tidak boleh kurang dari 0.',
            'scores.*.max' => 'Nilai tidak boleh lebih dari 100.',
        ]);

        $this->clearFlash();

        try {
            $service->saveAndSubmit($evaluation, $data['scores'], $user);
            session()->flash('evaluate_success', "Penilaian {$evaluation->employee->nama} berhasil dikirim ke HR.");
            $this->redirectToIndex();
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    public function render()
    {
        $evaluation = $this->ownedEvaluation();
        $evaluation->setRelation('period', $evaluation->period);

        return view('livewire.head.evaluation-form', [
            'evaluation' => $evaluation,
            'employee' => $evaluation->employee,
            'period' => $evaluation->period,
            'criteria' => $evaluation->period->criteria,
            'isEditable' => app(EvaluationService::class)->canEdit($evaluation, auth()->user()),
            'indexUrl' => route('evaluate.index'),
            'editUrl' => route($this->editRoute(), ['evaluation' => $evaluation->id]),
        ]);
    }

    private function ownedEvaluation(): Evaluation
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $query = Evaluation::with(['employee', 'scores', 'period.criteria']);
        if ($user->isHead()) {
            abort_unless($user->employee, 403);
            $query->where('evaluator_employee_id', $user->employee->id);
        } elseif ($user->canManageHr()) {
            $query->whereNotNull('evaluator_employee_id');
        } else {
            abort(403);
        }

        return $query->findOrFail($this->evaluationId);
    }

    private function redirectToIndex(): void
    {
        $this->redirectRoute('evaluate.index');
    }

    private function editRoute(): string
    {
        return 'evaluate.edit';
    }

    private function showRoute(): string
    {
        return 'evaluate.show';
    }
}
