<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\Period;
use App\Services\Pat\PeriodService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Tambah Karyawan')]
class CreateEmployee extends Component
{
    use WithFlash;

    public string $idKaryawan = '';

    public string $nama = '';

    public string $cabang = '';

    public string $jabatan = '';

    public string $divisi = '';

    public string $atasanId = '';

    public string $tanggalMasuk = '';

    public string $gajiTerakhir = '';

    public function createEmployee(PeriodService $periodService): void
    {
        $this->clearFlash();

        $data = $this->validate([
            'idKaryawan' => ['required', 'string', 'max:40', Rule::unique('employees', 'id_karyawan')],
            'nama' => ['required', 'string', 'max:255'],
            'cabang' => ['nullable', 'string', Rule::in(array_keys(Employee::BRANCH_CODES))],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'divisi' => ['nullable', 'string', 'max:255'],
            'atasanId' => ['nullable', Rule::exists('employees', 'id')->where('is_active', true)],
            'tanggalMasuk' => ['nullable', 'date'],
            'gajiTerakhir' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        ], [
            'idKaryawan.required' => 'ID Karyawan wajib diisi.',
            'idKaryawan.unique' => 'ID Karyawan sudah terdaftar.',
            'nama.required' => 'Nama karyawan wajib diisi.',
            'atasanId.exists' => 'Atasan yang dipilih tidak ditemukan atau tidak aktif.',
        ]);

        Employee::create([
            'id_karyawan' => $data['idKaryawan'],
            'nama' => $data['nama'],
            'cabang' => $data['cabang'] ?: null,
            'jabatan' => $data['jabatan'] ?: null,
            'divisi' => $data['divisi'] ?: null,
            'atasan_id' => $data['atasanId'] ?: null,
            'tanggal_masuk' => $data['tanggalMasuk'] ?: null,
            'gaji_terakhir' => $data['gajiTerakhir'] !== '' ? $data['gajiTerakhir'] : null,
        ]);

        if ($period = Period::open()->first()) {
            $periodService->syncOpenPeriodRoster($period);
        }

        session()->flash('employees_success', 'Data karyawan berhasil ditambahkan.');
        $this->redirectRoute('admin.employees');
    }

    public function render()
    {
        return view('livewire.admin.create-employee', [
            'supervisors' => Employee::where('is_active', true)->orderBy('nama')->get(['id', 'id_karyawan', 'nama', 'jabatan']),
            'branches' => Employee::BRANCH_CODES,
        ]);
    }
}
