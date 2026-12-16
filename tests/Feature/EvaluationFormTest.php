<?php

namespace Tests\Feature;

use App\Livewire\EvaluationForm;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EvaluationFormTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_head_submits_a_complete_individual_evaluation_to_hr(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7101',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = $this->createOpenPeriod();
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7102',
            'nama' => 'Bawahan Satu',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($head)
            ->get(route('evaluate.create', ['evaluation' => $evaluation->id]))
            ->assertOk()
            ->assertSee('Input Penilaian')
            ->assertSee('Penilaian Kinerja')
            ->assertSee('2026 (Berjalan)')
            ->assertSee('Bawahan Satu')
            ->assertSee('Kirim ke HR')
            ->assertDontSee('Simpan draft')
            ->assertSee('Panduan Perhitungan Penilaian Head')
            ->assertSee('Rentang Nilai')
            ->assertSee('Sangat Baik');

        Livewire::actingAs($head)
            ->test(EvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'create'])
            ->set("scores.{$criterion->id}", '85')
            ->call('save')
            ->assertRedirectToRoute('evaluate.index');

        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 85,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::SUBMITTED,
        ]);
        $this->assertNotNull($evaluation->fresh()->submitted_at);
    }

    public function test_head_can_resubmit_a_returned_evaluation_to_hr(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7201',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = $this->createOpenPeriod();
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7202',
            'nama' => 'Bawahan Dua',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::RETURNED,
            'catatan_kembali' => 'Mohon revisi nilai.',
            'returned_at' => now(),
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 65,
        ]);

        Livewire::actingAs($head)
            ->test(EvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'edit'])
            ->assertSet("scores.{$criterion->id}", '65.00')
            ->set("scores.{$criterion->id}", '75')
            ->call('save')
            ->assertRedirectToRoute('evaluate.index');

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::SUBMITTED,
            'catatan_kembali' => null,
            'returned_at' => null,
        ]);
        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 75,
        ]);
    }

    public function test_head_cannot_open_another_heads_evaluation(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        Employee::create([
            'id_karyawan' => '7300',
            'nama' => 'Atasan Login',
            'user_id' => $head->id,
        ]);
        $otherHeadEmployee = Employee::create([
            'id_karyawan' => '7301',
            'nama' => 'Atasan Lain',
        ]);
        $period = $this->createOpenPeriod();
        $employee = Employee::create([
            'id_karyawan' => '7302',
            'nama' => 'Bawahan Tiga',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $otherHeadEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($head)
            ->get(route('evaluate.edit', ['evaluation' => $evaluation->id]))
            ->assertNotFound();
    }

    public function test_hr_cannot_open_a_head_evaluation_form(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = $this->createOpenPeriod();
        $employee = Employee::create([
            'id_karyawan' => '7351',
            'nama' => 'Bawahan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($hr)
            ->get(route('evaluate.edit', ['evaluation' => $evaluation->id]))
            ->assertForbidden();
    }

    public function test_submitted_evaluation_is_read_only_for_the_head(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7352',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = $this->createOpenPeriod();
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7353',
            'nama' => 'Bawahan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::SUBMITTED,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 80,
        ]);

        $this->actingAs($head)
            ->get(route('evaluate.show', ['evaluation' => $evaluation->id]))
            ->assertOk()
            ->assertSee('Detail Penilaian')
            ->assertSee('80')
            ->assertDontSee('Panduan Perhitungan Penilaian Head')
            ->assertDontSee('wire:submit="save"', false)
            ->assertDontSee('Simpan draft');

        $this->get(route('evaluate.edit', ['evaluation' => $evaluation->id]))
            ->assertRedirect(route('evaluate.show', ['evaluation' => $evaluation->id]));
    }

    public function test_head_cannot_save_a_score_outside_the_allowed_range(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7401',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = $this->createOpenPeriod();
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7402',
            'nama' => 'Bawahan Empat',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($head)
            ->test(EvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'create'])
            ->set("scores.{$criterion->id}", '101')
            ->call('save')
            ->assertHasErrors(["scores.{$criterion->id}"]);

        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
        ]);
    }

    public function test_head_cannot_submit_an_individual_evaluation_with_a_missing_score(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '7451',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = $this->createOpenPeriod();
        $firstCriterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $secondCriterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kehadiran',
            'urutan' => 2,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7452',
            'nama' => 'Bawahan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($head)
            ->test(EvaluationForm::class, ['evaluation' => $evaluation->id, 'mode' => 'create'])
            ->set("scores.{$firstCriterion->id}", '85')
            ->call('save')
            ->assertHasErrors(["scores.{$secondCriterion->id}"]);

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $firstCriterion->id,
        ]);
    }

    private function createOpenPeriod(): Period
    {
        return Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
    }
}
