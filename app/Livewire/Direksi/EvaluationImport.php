<?php

namespace App\Livewire\Direksi;

use App\Livewire\Concerns\WithFlash;
use App\Models\Period;
use App\Models\User;
use App\Services\Pat\EvaluationService;
use App\Services\Pat\Import\EvaluationScoreWorkbook;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Impor Penilaian Direksi')]
class EvaluationImport extends Component
{
    use WithFileUploads;
    use WithFlash;

    #[Locked]
    public ?int $periodId = null;

    public $file;

    /** @var list<string> */
    public array $importErrors = [];

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->periodId = Period::open()->value('id');
    }

    public function import(EvaluationScoreWorkbook $workbook, EvaluationService $service): void
    {
        $user = $this->authorizeAccess();
        $this->clearFlash();
        $this->importErrors = [];
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        if (! $this->periodId) {
            $this->fail('Tidak ada periode PAT yang sedang berjalan.');

            return;
        }

        $period = Period::findOrFail($this->periodId);

        try {
            $result = $workbook->importForDirector($period, $user, $this->file->getRealPath(), $service);
        } catch (DomainException $exception) {
            $this->fail($exception->getMessage());

            return;
        }

        $errorCount = count($result['errors']);
        $this->success("Impor selesai: {$result['saved']} penilaian berhasil dikirim ke HR, {$errorCount} baris bermasalah.");
        $this->importErrors = array_slice($result['errors'], 0, 50);
    }

    public function render()
    {
        $user = $this->authorizeAccess();
        $period = $this->periodId
            ? Period::with('criteria')->where('status', Period::OPEN)->find($this->periodId)
            : null;
        $workbook = app(EvaluationScoreWorkbook::class);
        $evaluations = $period
            ? $workbook->editableDirectorEvaluations($period, $user, app(EvaluationService::class))
            : collect();

        return view('livewire.direksi.evaluation-import', [
            'period' => $period,
            'criteria' => $period?->criteria ?? collect(),
            'evaluations' => $evaluations,
        ]);
    }

    private function authorizeAccess(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->is_active && $user->isDirector(), 403);

        return $user;
    }
}
