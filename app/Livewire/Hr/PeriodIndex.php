<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\WithFlash;
use App\Models\Period;
use App\Services\Pat\NotificationService;
use App\Services\Pat\PeriodService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Periode PAT')]
class PeriodIndex extends Component
{
    use WithFlash;

    public string $tahun = '';

    public string $nama = '';

    public function mount(): void
    {
        $message = session()->pull('period_index_success');
        if (is_string($message)) {
            $this->success($message);
        }
    }

    public function create(PeriodService $service)
    {
        $this->clearFlash();
        $this->validate([
            'tahun' => 'required|integer|min:2020|max:2100',
            'nama' => 'required|string|max:100',
        ]);

        try {
            $period = $service->createDraft((int) $this->tahun, $this->nama);
        } catch (DomainException $e) {
            $this->fail($e->getMessage());

            return;
        }

        return redirect()->route('hr.periods.edit', $period->id);
    }

    public function openPeriod(int $periodId, PeriodService $service): void
    {
        $this->clearFlash();
        $period = Period::findOrFail($periodId);

        try {
            $info = $service->open($period);
        } catch (DomainException $e) {
            $this->fail($e->getMessage());

            return;
        }

        $message = "Periode dibuka untuk {$info['karyawan']} karyawan; {$info['email']} email pemberitahuan diantrikan.";
        if ($info['tanpa_hrd'] > 0) {
            $message .= " Perhatian: {$info['tanpa_hrd']} karyawan belum punya data HRD (dianggap tanpa pelanggaran).";
        }
        if ($info['atasan_tanpa_akun'] > 0) {
            $message .= " Perhatian: {$info['atasan_tanpa_akun']} atasan belum punya akun.";
        }

        $this->success($message);
    }

    public function remind(int $periodId, NotificationService $notifier): void
    {
        $this->clearFlash();
        $period = Period::findOrFail($periodId);

        if (! $period->isOpen()) {
            $this->fail('Periode tidak sedang berjalan.');

            return;
        }

        $this->success($notifier->notifyEvaluators($period, NotificationService::PENGINGAT).' pengingat diantrikan.');
    }

    public function closePeriod(int $periodId, PeriodService $service): void
    {
        $this->clearFlash();
        $period = Period::findOrFail($periodId);

        try {
            $service->close($period);
            $this->success('Periode ditutup.');
        } catch (DomainException $exception) {
            $this->fail($exception->getMessage());
        }
    }

    public function deletePeriod(int $periodId, PeriodService $service): void
    {
        $this->clearFlash();
        $period = Period::findOrFail($periodId);

        try {
            $service->deleteOpen($period);
        } catch (DomainException $e) {
            $this->fail($e->getMessage());

            return;
        }

        $this->success("Periode {$period->nama} berhasil dihapus.");
    }

    public function render()
    {
        return view('livewire.hr.period-index', [
            'periods' => Period::withCount('criteria')->orderByDesc('tahun')->get(),
        ]);
    }
}
