<?php

namespace Tests\Feature\Hr;

use App\Domain\Pat\QuotaCalculator;
use App\Livewire\Hr\Review;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\HrdInput;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\PeriodGrade;
use App\Models\PeriodHrdRule;
use App\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_finalize_button_disappears_after_the_team_is_finalized(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $head = Employee::create([
            'id_karyawan' => '7501',
            'nama' => 'Atasan',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7502',
            'nama' => 'Bawahan',
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        PeriodGrade::create([
            'period_id' => $period->id,
            'grade' => 'A',
            'min_score' => 0,
            'kenaikan_persen' => 9,
            'keterangan' => 'Sangat Baik',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $head->id,
            'status' => Evaluation::SUBMITTED,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 95,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.review', [$period->id, $head->id]))
            ->assertOk()
            ->assertSee('Finalkan tim');

        $component = Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => (string) $head->id])
            ->call('finalize')
            ->assertSet('ok', '1 penilaian difinalkan.')
            ->assertDontSee('Finalkan tim');

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::FINAL,
        ]);

        $component->call('finalize')
            ->assertSet('err', 'Semua penilaian tim ini sudah final.')
            ->assertDontSee('Finalkan tim');
    }

    public function test_review_lists_fifteen_employees_per_page_with_two_sliding_page_buttons(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = $this->createReviewPeriod();
        $head = Employee::create(['id_karyawan' => '7499', 'nama' => 'Atasan']);

        for ($employeeNumber = 8101; $employeeNumber <= 8161; $employeeNumber++) {
            $employee = $this->createEmployee((string) $employeeNumber);
            Evaluation::create([
                'period_id' => $period->id,
                'employee_id' => $employee->id,
                'evaluator_employee_id' => $head->id,
                'status' => Evaluation::DRAFT,
            ]);
        }

        $component = Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => (string) $head->id])
            ->assertSee('Karyawan 8101')
            ->assertSee('Karyawan 8115')
            ->assertDontSee('Karyawan 8116')
            ->assertSee('Menampilkan 1&ndash;15 dari 61 karyawan', false)
            ->assertSeeHtml('aria-label="Halaman sebelumnya"')
            ->assertSeeHtml('aria-label="Halaman berikutnya"')
            ->assertSeeHtml('wire:click="setPage(1)"')
            ->assertSeeHtml('wire:click="setPage(2)"');
        preg_match_all('/<tr wire:key="rev-\d+">/', $component->html(), $displayedRows);
        $this->assertCount(15, $displayedRows[0]);

        $component->call('setPage', 2)
            ->assertSee('Karyawan 8116')
            ->assertSee('Karyawan 8130')
            ->assertSee('Menampilkan 16&ndash;30 dari 61 karyawan', false)
            ->assertDontSee('Karyawan 8101')
            ->assertDontSee('wire:click="setPage(1)"', false)
            ->assertSeeHtml('wire:click="setPage(2)"')
            ->assertSeeHtml('wire:click="setPage(3)"');
        preg_match_all('/<tr wire:key="rev-\d+">/', $component->html(), $displayedRows);
        $this->assertCount(15, $displayedRows[0]);

        $component->call('setPage', 3)
            ->assertSee('Karyawan 8131')
            ->assertSeeHtml('wire:click="setPage(3)"')
            ->assertSeeHtml('wire:click="setPage(4)"');

        $component->call('setPage', 4)
            ->assertSee('Karyawan 8146')
            ->assertSee('Karyawan 8160')
            ->assertSeeHtml('wire:click="setPage(4)"')
            ->assertSeeHtml('wire:click="setPage(5)"');

        $component->call('setPage', 5)
            ->assertSee('Karyawan 8161')
            ->assertSee('Menampilkan 61&ndash;61 dari 61 karyawan', false)
            ->assertDontSee('Karyawan 8160')
            ->assertSeeHtml('wire:click="setPage(4)"')
            ->assertSeeHtml('wire:click="setPage(5)"');
        preg_match_all('/<tr wire:key="rev-\d+">/', $component->html(), $displayedRows);
        $this->assertCount(1, $displayedRows[0]);
    }

    public function test_over_quota_candidates_are_ranked_and_automatically_demoted_when_finalized(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = $this->createReviewPeriod([
            'bobot_hrd' => 0,
            'bobot_atasan' => 100,
            'mode_pembulatan' => QuotaCalculator::NEAREST,
        ]);
        $head = Employee::create(['id_karyawan' => '7501', 'nama' => 'Atasan']);
        $employees = [
            $this->createSubmittedEvaluation($period, $head, '7502', 97),
            $this->createSubmittedEvaluation($period, $head, '7503', 95),
            $this->createSubmittedEvaluation($period, $head, '7504', 90),
        ];

        $component = Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => (string) $head->id])
            ->assertSee('1 orang ditetapkan dari maksimal 1')
            ->assertSee('2 kandidat di luar kuota otomatis mendapat grade B')
            ->assertSee('Finalkan tim')
            ->call('finalize')
            ->assertSet('ok', '3 penilaian difinalkan.');

        $this->assertSame(3, Evaluation::where('period_id', $period->id)
            ->where('status', Evaluation::FINAL)
            ->count());

        $results = Result::where('period_id', $period->id)->get()->keyBy('employee_id');
        $this->assertSame('A', $results[$employees[0]->id]->grade);
        $this->assertSame('B', $results[$employees[1]->id]->grade);
        $this->assertSame('B', $results[$employees[2]->id]->grade);
        $this->assertSame('Baik', $results[$employees[1]->id]->keterangan);
        $this->assertSame(7.0, $results[$employees[1]->id]->kenaikan_persen);
        $this->assertSame(70.0, $results[$employees[1]->id]->besaran_kenaikan);
    }

    public function test_ties_use_head_score_then_employee_id_to_assign_the_last_a_slot(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = $this->createReviewPeriod([
            'bobot_hrd' => 50,
            'bobot_atasan' => 50,
        ]);
        PeriodHrdRule::create([
            'period_id' => $period->id,
            'rule_key' => 'sp1',
            'label' => 'Surat Peringatan 1',
            'kategori' => 'sanksi',
            'bobot' => -0.1,
        ]);
        $head = Employee::create(['id_karyawan' => '7699', 'nama' => 'Atasan']);

        $sameHeadLowId = $this->createSubmittedEvaluation($period, $head, '7602', 100);
        $sameHeadHighId = $this->createSubmittedEvaluation($period, $head, '7603', 100);
        $lowerHeadScore = $this->createSubmittedEvaluation($period, $head, '7601', 90);
        HrdInput::create([
            'period_id' => $period->id,
            'employee_id' => $sameHeadLowId->id,
            'counts' => ['sp1' => 1],
        ]);
        HrdInput::create([
            'period_id' => $period->id,
            'employee_id' => $sameHeadHighId->id,
            'counts' => ['sp1' => 1],
        ]);

        Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => (string) $head->id])
            ->call('finalize')
            ->assertSet('ok', '3 penilaian difinalkan.');

        $results = Result::where('period_id', $period->id)->get()->keyBy('employee_id');
        $this->assertSame(95.0, $results[$sameHeadLowId->id]->nilai_pat);
        $this->assertSame(95.0, $results[$sameHeadHighId->id]->nilai_pat);
        $this->assertSame(95.0, $results[$lowerHeadScore->id]->nilai_pat);
        $this->assertSame('A', $results[$sameHeadLowId->id]->grade);
        $this->assertSame('B', $results[$sameHeadHighId->id]->grade);
        $this->assertSame('B', $results[$lowerHeadScore->id]->grade);
    }

    public function test_director_team_uses_the_same_automatic_grade_quota(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = $this->createReviewPeriod([
            'bobot_hrd' => 0,
            'bobot_atasan' => 100,
        ]);
        $employees = [
            $this->createSubmittedEvaluation($period, null, '7701', 97),
            $this->createSubmittedEvaluation($period, null, '7702', 95),
            $this->createSubmittedEvaluation($period, null, '7703', 90),
        ];

        Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => '0'])
            ->call('finalize')
            ->assertSet('ok', '3 penilaian difinalkan.');

        $results = Result::where('period_id', $period->id)->get()->keyBy('employee_id');
        $this->assertSame('A', $results[$employees[0]->id]->grade);
        $this->assertSame('B', $results[$employees[1]->id]->grade);
        $this->assertSame('B', $results[$employees[2]->id]->grade);
    }

    public function test_director_review_includes_and_finalizes_assignments_linked_to_the_director_account(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '7700',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $period = $this->createReviewPeriod();
        $directorSelfEvaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directorEmployee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        $unassignedSubordinate = $this->createSubmittedEvaluation($period, null, '7701', 97);
        $linkedSubordinate = $this->createSubmittedEvaluation($period, $directorEmployee, '7702', 95);
        $unassignedEvaluation = Evaluation::where('employee_id', $unassignedSubordinate->id)->firstOrFail();
        $linkedEvaluation = Evaluation::where('employee_id', $linkedSubordinate->id)->firstOrFail();

        Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => '0'])
            ->assertSee('2 bawahan')
            ->assertDontSee($directorEmployee->nama)
            ->assertSee($unassignedSubordinate->nama)
            ->assertSee($linkedSubordinate->nama)
            ->call('finalize')
            ->assertSet('ok', '2 penilaian difinalkan.');

        $this->assertDatabaseHas('evaluations', [
            'id' => $unassignedEvaluation->id,
            'status' => Evaluation::FINAL,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $linkedEvaluation->id,
            'status' => Evaluation::FINAL,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $directorSelfEvaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
    }

    public function test_director_review_can_return_an_assignment_linked_to_the_director_account(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '7800',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $period = $this->createReviewPeriod();
        $subordinate = $this->createSubmittedEvaluation($period, $directorEmployee, '7801', 95);
        $evaluation = Evaluation::where('employee_id', $subordinate->id)->firstOrFail();

        Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => '0'])
            ->set("notes.{$evaluation->id}", 'Mohon lengkapi penilaian.')
            ->call('returnEvaluation', $evaluation->id)
            ->assertSet('ok', 'Penilaian dikembalikan ke penilai untuk direvisi.')
            ->assertSee('Menunggu revisi: Mohon lengkapi penilaian.');

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::RETURNED,
            'catatan_kembali' => 'Mohon lengkapi penilaian.',
        ]);
    }

    public function test_new_submissions_recalculate_grade_allocation_for_already_finalized_members(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = $this->createReviewPeriod([
            'bobot_hrd' => 0,
            'bobot_atasan' => 100,
        ]);
        $head = Employee::create(['id_karyawan' => '7801', 'nama' => 'Atasan']);
        $previousA = $this->createEmployee('7802');
        $previousB = $this->createEmployee('7803');

        foreach ([[$previousA, 97, 'A', 9], [$previousB, 95, 'B', 7]] as [$employee, $score, $grade, $rate]) {
            Evaluation::create([
                'period_id' => $period->id,
                'employee_id' => $employee->id,
                'evaluator_employee_id' => $head->id,
                'status' => Evaluation::FINAL,
            ]);
            Result::create([
                'period_id' => $period->id,
                'employee_id' => $employee->id,
                'nilai_hrd' => 0,
                'nilai_atasan' => $score,
                'nilai_pat' => $score,
                'grade' => $grade,
                'keterangan' => $grade === 'A' ? 'Sangat Baik' : 'Baik',
                'kenaikan_persen' => $rate,
                'gaji_terakhir' => 1000,
                'besaran_kenaikan' => $rate * 10,
                'snapshot' => ['nama' => $employee->nama],
            ]);
        }
        $newEmployee = $this->createSubmittedEvaluation($period, $head, '7804', 98);

        Livewire::actingAs($hr)
            ->test(Review::class, ['period' => $period->id, 'evaluator' => (string) $head->id])
            ->call('finalize')
            ->assertSet('ok', '1 penilaian difinalkan.');

        $results = Result::where('period_id', $period->id)->get()->keyBy('employee_id');
        $this->assertSame('B', $results[$previousA->id]->grade);
        $this->assertSame(7.0, $results[$previousA->id]->kenaikan_persen);
        $this->assertSame(70.0, $results[$previousA->id]->besaran_kenaikan);
        $this->assertSame('B', $results[$previousB->id]->grade);
        $this->assertSame('A', $results[$newEmployee->id]->grade);
    }

    private function createReviewPeriod(array $attributes = []): Period
    {
        $period = Period::create(array_merge([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
            'bobot_hrd' => 0,
            'bobot_atasan' => 100,
            'persen_kuota' => 15,
        ], $attributes));
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);

        foreach ([
            ['A', 90, 9, 'Sangat Baik'],
            ['B', 80, 7, 'Baik'],
            ['C', 60, 4, 'Cukup'],
            ['D', 0, 0, 'Kurang'],
        ] as [$grade, $minScore, $rate, $description]) {
            PeriodGrade::create([
                'period_id' => $period->id,
                'grade' => $grade,
                'min_score' => $minScore,
                'kenaikan_persen' => $rate,
                'keterangan' => $description,
            ]);
        }

        return $period;
    }

    private function createSubmittedEvaluation(
        Period $period,
        ?Employee $head,
        string $employeeId,
        float $score,
    ): Employee {
        $employee = $this->createEmployee($employeeId);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $head?->id,
            'status' => Evaluation::SUBMITTED,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => PeriodCriterion::where('period_id', $period->id)->value('id'),
            'nilai' => $score,
        ]);

        return $employee;
    }

    private function createEmployee(string $employeeId): Employee
    {
        return Employee::create([
            'id_karyawan' => $employeeId,
            'nama' => "Karyawan {$employeeId}",
            'gaji_terakhir' => 1000,
        ]);
    }
}
