<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\HrdInput;
use App\Models\Period;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Absensi & Sanksi')]
class HrdInputIndex extends Component
{
    use WithFlash;
    use WithPagination;

    public ?int $periodId = null;

    #[Locked]
    public bool $isHrPortal = false;

    public string $search = '';

    /** @var list<string> */
    public array $importErrors = [];

    public function mount(?int $period = null): void
    {
        $this->authorizeAccess();
        $this->periodId = $period;
        $this->isHrPortal = request()->routeIs('hr.hrd');
        $this->ok = session()->pull('hrd_success');
        $this->err = session()->pull('hrd_error');
        $this->importErrors = session()->pull('hrd_import_errors', []);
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
        $this->authorizeAccess();
        $period = $this->periodId ? Period::with('hrdRules')->find($this->periodId) : null;
        $periods = Period::orderByDesc('tahun')->get();
        $rows = collect();
        $inputs = collect();
        $lockedEmployeeIds = [];
        $withData = 0;

        if ($period) {
            $query = Employee::eligibleForPat()->where('is_active', true)->orderBy('nama');
            if ($this->search !== '') {
                $like = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('nama', 'like', $like)->orWhere('id_karyawan', 'like', $like));
            }
            $rows = $query->paginate(15);
            $inputs = HrdInput::where('period_id', $period->id)->whereIn('employee_id', $rows->pluck('id'))->get()->keyBy('employee_id');
            $lockedEmployeeIds = Evaluation::where('period_id', $period->id)
                ->where('status', Evaluation::FINAL)
                ->whereIn('employee_id', $rows->pluck('id'))
                ->pluck('employee_id')
                ->all();
            $withData = HrdInput::where('period_id', $period->id)->count();
        }

        $view = $this->isHrPortal ? 'livewire.hr.hrd-input-index' : 'livewire.admin.hrd-input-index';

        return view($view, [
            'period' => $period,
            'periods' => $periods,
            'periodCount' => $periods->count(),
            'openPeriodCount' => $periods->where('status', Period::OPEN)->count(),
            'rows' => $rows,
            'inputs' => $inputs,
            'lockedEmployeeIds' => $lockedEmployeeIds,
            'withData' => $withData,
            'totalEmployees' => $period ? Employee::eligibleForPat()->where('is_active', true)->count() : 0,
        ]);
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->is_active && $user->canManageHr(), 403);
    }
}
