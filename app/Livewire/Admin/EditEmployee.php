<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Period;
use App\Models\User;
use App\Services\Pat\PeriodService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Edit Karyawan')]
class EditEmployee extends Component
{
    use WithFlash;

    public Employee $employee;

    public string $idKaryawan = '';

    public string $nama = '';

    public string $cabang = '';

    public string $jabatan = '';

    public string $divisi = '';

    public string $atasanId = '';

    public string $tanggalMasuk = '';

    public string $gajiTerakhir = '';

    public bool $isActive = true;

    public function mount(Employee $employee): void
    {
        $this->authorizeAdmin();

        $this->employee = $employee;
        $this->idKaryawan = $employee->id_karyawan;
        $this->nama = $employee->nama;
        $this->cabang = $employee->cabang ?? '';
        $this->jabatan = $employee->jabatan ?? '';
        $this->divisi = $employee->divisi ?? '';
        $this->atasanId = (string) ($employee->atasan_id ?? '');
        $this->tanggalMasuk = $employee->tanggal_masuk?->format('Y-m-d') ?? '';
        $this->gajiTerakhir = (string) ($employee->gaji_terakhir ?? '');
        $this->isActive = (bool) $employee->is_active;
    }

    public function update(PeriodService $periodService): void
    {
        $this->authorizeAdmin();
        $this->clearFlash();

        $data = $this->validate([
            'idKaryawan' => ['required', 'string', 'max:40', Rule::unique('employees', 'id_karyawan')->ignore($this->employee)],
            'nama' => ['required', 'string', 'max:255'],
            'cabang' => ['nullable', 'string', Rule::in(array_keys(Employee::BRANCH_CODES))],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'divisi' => ['nullable', 'string', 'max:255'],
            'atasanId' => [
                'nullable',
                Rule::exists('employees', 'id')->where(function (QueryBuilder $query): void {
                    $query->where('is_active', true);
                    if ($this->employee->atasan_id !== null) {
                        $query->orWhere('id', $this->employee->atasan_id);
                    }
                }),
            ],
            'tanggalMasuk' => ['nullable', 'date'],
            'gajiTerakhir' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'isActive' => ['required', 'boolean'],
        ], [
            'idKaryawan.required' => 'ID Karyawan wajib diisi.',
            'idKaryawan.unique' => 'ID Karyawan sudah terdaftar.',
            'nama.required' => 'Nama karyawan wajib diisi.',
            'atasanId.exists' => 'Atasan yang dipilih tidak ditemukan atau tidak aktif.',
        ]);

        $supervisorId = $data['atasanId'] ?? null;
        if ($supervisorId !== null && $supervisorId !== '' && $this->wouldCreateHierarchyCycle((int) $supervisorId)) {
            $this->addError('atasanId', 'Atasan tidak boleh merupakan bawahan karyawan ini.');

            return;
        }

        $this->employee->update([
            'id_karyawan' => $data['idKaryawan'],
            'nama' => $data['nama'],
            'cabang' => $data['cabang'] ?: null,
            'jabatan' => $data['jabatan'] ?: null,
            'divisi' => $data['divisi'] ?: null,
            'atasan_id' => $data['atasanId'] ?: null,
            'tanggal_masuk' => $data['tanggalMasuk'] ?: null,
            'gaji_terakhir' => $data['gajiTerakhir'] !== '' ? $data['gajiTerakhir'] : null,
            'is_active' => (bool) $data['isActive'],
        ]);

        if ($period = Period::open()->first()) {
            $periodService->syncOpenPeriodRoster($period);
        }

        session()->flash('employees_success', 'Data karyawan berhasil diperbarui.');
        $this->redirectRoute('admin.employees');
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        return view('livewire.admin.edit-employee', [
            'supervisors' => Employee::query()
                ->where(function (Builder $query): void {
                    $query->where('is_active', true);
                    if ($this->employee->atasan_id !== null) {
                        $query->orWhereKey($this->employee->atasan_id);
                    }
                })
                ->whereNotIn('id', $this->employeeAndDescendantIds())
                ->orderBy('nama')
                ->get(['id', 'id_karyawan', 'nama', 'jabatan']),
            'branches' => Employee::BRANCH_CODES,
        ]);
    }

    private function employeeAndDescendantIds(): array
    {
        $excludedIds = [$this->employee->id];
        $parentIds = $excludedIds;

        while ($parentIds !== []) {
            $childIds = Employee::query()
                ->whereIn('atasan_id', $parentIds)
                ->pluck('id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all();
            $parentIds = array_values(array_diff($childIds, $excludedIds));
            $excludedIds = array_merge($excludedIds, $parentIds);
        }

        return $excludedIds;
    }

    private function wouldCreateHierarchyCycle(int $supervisorId): bool
    {
        $visitedIds = [];
        $currentEmployeeId = $supervisorId;

        while (true) {
            if ($currentEmployeeId === $this->employee->id || isset($visitedIds[$currentEmployeeId])) {
                return true;
            }

            $visitedIds[$currentEmployeeId] = true;
            $parentId = Employee::query()->whereKey($currentEmployeeId)->value('atasan_id');

            if ($parentId === null) {
                return false;
            }

            $currentEmployeeId = (int) $parentId;
        }
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->role === User::ROLE_ADMIN, 403);
    }
}
