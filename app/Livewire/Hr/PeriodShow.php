<?php

namespace App\Livewire\Hr;

use App\Models\Period;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Periode')]
class PeriodShow extends Component
{
    public int $periodId;

    public function mount(int $period): void
    {
        $this->periodId = $period;
    }

    public function render()
    {
        $period = Period::with(['criteria', 'grades', 'hrdRules'])->findOrFail($this->periodId);

        return view('livewire.hr.period-show', [
            'period' => $period,
        ]);
    }
}
