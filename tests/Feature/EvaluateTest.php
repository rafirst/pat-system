<?php

namespace Tests\Feature;

use App\Livewire\Direksi\Evaluate as DireksiEvaluate;
use App\Livewire\Direksi\EvaluationForm as DireksiEvaluationForm;
use App\Livewire\Evaluate;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use App\Services\Pat\EvaluationService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EvaluateTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_director_cannot_evaluate_an_employee_with_a_director_account(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '6999',
            'nama' => 'Direktur TAG',
            'user_id' => $director->id,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7000',
            'nama' => 'Karyawan Satu',
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $directorEvaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directorEmployee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        $employeeEvaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($director)
            ->get(route('direksi.evaluate.index'))
            ->assertOk()
            ->assertSee($employee->nama)
            ->assertDontSee($directorEmployee->nama)
            ->assertDontSee(route('direksi.evaluate.create', ['evaluation' => $directorEvaluation->id]), false);

        $this->get(route('direksi.evaluate.create', ['evaluation' => $directorEvaluation->id]))
            ->assertNotFound();

        $this->assertFalse(app(EvaluationService::class)->canEdit($directorEvaluation, $director));
        $this->assertDatabaseHas('evaluations', [
            'id' => $employeeEvaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
    }

    public function test_director_submits_each_unassigned_evaluation_individually(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        Employee::create([
            'id_karyawan' => '7000',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7001',
            'nama' => 'Karyawan Satu',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        $otherEmployee = Employee::create([
            'id_karyawan' => '7002',
            'nama' => 'Karyawan Dua',
        ]);
        $otherEvaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $otherEmployee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($director)
            ->get(route('direksi.evaluate.index'))
            ->assertOk()
            ->assertSee('ID Karyawan')
            ->assertSee('Karyawan Satu')
            ->assertSee('Penilaian Direksi')
            ->assertSee('Aksi')
            ->assertSee(route('direksi.evaluate.create', ['evaluation' => $evaluation->id]), false)
            ->assertDontSee('wire:model="scores.', false);

        $this->get(route('direksi.evaluate.create', ['evaluation' => $evaluation->id]))
            ->assertOk()
            ->assertSee('Input Penilaian Head')
            ->assertSee('Halaman penilaian kinerja untuk karyawan dalam cakupan Direksi.')
            ->assertSee('Periode PAT')
            ->assertSee(route('direksi.evaluate.index'), false)
            ->assertSee('Panduan Perhitungan Penilaian Head')
            ->assertSee('Submit')
            ->assertDontSee('Simpan draft');

        Livewire::actingAs($director)
            ->test(DireksiEvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'create'])
            ->set("scores.{$criterion->id}", '85')
            ->call('save')
            ->assertRedirect(route('direksi.evaluate.index'));

        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 85,
        ]);

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::SUBMITTED,
            'filled_by_user_id' => $director->id,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $otherEvaluation->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->get(route('direksi.evaluate.index'))
            ->assertOk()
            ->assertSee('Karyawan Dua')
            ->assertSee(route('direksi.evaluate.show', ['evaluation' => $evaluation->id]), false)
            ->assertDontSee('Kirim penilaian Head');
    }

    public function test_director_submits_an_existing_direct_report_evaluation_individually(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '7013',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $head = Employee::create([
            'id_karyawan' => '7014',
            'nama' => 'Head Lapor Direksi',
            'atasan_id' => $directorEmployee->id,
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $head->id,
            'evaluator_employee_id' => $directorEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($director)
            ->get(route('direksi.evaluate.index'))
            ->assertOk()
            ->assertSee('Head Lapor Direksi')
            ->assertSee('Penilaian Direksi')
            ->assertDontSee('Batas pengisian')
            ->assertSee(route('direksi.evaluate.create', ['evaluation' => $evaluation->id]), false);

        Livewire::actingAs($director)
            ->test(DireksiEvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'create'])
            ->set("scores.{$criterion->id}", '85')
            ->call('save')
            ->assertRedirect(route('direksi.evaluate.index'));

        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 85,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::SUBMITTED,
            'filled_by_user_id' => $director->id,
        ]);
    }

    public function test_director_must_fill_every_criterion_before_submitting_an_evaluation(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $firstCriterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $secondCriterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Disiplin',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7015',
            'nama' => 'Karyawan Belum Lengkap',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($director)
            ->test(DireksiEvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'create'])
            ->set("scores.{$firstCriterion->id}", '85')
            ->call('save')
            ->assertHasErrors(["scores.{$secondCriterion->id}" => 'required'])
            ->assertSee('Nilai wajib diisi untuk setiap kriteria.');

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
        ]);
    }

    public function test_hr_cannot_edit_or_open_unassigned_evaluations(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7006',
            'nama' => 'Head Tanpa Atasan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($hr)
            ->get(route('direksi.evaluate.index'))
            ->assertForbidden();
        $this->get(route('direksi.evaluate.edit', ['evaluation' => $evaluation->id]))
            ->assertForbidden();

        $this->assertDatabaseMissing('evaluation_scores', ['evaluation_id' => $evaluation->id]);
    }

    public function test_director_can_clear_returned_draft_scores_without_deleting_the_evaluation(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7007',
            'nama' => 'Head Tanpa Atasan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::RETURNED,
            'catatan_kembali' => 'Mohon revisi nilai.',
            'returned_at' => now(),
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 65,
        ]);

        Livewire::actingAs($director)
            ->test(DireksiEvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'edit'])
            ->call('delete')
            ->assertRedirect(route('direksi.evaluate.index'));

        $this->assertModelExists($evaluation);
        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::DRAFT,
            'catatan_kembali' => null,
            'returned_at' => null,
        ]);
        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
        ]);
    }

    public function test_head_submits_evaluations_individually_and_has_no_bulk_submit_button(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7003',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7004',
            'nama' => 'Bawahan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        $employeeWithScores = Employee::create([
            'id_karyawan' => '7005',
            'nama' => 'Bawahan Terisi',
        ]);
        $evaluationWithScores = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employeeWithScores->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluationWithScores->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 85,
        ]);

        $this->actingAs($head)
            ->get(route('evaluate.index'))
            ->assertOk()
            ->assertSee('Evaluasi Kinerja')
            ->assertSee('Penilaian PAT 2026')
            ->assertSee('ID Karyawan')
            ->assertSee('Nama')
            ->assertSee('Divisi')
            ->assertSee('Jabatan')
            ->assertSee('Cabang')
            ->assertSee('Aksi')
            ->assertDontSee('Panduan Perhitungan Penilaian Head')
            ->assertSee(route('evaluate.create', ['evaluation' => $evaluation->id]), false)
            ->assertSee(route('evaluate.edit', ['evaluation' => $evaluationWithScores->id]), false)
            ->assertSee('aria-label="Input penilaian Bawahan"', false)
            ->assertSee('M12 5v14m-7-7h14', false)
            ->assertSee('aria-label="Edit penilaian Bawahan Terisi"', false)
            ->assertSee('m15 5 4 4', false);

        Livewire::test(Evaluate::class)
            ->assertDontSee('Kirim semua penilaian ke HR')
            ->assertDontSee('Panduan Perhitungan Penilaian Head')
            ->assertSee('Bawahan')
            ->assertSee(route('evaluate.create', ['evaluation' => $evaluation->id]), false)
            ->assertSee(route('evaluate.import'), false)
            ->assertDontSee('wire:model="scores.', false);
    }

    public function test_hr_and_admin_render_separate_team_evaluation_views(): void
    {
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7020',
            'nama' => 'Atasan',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7021',
            'nama' => 'Bawahan',
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        Livewire::actingAs($hr)
            ->test(Evaluate::class, ['evaluator' => (string) $headEmployee->id])
            ->assertSee('Anda mengisi atas nama penilai ini; pengisian tercatat atas nama Anda.')
            ->assertSee('Bawahan')
            ->assertSee('Simpan draft');

        Livewire::actingAs($admin)
            ->test(Evaluate::class, ['evaluator' => (string) $headEmployee->id])
            ->assertDontSee('Anda mengisi atas nama penilai ini; pengisian tercatat atas nama Anda.')
            ->assertSee('Bawahan')
            ->assertSee('Simpan draft');
    }

    public function test_hr_evaluation_list_shows_fifteen_employees_per_page(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $head = Employee::create([
            'id_karyawan' => '7022',
            'nama' => 'Atasan',
        ]);

        for ($employeeNumber = 1; $employeeNumber <= 16; $employeeNumber++) {
            $employee = Employee::create([
                'id_karyawan' => (string) (7100 + $employeeNumber),
                'nama' => sprintf('Bawahan %02d', $employeeNumber),
            ]);
            Evaluation::create([
                'period_id' => $period->id,
                'employee_id' => $employee->id,
                'evaluator_employee_id' => $head->id,
                'status' => Evaluation::DRAFT,
            ]);
        }

        $component = Livewire::actingAs($hr)
            ->test(Evaluate::class, ['evaluator' => (string) $head->id])
            ->assertSee('Bawahan 01')
            ->assertSee('Bawahan 15')
            ->assertDontSee('Bawahan 16')
            ->assertSee('Menampilkan 1&ndash;15 dari 16 karyawan', false)
            ->assertSeeHtml('wire:click="setPage(1)"')
            ->assertSeeHtml('wire:click="setPage(2)"');
        preg_match_all('/<tr wire:key="eval-\d+">/', $component->html(), $displayedRows);
        $this->assertCount(15, $displayedRows[0]);

        $component->call('setPage', 2)
            ->assertSee('Bawahan 16')
            ->assertDontSee('Bawahan 01')
            ->assertSee('Menampilkan 16&ndash;16 dari 16 karyawan', false);
    }

    public function test_head_cannot_submit_all_evaluations_as_a_team(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7011',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7012',
            'nama' => 'Bawahan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($head)
            ->test(Evaluate::class)
            ->call('submit')
            ->assertForbidden();

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
    }

    public function test_submitted_evaluations_are_read_only_and_the_index_has_no_bulk_submit_button(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7002',
            'nama' => 'Karyawan Satu',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::SUBMITTED,
        ]);

        $this->actingAs($director);

        Livewire::test(DireksiEvaluate::class)
            ->assertSee('Dikirim')
            ->assertDontSee('Simpan draft')
            ->assertDontSee('Kirim ke HR')
            ->assertDontSee('Kirim penilaian');

        Livewire::actingAs($director)
            ->test(DireksiEvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'show'])
            ->assertSee('Detail Penilaian Head')
            ->assertDontSee('Kirim penilaian')
            ->assertDontSee('Simpan draft');
    }
}
