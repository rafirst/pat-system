<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\HrdInput;
use App\Models\PeriodExtension;
use App\Models\Result;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Karyawan')]
class ShowEmployee extends Component
{
    use WithFlash;

    public Employee $employee;

    public function mount(Employee $employee): void
    {
        $this->authorizeAdmin();
        $this->employee = $employee;
    }

    public function delete(): void
    {
        $this->authorizeAdmin();
        $this->clearFlash();

        $deleted = DB::transaction(function (): bool {
            $employee = Employee::query()->lockForUpdate()->findOrFail($this->employee->getKey());

            if ($this->hasProtectedRelatedData($employee)) {
                return false;
            }

            $employee->delete();

            return true;
        });

        if (! $deleted) {
            $this->fail('Karyawan ini masih memiliki akun, bawahan, atau data PAT. Pindahkan data terkait sebelum menghapusnya.');

            return;
        }

        session()->flash('employees_success', 'Data karyawan berhasil dihapus.');
        $this->redirectRoute('admin.employees');
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        return view('livewire.admin.show-employee', [
            'employee' => $this->employee->loadMissing(['atasan', 'user']),
            'branches' => Employee::BRANCH_CODES,
        ]);
    }

    private function hasProtectedRelatedData(Employee $employee): bool
    {
        return $employee->bawahan()->exists()
            || $employee->user()->exists()
            || Evaluation::query()
                ->where(fn (Builder $query) => $query
                    ->where('employee_id', $employee->id)
                    ->orWhere('evaluator_employee_id', $employee->id))
                ->exists()
            || HrdInput::where('employee_id', $employee->id)->exists()
            || Result::where('employee_id', $employee->id)->exists()
            || PeriodExtension::where('evaluator_employee_id', $employee->id)->exists();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->role === User::ROLE_ADMIN, 403);
    }
}
