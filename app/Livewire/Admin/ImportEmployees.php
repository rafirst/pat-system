<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Services\Pat\Import\EmployeeImporter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Impor Karyawan')]
class ImportEmployees extends Component
{
    use WithFileUploads;
    use WithFlash;

    public $file;

    /** @var list<string> */
    public array $importErrors = [];

    public function import(EmployeeImporter $importer): void
    {
        $this->clearFlash();
        $this->importErrors = [];

        $this->validate(['file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120']);

        $result = $importer->import($this->file->getRealPath());
        $errorCount = count($result['errors']);
        session()->flash('employees_success', "Impor selesai: {$result['created']} baru, {$result['updated']} diperbarui, {$errorCount} baris bermasalah.");

        if ($errorCount > 0) {
            session()->flash('employees_error', "{$errorCount} baris tidak dapat diimpor. Periksa rinciannya di bawah.");
            session()->flash('employees_import_errors', array_slice($result['errors'], 0, 50));
        }

        $this->redirectRoute('admin.employees');
    }

    public function render()
    {
        return view('livewire.admin.import-employees', [
            'headers' => EmployeeImporter::HEADERS,
            'branches' => Employee::BRANCH_CODES,
        ]);
    }
}
