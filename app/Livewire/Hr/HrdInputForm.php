<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\HrdInput;
use App\Models\Period;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Input Absensi & Sanksi')]
class HrdInputForm extends Component
{
    use WithFlash;

    public int $periodId;

    public int $employeeId;

    #[Locked]
    public bool $isHrPortal = false;

    /** @var array<string, string> */
    public array $counts = [];

    public function mount(int $period, int $employee): void
    {
        $this->authorizeAccess();
        $this->periodId = $period;
        $this->employeeId = $employee;
        $this->isHrPortal = request()->routeIs('hr.*');

        $periodModel = Period::with('hrdRules')->findOrFail($period);
        Employee::eligibleForPat()->where('is_active', true)->findOrFail($employee);
        $input = HrdInput::where('period_id', $period)->where('employee_id', $employee)->first();

        foreach ($periodModel->hrdRules as $rule) {
            $this->counts[$rule->rule_key] = (string) ($input?->counts[$rule->rule_key] ?? 0);
        }
    }

    public function save(): void
    {
        $this->authorizeAccess();
        $this->clearFlash();
        $period = Period::with('hrdRules')->findOrFail($this->periodId);

        if ($period->isClosed()) {
            $this->fail('Periode sudah ditutup.');

            return;
        }
        if (Evaluation::where('period_id', $period->id)
            ->where('employee_id', $this->employeeId)
            ->where('status', Evaluation::FINAL)
            ->exists()) {
            $this->fail('Karyawan ini sudah final; data HRD tidak bisa diubah.');

            return;
        }
        if ($period->hrdRules->isEmpty()) {
            $this->fail('Periode ini belum memiliki aturan absensi dan sanksi.');

            return;
        }

        $validationRules = ['counts' => ['required', 'array']];
        foreach ($period->hrdRules as $rule) {
            $validationRules["counts.{$rule->rule_key}"] = ['required', 'integer', 'min:0', 'max:999'];
        }
        $data = $this->validate($validationRules, [
            'counts.*.required' => 'Isi seluruh jumlah absensi dan sanksi.',
            'counts.*.integer' => 'Jumlah absensi dan sanksi harus berupa bilangan bulat.',
            'counts.*.min' => 'Jumlah tidak boleh kurang dari 0.',
            'counts.*.max' => 'Jumlah tidak boleh lebih dari 999.',
        ]);

        $counts = [];
        foreach ($period->hrdRules as $rule) {
            $counts[$rule->rule_key] = (int) $data['counts'][$rule->rule_key];
        }

        $employee = Employee::eligibleForPat()->where('is_active', true)->findOrFail($this->employeeId);
        HrdInput::updateOrCreate(
            ['period_id' => $period->id, 'employee_id' => $employee->id],
            ['counts' => $counts],
        );

        session()->flash('hrd_success', "Data absensi dan sanksi {$employee->nama} berhasil disimpan.");
        $this->redirectRoute($this->indexRoute(), $period->id);
    }

    public function render()
    {
        $this->authorizeAccess();
        $period = Period::with('hrdRules')->findOrFail($this->periodId);
        $employee = Employee::eligibleForPat()->where('is_active', true)->findOrFail($this->employeeId);
        $isFinal = Evaluation::where('period_id', $period->id)
            ->where('employee_id', $employee->id)
            ->where('status', Evaluation::FINAL)
            ->exists();

        $view = $this->isHrPortal ? 'livewire.hr.hrd-input-form' : 'livewire.admin.hrd-input-form';

        return view($view, [
            'period' => $period,
            'employee' => $employee,
            'isLocked' => $period->isClosed() || $isFinal,
            'hasInput' => HrdInput::where('period_id', $period->id)->where('employee_id', $employee->id)->exists(),
        ]);
    }

    private function indexRoute(): string
    {
        return $this->isHrPortal ? 'hr.hrd' : 'admin.hrd';
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->is_active && $user->canManageHr(), 403);
    }
}
