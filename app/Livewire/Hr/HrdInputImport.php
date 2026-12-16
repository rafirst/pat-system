<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\WithFlash;
use App\Models\Period;
use App\Services\Pat\Import\HrdImporter;
use DomainException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Impor Absensi & Sanksi')]
class HrdInputImport extends Component
{
    use WithFileUploads;
    use WithFlash;

    public int $periodId;

    #[Locked]
    public bool $isHrPortal = false;

    public $file;

    public function mount(int $period): void
    {
        $this->authorizeAccess();
        $this->periodId = $period;
        $this->isHrPortal = request()->routeIs('hr.*');
    }

    public function import(HrdImporter $importer): void
    {
        $this->authorizeAccess();
        $this->clearFlash();
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        try {
            $period = Period::findOrFail($this->periodId);
            $result = $importer->import($period, $this->file->getRealPath());
        } catch (DomainException $exception) {
            $this->fail($exception->getMessage());

            return;
        }

        $errorCount = count($result['errors']);
        session()->flash('hrd_success', "Impor selesai: {$result['saved']} karyawan tersimpan, {$errorCount} baris bermasalah.");

        if ($errorCount > 0) {
            session()->flash('hrd_error', "{$errorCount} baris tidak dapat diimpor. Periksa rinciannya di bawah.");
            session()->flash('hrd_import_errors', array_slice($result['errors'], 0, 50));
        }

        $this->redirectRoute($this->indexRoute(), $this->periodId);
    }

    public function render()
    {
        $this->authorizeAccess();
        $period = Period::with('hrdRules')->findOrFail($this->periodId);

        $view = $this->isHrPortal ? 'livewire.hr.hrd-input-import' : 'livewire.admin.hrd-input-import';

        return view($view, ['period' => $period]);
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
