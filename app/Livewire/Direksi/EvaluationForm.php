<?php

namespace App\Livewire\Direksi;

use App\Livewire\Concerns\WithFlash;
use App\Models\Evaluation;
use App\Services\Pat\EvaluationService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Penilaian Head')]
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
        abort_unless(auth()->user()->isDirector(), 403);

        $this->evaluationId = $evaluation;
        $this->mode = $mode ?? match (true) {
            request()->routeIs('direksi.evaluate.create') => 'create',
            request()->routeIs('direksi.evaluate.edit') => 'edit',
            default => 'show',
        };
        abort_unless(in_array($this->mode, ['create', 'edit', 'show'], true), 404);

        $record = $this->ownedEvaluation();
        foreach ($record->scores as $score) {
            $this->scores[$score->period_criterion_id] = $score->nilai;
        }

        if ($this->mode !== 'show' && ! $service->canEdit($record, auth()->user())) {
            $this->redirectRoute('direksi.evaluate.show', ['evaluation' => $record->id]);

            return;
        }

        if ($this->mode === 'create' && $record->scores->isNotEmpty()) {
            $this->redirectRoute('direksi.evaluate.edit', ['evaluation' => $record->id]);
        }
    }

    public function save(EvaluationService $service): void
    {
        abort_unless(auth()->user()->isDirector() && $this->mode !== 'show', 403);
        $evaluation = $this->ownedEvaluation();

        $rules = ['scores' => ['array']];
        foreach ($evaluation->period->criteria as $criterion) {
            $rules["scores.{$criterion->id}"] = ['required', 'numeric', 'min:0', 'max:100'];
        }

        $data = $this->validate($rules, [
            'scores.*.required' => 'Nilai wajib diisi untuk setiap kriteria.',
            'scores.*.numeric' => 'Nilai harus berupa angka.',
            'scores.*.min' => 'Nilai tidak boleh kurang dari 0.',
            'scores.*.max' => 'Nilai tidak boleh lebih dari 100.',
        ]);

        $this->clearFlash();

        try {
            $service->saveScores($evaluation, $data['scores'], auth()->user());
            $service->submitEvaluation($evaluation, auth()->user());
            session()->flash('evaluate_success', "Penilaian {$evaluation->employee->nama} berhasil dikirim ke HR.");
            $this->redirectRoute('direksi.evaluate.index');
        } catch (DomainException $exception) {
            $this->fail($exception->getMessage());
        }
    }

    public function delete(EvaluationService $service): void
    {
        abort_unless(auth()->user()->isDirector() && $this->mode === 'edit', 403);
        $evaluation = $this->ownedEvaluation();
        $this->clearFlash();

        try {
            $service->clearDraft($evaluation, auth()->user());
            session()->flash('evaluate_success', "Nilai penilaian {$evaluation->employee->nama} berhasil dihapus.");
            $this->redirectRoute('direksi.evaluate.index');
        } catch (DomainException $exception) {
            $this->fail($exception->getMessage());
        }
    }

    public function render()
    {
        $evaluation = $this->ownedEvaluation();

        return view('livewire.direksi.evaluation-form', [
            'evaluation' => $evaluation,
            'employee' => $evaluation->employee,
            'period' => $evaluation->period,
            'criteria' => $evaluation->period->criteria,
            'hasScores' => $evaluation->scores->isNotEmpty(),
            'isEditable' => app(EvaluationService::class)->canEdit($evaluation, auth()->user()),
            'indexUrl' => route('direksi.evaluate.index'),
            'editUrl' => route('direksi.evaluate.edit', ['evaluation' => $evaluation->id]),
        ]);
    }

    private function ownedEvaluation(): Evaluation
    {
        abort_unless(auth()->user()->isDirector(), 403);

        return Evaluation::with(['employee', 'scores', 'period.criteria'])
            ->assignedToDirector()
            ->findOrFail($this->evaluationId);
    }
}
