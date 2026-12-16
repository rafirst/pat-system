<?php

namespace App\Livewire\Hr;

use App\Models\Period;
use App\Models\Result;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Hasil PAT')]
class Results extends Component
{
    use WithPagination;

    public ?int $periodId = null;

    public string $search = '';

    public function mount(?int $period = null): void
    {
        $this->periodId = $period ?? Period::orderByDesc('tahun')->value('id');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPeriodId(): void
    {
        $this->resetPage();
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

    public function render()
    {
        $query = Result::where('period_id', $this->periodId ?? 0);

        if ($this->search !== '') {
            $like = '%'.$this->search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('snapshot->nama', 'like', $like)
                    ->orWhere('snapshot->id_karyawan', 'like', $like)
                    ->orWhere('snapshot->cabang', 'like', $like)
                    ->orWhere('snapshot->divisi', 'like', $like);
            });
        }

        $summary = Result::where('period_id', $this->periodId ?? 0)
            ->selectRaw('grade, count(*) as total')->groupBy('grade')->orderBy('grade')->pluck('total', 'grade');

        return view('livewire.hr.results', [
            'periods' => Period::orderByDesc('tahun')->get(),
            'rows' => $query->orderBy('id')->paginate(15),
            'summary' => $summary,
        ]);
    }
}
