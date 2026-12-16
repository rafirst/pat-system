<?php

namespace App\Services\Pat;

use App\Models\Evaluation;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Collection;

class EvaluatorProgressService
{
    /** @return Collection<int, \stdClass> */
    public function forPeriod(Period $period): Collection
    {
        $evaluatorGroups = Evaluation::query()
            ->leftJoin('employees as evaluator_employees', 'evaluations.evaluator_employee_id', '=', 'evaluator_employees.id')
            ->leftJoin('users as evaluator_users', 'evaluator_employees.user_id', '=', 'evaluator_users.id')
            ->where('evaluations.period_id', $period->id)
            ->selectRaw("evaluations.evaluator_employee_id,
                evaluator_users.role as evaluator_role,
                count(*) as total,
                sum(case when evaluations.status = 'final' then 1 else 0 end) as final_count,
                sum(case when evaluations.status = 'submitted' then 1 else 0 end) as submitted_count,
                sum(case when evaluations.status = 'returned' then 1 else 0 end) as returned_count,
                sum(case when evaluations.status = 'draft' then 1 else 0 end) as draft_count")
            ->groupBy('evaluations.evaluator_employee_id', 'evaluator_users.role')
            ->get();

        return $evaluatorGroups->toBase()
            ->groupBy(fn (Evaluation $team): string => $team->evaluator_employee_id === null || $team->evaluator_role === User::ROLE_DIREKSI
                ? 'direksi'
                : (string) $team->evaluator_employee_id)
            ->map(function (Collection $group, string|int $evaluatorId): \stdClass {
                return (object) [
                    'evaluator_employee_id' => $evaluatorId === 'direksi' ? null : (int) $evaluatorId,
                    'total' => (int) $group->sum('total'),
                    'final_count' => (int) $group->sum('final_count'),
                    'submitted_count' => (int) $group->sum('submitted_count'),
                    'returned_count' => (int) $group->sum('returned_count'),
                    'draft_count' => (int) $group->sum('draft_count'),
                ];
            })
            ->values();
    }
}
