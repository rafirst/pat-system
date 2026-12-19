<?php

namespace Tests\Feature\Hr;

use App\Livewire\Hr\PeriodEdit;
use App\Livewire\Hr\PeriodIndex;
use App\Mail\PatMail;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use App\Services\Pat\NotificationService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class PeriodIndexTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_period_criteria_are_saved_only_after_settings_are_submitted(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $previousPeriod = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);
        PeriodCriterion::create([
            'period_id' => $previousPeriod->id,
            'nama' => 'Kualitas Kerja',
            'urutan' => 1,
        ]);

        $creation = Livewire::actingAs($hr)
            ->test(PeriodIndex::class)
            ->set('tahun', '2027')
            ->set('nama', 'PAT 2027')
            ->call('create');
        $newPeriod = Period::where('tahun', 2027)->firstOrFail();

        $creation->assertRedirect(route('hr.periods.edit', $newPeriod->id));
        $this->assertDatabaseMissing('period_criteria', [
            'period_id' => $newPeriod->id,
        ]);

        $edit = Livewire::actingAs($hr)
            ->test(PeriodEdit::class, ['period' => $newPeriod->id])
            ->assertSet('criteriaNames', ['Kualitas Kerja'])
            ->set('criteriaNames', ['Pelayanan Head', 'Kerja Sama']);

        $this->assertDatabaseMissing('period_criteria', [
            'period_id' => $newPeriod->id,
        ]);

        $edit->call('saveSettings')
            ->assertRedirectToRoute('hr.periods');

        $this->assertDatabaseHas('period_criteria', [
            'period_id' => $newPeriod->id,
            'nama' => 'Pelayanan Head',
            'urutan' => 1,
        ]);
        $this->assertDatabaseHas('period_criteria', [
            'period_id' => $newPeriod->id,
            'nama' => 'Kerja Sama',
            'urutan' => 2,
        ]);
        $this->assertDatabaseMissing('period_criteria', [
            'period_id' => $newPeriod->id,
            'nama' => 'Kualitas Kerja',
        ]);
    }

    public function test_opening_ready_period_requests_hr_and_head_assessments(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::DRAFT,
            'deadline' => '2026-12-31',
        ]);
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kualitas Kerja',
            'urutan' => 1,
        ]);
        Employee::create([
            'id_karyawan' => '9002',
            'nama' => 'Karyawan Satu',
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodIndex::class)
            ->assertSee('Buka periode')
            ->assertSee(route('hr.periods.show', $period->id), false)
            ->assertSee(route('hr.periods.edit', $period->id), false)
            ->call('openPeriod', $period->id)
            ->assertSet(
                'ok',
                'Periode dibuka untuk 1 karyawan; 0 email pemberitahuan diantrikan. Penilaian HR dan masing-masing Head diperlukan untuk 1 karyawan.',
            )
            ->assertDontSee('Buka periode')
            ->assertDontSee(route('hr.periods.edit', $period->id), false);

        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'status' => Period::OPEN,
        ]);
    }

    public function test_open_period_can_be_reminded_and_closed_from_index(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $headUser = User::factory()->create([
            'role' => User::ROLE_HEAD,
            'email' => 'head@example.test',
            'is_active' => true,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9003',
            'nama' => 'Head Satu',
            'user_id' => $headUser->id,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9004',
            'nama' => 'Karyawan Satu',
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::DRAFT,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $head->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::FINAL,
        ]);
        Mail::fake();

        $page = Livewire::actingAs($hr)
            ->test(PeriodIndex::class)
            ->assertSee('aria-label="Kirim pengingat PAT 2026"', false)
            ->assertSee('aria-label="Tutup periode PAT 2026"', false)
            ->call('remind', $period->id)
            ->assertSet('ok', '1 pengingat diantrikan.');

        Mail::assertQueued(
            PatMail::class,
            fn (PatMail $mail): bool => $mail->kind === NotificationService::PENGINGAT
                && $mail->hasTo($headUser->email),
        );

        $page->call('closePeriod', $period->id)
            ->assertSet('err', 'Masih ada 1 penilaian yang belum final.');

        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'status' => Period::OPEN,
        ]);

        $evaluation->update(['status' => Evaluation::FINAL]);

        $page->call('closePeriod', $period->id)
            ->assertSet('ok', 'Periode ditutup.');

        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'status' => Period::CLOSED,
        ]);

        $page->call('remind', $period->id)
            ->assertSet('err', 'Periode tidak sedang berjalan.');
    }

    public function test_open_period_can_be_deleted_from_index(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9005',
            'nama' => 'Karyawan Satu',
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kualitas Kerja',
            'urutan' => 1,
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'status' => Evaluation::DRAFT,
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodIndex::class)
            ->assertSee('<th class="text-right">Aksi</th>', false)
            ->assertSee('aria-label="Lihat detail PAT 2026"', false)
            ->assertSee('<span class="badge bg-green-50 text-green-800">', false)
            ->assertDontSee('aria-label="Edit PAT 2026"', false)
            ->assertSee('aria-label="Hapus periode PAT 2026"', false)
            ->call('deletePeriod', $period->id)
            ->assertSet('ok', 'Periode PAT 2026 berhasil dihapus.');

        $this->assertDatabaseMissing('periods', [
            'id' => $period->id,
        ]);
        $this->assertDatabaseMissing('period_criteria', [
            'period_id' => $period->id,
        ]);
        $this->assertDatabaseMissing('evaluations', [
            'id' => $evaluation->id,
        ]);
    }

    public function test_closed_period_cannot_be_deleted_from_index(): void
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

        Livewire::actingAs($hr)
            ->test(PeriodIndex::class)
            ->assertSee('<span class="badge bg-slate-100 text-slate-600">', false)
            ->assertDontSee('aria-label="Hapus periode PAT 2026"', false)
            ->call('deletePeriod', $period->id)
            ->assertSet('err', 'Hanya periode yang sedang berjalan yang bisa dihapus.');

        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'status' => Period::CLOSED,
        ]);
    }

    public function test_draft_period_cannot_be_deleted_from_index(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::DRAFT,
        ]);

        Livewire::actingAs($hr)
            ->test(PeriodIndex::class)
            ->assertSee('<span class="badge bg-amber-50 text-amber-800">', false)
            ->assertDontSee('aria-label="Hapus periode PAT 2026"', false)
            ->call('deletePeriod', $period->id)
            ->assertSet('err', 'Hanya periode yang sedang berjalan yang bisa dihapus.');

        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'status' => Period::DRAFT,
        ]);
    }
}
