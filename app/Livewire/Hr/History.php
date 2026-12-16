<?php

namespace App\Livewire\Hr;

use App\Models\Employee;
use App\Models\Result;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Histori PAT')]
class History extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function searchEmployees(): void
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
        $query = Employee::query()->orderBy('nama');
        $search = trim($this->search);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(fn ($employees) => $employees
                ->where('nama', 'like', $like)
                ->orWhere('id_karyawan', 'like', $like));
        }

        $employees = $query->paginate(15);
        $results = Result::with('period')
            ->whereIn('employee_id', $employees->getCollection()->pluck('id'))
            ->get()
            ->sortByDesc(fn ($result) => $result->period->tahun)
            ->groupBy('employee_id');

        return view('livewire.hr.history', [
            'employees' => $employees,
            'results' => $results,
        ]);
    }
}
