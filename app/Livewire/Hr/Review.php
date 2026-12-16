<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Period;
use App\Services\Pat\ReviewService;
use DomainException;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Tinjau Penilaian')]
class Review extends Component
{
    use WithFlash;
    use WithPagination;

    private const ROWS_PER_PAGE = 15;

    public int $periodId;

    /** null = grup penilaian Direksi */
    public ?int $evaluatorId = null;

    /** @var array<int,string> evaluation_id => catatan pengembalian */
    public array $notes = [];

    public function mount(int $period, string $evaluator): void
    {
        $this->periodId = Period::findOrFail($period)->id;
        $this->evaluatorId = (int) $evaluator ?: null;
    }

    public function returnEvaluation(int $evaluationId, ReviewService $service): void
    {
        $this->clearFlash();

        $evaluation = $service->findEvaluationForTeam(
            Period::findOrFail($this->periodId),
            $this->evaluatorId,
            $evaluationId,
        );

        try {
            $service->returnEvaluation($evaluation, $this->notes[$evaluationId] ?? '');
            unset($this->notes[$evaluationId]);
            $this->success('Penilaian dikembalikan ke penilai untuk direvisi.');
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    public function finalize(ReviewService $service): void
    {
        $this->clearFlash();

        try {
            $n = $service->finalizeTeam(Period::findOrFail($this->periodId), $this->evaluatorId);
            $this->success("{$n} penilaian difinalkan.");
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    public function render()
    {
        $period = Period::with('criteria')->findOrFail($this->periodId);
        $preview = app(ReviewService::class)->teamPreview($period, $this->evaluatorId);
        $totalPages = max(1, (int) ceil($preview['size'] / self::ROWS_PER_PAGE));
        $currentPage = min(max(1, $this->getPage()), $totalPages);
        $rows = new LengthAwarePaginator(
            array_slice(
                $preview['rows'],
                ($currentPage - 1) * self::ROWS_PER_PAGE,
                self::ROWS_PER_PAGE,
            ),
            $preview['size'],
            self::ROWS_PER_PAGE,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );

        return view('livewire.hr.review', [
            'period' => $period,
            'preview' => $preview,
            'pageRows' => $rows,
            'evaluatorName' => $this->evaluatorId ? Employee::find($this->evaluatorId)?->nama : 'Direksi',
            'evaluatorLabel' => $this->evaluatorId ? 'Atasan' : 'Direksi',
        ]);
    }
}
