<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Karyawan')]
class Employees extends Component
{
    use WithFlash;
    use WithPagination;

    public string $search = '';

    /** @var list<string> */
    public array $importErrors = [];

    public function mount(): void
    {
        $this->ok = session()->pull('employees_success');
        $this->err = session()->pull('employees_error');
        $this->importErrors = session()->pull('employees_import_errors', []);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Employee::with('atasan')->orderBy('nama');

        if ($this->search !== '') {
            $like = '%'.$this->search.'%';
            $query->where(fn ($q) => $q->where('nama', 'like', $like)->orWhere('id_karyawan', 'like', $like)
                ->orWhere('cabang', 'like', $like)->orWhere('divisi', 'like', $like));
        }

        return view('livewire.admin.employees', [
            'employees' => $query->paginate(15),
        ]);
    }
}
