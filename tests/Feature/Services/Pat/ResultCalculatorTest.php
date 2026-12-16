<?php

namespace Tests\Feature\Services\Pat;

use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\HrdInput;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\PeriodGrade;
use App\Models\PeriodHrdRule;
use App\Services\Pat\ResultCalculator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ResultCalculatorTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pat_result_uses_thirty_percent_hr_and_seventy_percent_head(): void
    {
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
            'bobot_hrd' => 30,
            'bobot_atasan' => 70,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '7001',
            'nama' => 'Karyawan Satu',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::SUBMITTED,
        ]);

        foreach (range(1, 6) as $order) {
            $criterion = PeriodCriterion::create([
                'period_id' => $period->id,
                'nama' => "Kriteria {$order}",
                'urutan' => $order,
            ]);
            EvaluationScore::create([
                'evaluation_id' => $evaluation->id,
                'period_criterion_id' => $criterion->id,
                'nilai' => 90,
            ]);
        }

        PeriodHrdRule::create([
            'period_id' => $period->id,
            'rule_key' => 'sp1',
            'label' => 'Surat Peringatan 1',
            'kategori' => 'sanksi',
            'bobot' => -0.5,
        ]);
        HrdInput::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'counts' => ['sp1' => 1],
        ]);
        foreach ([
            ['A', 91, 9, 'Sangat Baik - Kenaikan Gaji 9%'],
            ['B', 80, 7, 'Baik - Kenaikan Gaji 7%'],
            ['C', 60, 4, 'Cukup - Kenaikan Gaji 4%'],
            ['D', 0, 0, 'Kurang - Tidak ada kenaikan Gaji'],
        ] as [$grade, $minScore, $rate, $description]) {
            PeriodGrade::create([
                'period_id' => $period->id,
                'grade' => $grade,
                'min_score' => $minScore,
                'kenaikan_persen' => $rate,
                'keterangan' => $description,
            ]);
        }

        $result = (new ResultCalculator)->compute($period, $evaluation);

        $this->assertIsArray($result);
        $this->assertSame(15.0, $result['nilai_hrd']);
        $this->assertSame(63.0, $result['nilai_atasan']);
        $this->assertSame(78.0, $result['nilai_pat']);
        $this->assertSame('C', $result['grade']);
        $this->assertSame(4.0, $result['kenaikan_persen']);
    }
}
