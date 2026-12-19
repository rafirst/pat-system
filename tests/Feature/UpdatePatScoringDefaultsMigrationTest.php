<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\PeriodGrade;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UpdatePatScoringDefaultsMigrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_migration_updates_only_draft_period_scoring_snapshots(): void
    {
        $draftPeriod = $this->createLegacyPeriod(2025, Period::DRAFT);
        $openPeriod = $this->createLegacyPeriod(2026, Period::OPEN);
        $closedPeriod = $this->createLegacyPeriod(2024, Period::CLOSED);

        $migration = require database_path('migrations/2026_12_08_084140_update_pat_scoring_defaults_for_draft_periods.php');
        $migration->up();

        $draftPeriod->refresh();
        $openPeriod->refresh();
        $closedPeriod->refresh();
        $draftGrades = PeriodGrade::where('period_id', $draftPeriod->id)->get()->keyBy('grade');
        $openGrades = PeriodGrade::where('period_id', $openPeriod->id)->get()->keyBy('grade');
        $closedGrades = PeriodGrade::where('period_id', $closedPeriod->id)->get()->keyBy('grade');

        $this->assertSame(30.0, $draftPeriod->bobot_hrd);
        $this->assertSame(70.0, $draftPeriod->bobot_atasan);
        $this->assertSame(9.0, $draftGrades['A']->kenaikan_persen);
        $this->assertSame(7.0, $draftGrades['B']->kenaikan_persen);
        $this->assertSame(50.0, $openPeriod->bobot_hrd);
        $this->assertSame(50.0, $openPeriod->bobot_atasan);
        $this->assertSame(8.0, $openGrades['A']->kenaikan_persen);
        $this->assertSame(6.0, $openGrades['B']->kenaikan_persen);
        $this->assertSame(50.0, $closedPeriod->bobot_hrd);
        $this->assertSame(8.0, $closedGrades['A']->kenaikan_persen);
    }

    public function test_grade_recalibration_migration_updates_active_periods_and_adds_aplus(): void
    {
        $draftPeriod = $this->createLegacyPeriod(2027, Period::DRAFT);
        $openPeriod = $this->createLegacyPeriod(2028, Period::OPEN);
        $closedPeriod = $this->createLegacyPeriod(2026, Period::CLOSED);

        $migration = require database_path('migrations/2026_12_19_021259_update_pat_grade_ranges_and_rates.php');
        $migration->up();

        foreach ([$draftPeriod, $openPeriod] as $period) {
            $grades = PeriodGrade::where('period_id', $period->id)->get()->keyBy('grade');

            $this->assertSame(100.0, $grades['A+']->min_score);
            $this->assertSame(9.0, $grades['A+']->kenaikan_persen);
            $this->assertSame(90.0, $grades['A']->min_score);
            $this->assertSame(8.0, $grades['A']->kenaikan_persen);
            $this->assertSame(80.0, $grades['B']->min_score);
            $this->assertSame(7.0, $grades['B']->kenaikan_persen);
            $this->assertSame(70.0, $grades['C']->min_score);
            $this->assertSame(5.0, $grades['C']->kenaikan_persen);
            $this->assertSame(0.0, $grades['D']->min_score);
            $this->assertSame(0.0, $grades['D']->kenaikan_persen);
        }

        $closedGrades = PeriodGrade::where('period_id', $closedPeriod->id)->get()->keyBy('grade');
        $this->assertFalse($closedGrades->has('A+'));
    }

    private function createLegacyPeriod(int $year, string $status): Period
    {
        $period = Period::create([
            'tahun' => $year,
            'nama' => "PAT {$year}",
            'status' => $status,
            'bobot_hrd' => 50,
            'bobot_atasan' => 50,
        ]);

        foreach ([
            ['A', 91, 8, 'Sangat Baik - Kenaikan Gaji 8%'],
            ['B', 80, 6, 'Baik - Kenaikan Gaji 6%'],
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

        return $period;
    }
}
