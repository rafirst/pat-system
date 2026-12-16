<?php

namespace Tests\Feature\Hr;

use App\Livewire\Hr\PeriodProgress;
use App\Livewire\Hr\PeriodShow;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\PeriodExtension;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PeriodProgressTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_progress_is_available_on_its_own_page_instead_of_period_details(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9001',
            'nama' => 'Head Satu',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9002',
            'nama' => 'Karyawan Satu',
            'atasan_id' => $head->id,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodProgress::class, ['period' => $period->id])
            ->assertSee('Progres per penilai')
            ->assertSee('Pemantauan Penilaian')
            ->assertSee('Kembali ke Periode PAT')
            ->assertSee('Head Satu')
            ->assertSee('Tinjau')
            ->assertSee('Isi atas nama')
            ->assertSee('kosongkan tanggal untuk menghapusnya');

        $this->actingAs($hr)
            ->get(route('hr.progress', $period->id))
            ->assertOk()
            ->assertSee('Progres Penilai')
            ->assertSee('Head Satu');

        Livewire::actingAs($hr)
            ->test(PeriodShow::class, ['period' => $period->id])
            ->assertDontSee('<h2 class="font-bold">Progres per penilai</h2>', false)
            ->assertDontSee(route('hr.progress', $period->id), false);
    }

    public function test_progress_uses_the_current_manager_for_untouched_evaluations(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $anita = Employee::create([
            'id_karyawan' => '9010',
            'nama' => 'Anita Agustina',
        ]);
        $eka = Employee::create([
            'id_karyawan' => '9011',
            'nama' => 'EKA MUTIARA AGUSTIN M',
            'atasan_id' => $anita->id,
        ]);
        $subordinate = Employee::create([
            'id_karyawan' => '9012',
            'nama' => 'Bawahan Anita',
            'atasan_id' => $anita->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $subordinate->id,
            'evaluator_employee_id' => $eka->id,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodProgress::class, ['period' => $period->id])
            ->assertSee('Anita Agustina')
            ->assertDontSee('EKA MUTIARA AGUSTIN M');

        $this->assertSame($anita->id, $evaluation->fresh()->evaluator_employee_id);
    }

    public function test_director_progress_combines_direct_reports_assigned_to_the_director_account(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $director = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'is_active' => true,
        ]);
        $headUser = User::factory()->create([
            'role' => User::ROLE_HEAD,
            'is_active' => true,
        ]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '9002',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9003',
            'nama' => 'Head Satu',
            'atasan_id' => $directorEmployee->id,
            'user_id' => $headUser->id,
        ]);
        $directorSubordinate = Employee::create([
            'id_karyawan' => '9004',
            'nama' => 'Bawahan Direksi Satu',
            'atasan_id' => $directorEmployee->id,
        ]);
        $directorSubordinateWithLinkedEvaluator = Employee::create([
            'id_karyawan' => '9005',
            'nama' => 'Bawahan Direksi Dua',
            'atasan_id' => $directorEmployee->id,
        ]);
        $headSubordinate = Employee::create([
            'id_karyawan' => '9006',
            'nama' => 'Bawahan Head Satu',
            'atasan_id' => $head->id,
        ]);
        $headSubordinateFinal = Employee::create([
            'id_karyawan' => '9007',
            'nama' => 'Bawahan Head Dua',
            'atasan_id' => $head->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $head->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directorSubordinate->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directorSubordinateWithLinkedEvaluator->id,
            'evaluator_employee_id' => $directorEmployee->id,
            'status' => Evaluation::SUBMITTED,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $headSubordinate->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::DRAFT,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $headSubordinateFinal->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::FINAL,
        ]);

        $progress = Livewire::actingAs($hr)->test(PeriodProgress::class, ['period' => $period->id]);
        $html = $progress->html();
        preg_match('/<tr wire:key="team-direksi">(.*?)<\/tr>/s', $html, $directorRow);
        preg_match('/<tr wire:key="team-'.$head->id.'">(.*?)<\/tr>/s', $html, $headRow);

        $this->assertCount(2, $directorRow);
        $directorRowText = preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<!--.*?-->/s', '', $directorRow[1])));
        $this->assertStringContainsString('Direksi 3 2 0 1 0', $directorRowText);
        $this->assertCount(2, $headRow);
        $headRowText = preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<!--.*?-->/s', '', $headRow[1])));
        $this->assertStringContainsString('Head Satu 2 1 0 0 1', $headRowText);
        $progress->assertDontSee('<tr wire:key="team-'.$directorEmployee->id.'">', false);
    }

    public function test_progress_lists_fifteen_evaluators_per_page(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);

        for ($evaluatorNumber = 1; $evaluatorNumber <= 16; $evaluatorNumber++) {
            $evaluator = Employee::create([
                'id_karyawan' => (string) (9100 + $evaluatorNumber),
                'nama' => sprintf('Head %02d', $evaluatorNumber),
            ]);
            $employee = Employee::create([
                'id_karyawan' => (string) (9200 + $evaluatorNumber),
                'nama' => sprintf('Karyawan %02d', $evaluatorNumber),
            ]);
            Evaluation::create([
                'period_id' => $period->id,
                'employee_id' => $employee->id,
                'evaluator_employee_id' => $evaluator->id,
                'status' => Evaluation::DRAFT,
            ]);
        }

        $component = Livewire::actingAs($hr)
            ->test(PeriodProgress::class, ['period' => $period->id])
            ->assertSee('Head 01')
            ->assertSee('Head 15')
            ->assertDontSee('Head 16')
            ->assertSee('Menampilkan 1&ndash;15 dari 16 penilai', false)
            ->assertSeeHtml('wire:click="setPage(1)"')
            ->assertSeeHtml('wire:click="setPage(2)"');
        preg_match_all('/<tr wire:key="team-\d+">/', $component->html(), $displayedRows);
        $this->assertCount(15, $displayedRows[0]);

        $component->call('setPage', 2)
            ->assertSee('Head 16')
            ->assertDontSee('Head 01')
            ->assertSee('Menampilkan 16&ndash;16 dari 16 penilai', false);
    }

    public function test_deadline_extension_can_be_created_updated_and_removed_from_progress_page(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9003',
            'nama' => 'Head Dua',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9004',
            'nama' => 'Karyawan Dua',
            'atasan_id' => $head->id,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::DRAFT,
        ]);

        $progress = Livewire::actingAs($hr)->test(PeriodProgress::class, ['period' => $period->id]);
        $progress->call('setExtension', $head->id, '2026-12-30')
            ->assertSet('ok', 'Perpanjangan deadline tersimpan.');

        $this->assertSame(
            '2026-12-30',
            PeriodExtension::where('period_id', $period->id)
                ->where('evaluator_employee_id', $head->id)
                ->firstOrFail()
                ->deadline
                ->toDateString(),
        );

        $progress->call('setExtension', $head->id, '2026-12-31');

        $this->assertSame(
            '2026-12-31',
            PeriodExtension::where('period_id', $period->id)
                ->where('evaluator_employee_id', $head->id)
                ->firstOrFail()
                ->deadline
                ->toDateString(),
        );

        $progress->call('setExtension', $head->id, '')
            ->assertSet('ok', 'Perpanjangan dihapus.');

        $this->assertDatabaseMissing('period_extensions', [
            'period_id' => $period->id,
            'evaluator_employee_id' => $head->id,
        ]);
    }

    public function test_invalid_deadline_extension_is_rejected_without_saving(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9005',
            'nama' => 'Head Tiga',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9006',
            'nama' => 'Karyawan Tiga',
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodProgress::class, ['period' => $period->id])
            ->call('setExtension', $head->id, 'bukan-tanggal')
            ->assertHasErrors(['date' => 'date_format']);

        $this->assertDatabaseMissing('period_extensions', [
            'period_id' => $period->id,
            'evaluator_employee_id' => $head->id,
        ]);
    }

    public function test_deadline_extension_requires_an_evaluator_assigned_to_the_period(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9009',
            'nama' => 'Head Lima',
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodProgress::class, ['period' => $period->id])
            ->call('setExtension', $head->id, '2026-12-31')
            ->assertSet('err', 'Penilai tidak ditemukan pada periode ini.');

        $this->assertDatabaseMissing('period_extensions', [
            'period_id' => $period->id,
            'evaluator_employee_id' => $head->id,
        ]);
    }

    public function test_deadline_extension_cannot_be_changed_for_a_closed_period(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9007',
            'nama' => 'Head Empat',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9008',
            'nama' => 'Karyawan Empat',
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::FINAL,
        ]);
        PeriodExtension::create([
            'period_id' => $period->id,
            'evaluator_employee_id' => $head->id,
            'deadline' => '2026-12-30',
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodProgress::class, ['period' => $period->id])
            ->call('setExtension', $head->id, '2026-12-31')
            ->assertSet('err', 'Perpanjangan deadline hanya dapat diubah saat periode berjalan.');

        $this->assertSame(
            '2026-12-30',
            PeriodExtension::where('period_id', $period->id)
                ->where('evaluator_employee_id', $head->id)
                ->firstOrFail()
                ->deadline
                ->toDateString(),
        );
    }

    public function test_users_without_hr_access_cannot_open_progress_page(): void
    {
        $head = User::factory()->create([
            'role' => User::ROLE_HEAD,
            'is_active' => true,
        ]);

        $this->actingAs($head)
            ->get(route('hr.progress'))
            ->assertForbidden();
    }
}
