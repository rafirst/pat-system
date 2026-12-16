<?php

namespace App\Livewire\Hr;

use App\Domain\Pat\QuotaCalculator;
use App\Livewire\Concerns\WithFlash;
use App\Models\Period;
use App\Services\Pat\PeriodService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Edit Periode')]
class PeriodEdit extends Component
{
    use WithFlash;

    public int $periodId;

    public string $deadline = '';

    public string $persenKuota = '15';

    /** @var list<string> */
    public array $criteriaNames = [];

    public function mount(int $period, PeriodService $service): void
    {
        $model = Period::with('criteria')->findOrFail($period);
        abort_unless($model->isDraft(), 404);

        $this->periodId = $model->id;
        $this->deadline = $model->deadline?->format('Y-m-d') ?? '';
        $this->persenKuota = (string) $model->persen_kuota;
        $this->criteriaNames = $model->criteria->isNotEmpty()
            ? $model->criteria->pluck('nama')->all()
            : $service->criteriaTemplateFor($model);
    }

    private function period(): Period
    {
        $period = Period::findOrFail($this->periodId);
        abort_unless($period->isDraft(), 404);

        return $period;
    }

    public function addCriterion(): void
    {
        $this->period();
        $this->criteriaNames[] = '';
    }

    public function removeCriterion(int $index): void
    {
        $this->period();
        unset($this->criteriaNames[$index]);
        $this->criteriaNames = array_values($this->criteriaNames);
    }

    public function saveSettings(PeriodService $service): void
    {
        $this->clearFlash();
        $data = $this->validate([
            'deadline' => ['nullable', 'date'],
            'persenKuota' => ['required', 'numeric', 'min:0', 'max:100'],
            'criteriaNames' => ['required', 'array', 'min:1'],
            'criteriaNames.*' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            DB::transaction(function () use ($data, $service): void {
                $period = $this->period();
                $period->deadline = $data['deadline'] ?: null;
                $period->persen_kuota = (float) $data['persenKuota'];
                $period->mode_pembulatan = QuotaCalculator::CEIL;
                $period->save();

                $service->replaceCriteria($period, $data['criteriaNames']);
            });
        } catch (DomainException $e) {
            $this->fail($e->getMessage());

            return;
        }

        session()->flash('period_index_success', 'Pengaturan periode berhasil disimpan.');
        $this->redirectRoute('hr.periods');
    }

    public function render()
    {
        return view('livewire.hr.period-edit', ['period' => $this->period()]);
    }
}
