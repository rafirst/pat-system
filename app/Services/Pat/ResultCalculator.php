<?php

namespace App\Services\Pat;

use App\Domain\Pat\GradeResolver;
use App\Domain\Pat\PatCalculator;
use App\Models\Evaluation;
use App\Models\HrdInput;
use App\Models\Period;

/**
 * Menjembatani model Eloquent ke rumus murni App\Domain\Pat.
 */
class ResultCalculator
{
    /**
     * @return array{nilai_hrd:float,nilai_atasan:float,nilai_pat:float,grade:string,keterangan:string,kenaikan_persen:float}|null
     *                                                                                                                             null bila nilai kriteria belum lengkap
     */
    public function compute(Period $period, Evaluation $evaluation): ?array
    {
        $period->loadMissing(['criteria', 'grades', 'hrdRules']);

        $criterionIds = $period->criteria->pluck('id')->all();
        if ($criterionIds === []) {
            return null;
        }

        $scores = $evaluation->scores()
            ->whereIn('period_criterion_id', $criterionIds)
            ->pluck('nilai')
            ->map(fn ($v) => (float) $v)
            ->all();

        if (count($scores) < count($criterionIds)) {
            return null;
        }

        $counts = HrdInput::where('period_id', $period->id)
            ->where('employee_id', $evaluation->employee_id)
            ->first()?->counts ?? [];

        $raw = PatCalculator::hrdRaw($counts, $this->rules($period));
        $nilaiHrd = PatCalculator::weighted($raw, $period->bobot_hrd);
        $nilaiAtasan = PatCalculator::weighted(PatCalculator::average($scores), $period->bobot_atasan);
        $total = PatCalculator::total($nilaiHrd, $nilaiAtasan);
        $grade = GradeResolver::resolve($total, $this->grades($period));

        return [
            'nilai_hrd' => $nilaiHrd,
            'nilai_atasan' => $nilaiAtasan,
            'nilai_pat' => $total,
            'grade' => $grade['grade'],
            'keterangan' => $grade['keterangan'],
            'kenaikan_persen' => (float) $grade['kenaikan_persen'],
        ];
    }

    public function rules(Period $period): array
    {
        $period->loadMissing('hrdRules');

        return $period->hrdRules
            ->map(fn ($r) => ['key' => $r->rule_key, 'kategori' => $r->kategori, 'bobot' => (float) $r->bobot])
            ->all();
    }

    public function grades(Period $period): array
    {
        $period->loadMissing('grades');

        return $period->grades
            ->map(fn ($g) => [
                'grade' => $g->grade,
                'min_score' => (float) $g->min_score,
                'kenaikan_persen' => (float) $g->kenaikan_persen,
                'keterangan' => $g->keterangan,
            ])
            ->all();
    }
}
