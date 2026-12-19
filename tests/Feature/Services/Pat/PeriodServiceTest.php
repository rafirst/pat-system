<?php

namespace Tests\Feature\Services\Pat;

use App\Domain\Pat\QuotaCalculator;
use App\Mail\PatMail;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\PeriodGrade;
use App\Models\PeriodHrdRule;
use App\Models\User;
use App\Services\Pat\NotificationService;
use App\Services\Pat\PeriodService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PeriodServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_period_uses_updated_weights_and_salary_rates(): void
    {
        $previousPeriod = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
            'bobot_hrd' => 50,
            'bobot_atasan' => 50,
        ]);
        PeriodCriterion::create([
            'period_id' => $previousPeriod->id,
            'nama' => 'Kualitas Kerja',
            'urutan' => 1,
        ]);
        foreach ([
            ['A', 91, 8, 'Sangat Baik - Kenaikan Gaji 8%'],
            ['B', 80, 6, 'Baik - Kenaikan Gaji 6%'],
            ['C', 60, 4, 'Cukup - Kenaikan Gaji 4%'],
            ['D', 0, 0, 'Kurang - Tidak ada kenaikan Gaji'],
        ] as [$grade, $minScore, $rate, $description]) {
            PeriodGrade::create([
                'period_id' => $previousPeriod->id,
                'grade' => $grade,
                'min_score' => $minScore,
                'kenaikan_persen' => $rate,
                'keterangan' => $description,
            ]);
        }
        PeriodHrdRule::create([
            'period_id' => $previousPeriod->id,
            'rule_key' => 'sp1',
            'label' => 'Surat Peringatan 1',
            'kategori' => 'sanksi',
            'bobot' => -0.5,
        ]);

        $service = new PeriodService(new NotificationService);
        $newPeriod = $service->createDraft(2027, 'PAT 2027');
        $newPeriod->load('grades');
        $grades = $newPeriod->grades->keyBy('grade');

        $this->assertSame(30.0, $newPeriod->bobot_hrd);
        $this->assertSame(70.0, $newPeriod->bobot_atasan);
        $this->assertSame(QuotaCalculator::CEIL, $newPeriod->mode_pembulatan);
        $this->assertSame(100.0, $grades['A+']->min_score);
        $this->assertSame(9.0, $grades['A+']->kenaikan_persen);
        $this->assertSame(90.0, $grades['A']->min_score);
        $this->assertSame(8.0, $grades['A']->kenaikan_persen);
        $this->assertSame(80.0, $grades['B']->min_score);
        $this->assertSame(7.0, $grades['B']->kenaikan_persen);
        $this->assertSame(70.0, $grades['C']->min_score);
        $this->assertSame(5.0, $grades['C']->kenaikan_persen);
        $this->assertSame(0.0, $grades['D']->kenaikan_persen);
        $this->assertSame('Istimewa - Kenaikan Gaji 9%', $grades['A+']->keterangan);
        $this->assertSame('Sangat Baik - Kenaikan Gaji 8%', $grades['A']->keterangan);
        $this->assertSame('Baik - Kenaikan Gaji 7%', $grades['B']->keterangan);
        $this->assertDatabaseMissing('period_criteria', [
            'period_id' => $newPeriod->id,
        ]);
        $this->assertDatabaseHas('period_hrd_rules', [
            'period_id' => $newPeriod->id,
            'rule_key' => 'sp1',
            'kategori' => 'sanksi',
        ]);
    }

    public function test_new_period_uses_ceiling_rounding_regardless_of_previous_mode(): void
    {
        Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
            'mode_pembulatan' => QuotaCalculator::MIN1,
        ]);

        $newPeriod = (new PeriodService(new NotificationService))->createDraft(2027, 'PAT 2027');

        $this->assertSame(QuotaCalculator::CEIL, $newPeriod->mode_pembulatan);
    }

    public function test_open_period_excludes_director_and_notifies_director_to_evaluate_heads(): void
    {
        Mail::fake();
        $director = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'email' => 'direktur@example.test',
            'is_active' => true,
        ]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '9001',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $head = User::factory()->create([
            'role' => User::ROLE_HEAD,
            'email' => 'head@example.test',
            'is_active' => true,
        ]);
        $headEmployee = Employee::create([
            'id_karyawan' => '9002',
            'nama' => 'Head',
            'user_id' => $head->id,
        ]);
        $directorReport = Employee::create([
            'id_karyawan' => '9004',
            'nama' => 'Head Langsung Direksi',
            'atasan_id' => $directorEmployee->id,
        ]);
        $subordinate = Employee::create([
            'id_karyawan' => '9003',
            'nama' => 'Karyawan',
            'atasan_id' => $headEmployee->id,
        ]);
        $period = Period::create([
            'tahun' => 2027,
            'nama' => 'PAT 2027',
            'status' => Period::DRAFT,
            'deadline' => '2027-12-31',
        ]);
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);

        $result = (new PeriodService(new NotificationService))->open($period);

        $this->assertSame(3, $result['karyawan']);
        $this->assertDatabaseHas('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $headEmployee->id,
            'evaluator_employee_id' => null,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $subordinate->id,
            'evaluator_employee_id' => $headEmployee->id,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $directorReport->id,
            'evaluator_employee_id' => null,
        ]);
        $this->assertDatabaseMissing('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $directorEmployee->id,
        ]);

        Mail::assertQueued(PatMail::class, fn (PatMail $mail): bool => $mail->isDirector
            && $mail->hasTo($director->email)
            && $mail->sisa === 2
            && $mail->url === route('direksi.evaluate.index'));
    }

    public function test_director_reminder_covers_existing_direct_reports_assigned_to_their_employee_record(): void
    {
        Mail::fake();
        $director = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'email' => 'direktur@example.test',
            'is_active' => true,
        ]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '9011',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9012',
            'nama' => 'Head Lapor Direksi',
            'atasan_id' => $directorEmployee->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $head->id,
            'evaluator_employee_id' => $directorEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $sent = (new NotificationService)->notifyEvaluators($period, NotificationService::PENGINGAT);

        $this->assertSame(1, $sent);
        Mail::assertQueued(PatMail::class, fn (PatMail $mail): bool => $mail->isDirector
            && $mail->hasTo($director->email)
            && $mail->sisa === 1
            && $mail->url === route('direksi.evaluate.index'));
    }

    public function test_open_roster_sync_reassigns_only_untouched_drafts_to_the_current_manager(): void
    {
        $anita = Employee::create([
            'id_karyawan' => '9010',
            'nama' => 'Anita Agustina',
        ]);
        $eka = Employee::create([
            'id_karyawan' => '9011',
            'nama' => 'EKA MUTIARA AGUSTIN M',
            'atasan_id' => $anita->id,
        ]);
        $actor = User::factory()->create(['role' => User::ROLE_HEAD]);
        $untouchedEmployee = Employee::create([
            'id_karyawan' => '9012',
            'nama' => 'Bawahan Tanpa Nilai',
            'atasan_id' => $anita->id,
        ]);
        $scoredEmployee = Employee::create([
            'id_karyawan' => '9013',
            'nama' => 'Bawahan Dengan Nilai',
            'atasan_id' => $anita->id,
        ]);
        $filledEmployee = Employee::create([
            'id_karyawan' => '9014',
            'nama' => 'Bawahan Dengan Pengisi',
            'atasan_id' => $anita->id,
        ]);
        $period = Period::create([
            'tahun' => 2027,
            'nama' => 'PAT 2027',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $untouched = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $untouchedEmployee->id,
            'evaluator_employee_id' => $eka->id,
            'status' => Evaluation::DRAFT,
        ]);
        $scored = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $scoredEmployee->id,
            'evaluator_employee_id' => $eka->id,
            'status' => Evaluation::DRAFT,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $scored->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 85,
        ]);
        $filled = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $filledEmployee->id,
            'evaluator_employee_id' => $eka->id,
            'status' => Evaluation::DRAFT,
            'filled_by_user_id' => $actor->id,
        ]);

        (new PeriodService(new NotificationService))->syncOpenPeriodRoster($period);

        $this->assertDatabaseHas('evaluations', [
            'id' => $untouched->id,
            'evaluator_employee_id' => $anita->id,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $scored->id,
            'evaluator_employee_id' => $eka->id,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $filled->id,
            'evaluator_employee_id' => $eka->id,
            'filled_by_user_id' => $actor->id,
        ]);
    }

    public function test_open_roster_sync_removes_only_empty_draft_evaluations_for_director_employees(): void
    {
        $director = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'is_active' => true,
        ]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '9015',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $directorWithDraftWork = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'is_active' => true,
        ]);
        $directorWithDraftWorkEmployee = Employee::create([
            'id_karyawan' => '9016',
            'nama' => 'Direktur dengan draft terisi',
            'user_id' => $directorWithDraftWork->id,
        ]);
        $directorWithSubmission = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'is_active' => true,
        ]);
        $directorWithSubmissionEmployee = Employee::create([
            'id_karyawan' => '9017',
            'nama' => 'Direktur dengan penilaian terkirim',
            'user_id' => $directorWithSubmission->id,
        ]);
        $period = Period::create([
            'tahun' => 2027,
            'nama' => 'PAT 2027',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $emptyDraft = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directorEmployee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        $draftWithScores = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directorWithDraftWorkEmployee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
            'filled_by_user_id' => $directorWithDraftWork->id,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $draftWithScores->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 85,
        ]);
        $submittedEvaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directorWithSubmissionEmployee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::SUBMITTED,
        ]);

        (new PeriodService(new NotificationService))->syncOpenPeriodRoster($period);

        $this->assertDatabaseMissing('evaluations', ['id' => $emptyDraft->id]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $draftWithScores->id,
            'status' => Evaluation::DRAFT,
            'filled_by_user_id' => $directorWithDraftWork->id,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $submittedEvaluation->id,
            'status' => Evaluation::SUBMITTED,
        ]);
    }

    public function test_closing_period_enrolls_missing_active_employees_and_waits_for_finalization(): void
    {
        $director = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'is_active' => true,
        ]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '9021',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $newHead = Employee::create([
            'id_karyawan' => '9022',
            'nama' => 'Head Baru',
            'atasan_id' => $directorEmployee->id,
        ]);
        $period = Period::create([
            'tahun' => 2027,
            'nama' => 'PAT 2027',
            'status' => Period::OPEN,
        ]);
        $service = new PeriodService(new NotificationService);

        try {
            $service->close($period);
            $this->fail('The period must remain open until the new evaluation is final.');
        } catch (\DomainException $exception) {
            $this->assertSame('Masih ada 1 penilaian yang belum final.', $exception->getMessage());
        }

        $this->assertDatabaseHas('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $newHead->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'status' => Period::OPEN,
        ]);

        Evaluation::where('period_id', $period->id)
            ->where('employee_id', $newHead->id)
            ->update(['status' => Evaluation::FINAL]);

        $service->close($period->fresh());

        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'status' => Period::CLOSED,
        ]);
    }
}
