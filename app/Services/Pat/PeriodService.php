<?php

namespace App\Services\Pat;

use App\Domain\Pat\QuotaCalculator;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\HrdInput;
use App\Models\Period;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PeriodService
{
    public function __construct(private NotificationService $notifier) {}

    /** Buat periode draft; grade/aturan HRD disalin dari periode terakhir, atau dari config/pat.php. */
    public function createDraft(int $tahun, string $nama): Period
    {
        if (Period::where('tahun', $tahun)->exists()) {
            throw new DomainException("Periode tahun {$tahun} sudah ada.");
        }

        return DB::transaction(function () use ($tahun, $nama) {
            $prev = Period::with(['grades', 'hrdRules'])->orderByDesc('tahun')->first();

            $period = Period::create([
                'tahun' => $tahun,
                'nama' => $nama,
                'status' => Period::DRAFT,
                'bobot_hrd' => config('pat.bobot_hrd'),
                'bobot_atasan' => config('pat.bobot_atasan'),
                'persen_kuota' => $prev?->persen_kuota ?? config('pat.persen_kuota'),
                'mode_pembulatan' => QuotaCalculator::CEIL,
            ]);

            $grades = $prev && $prev->grades->isNotEmpty()
                ? $prev->grades->map->only(['grade', 'min_score', 'kenaikan_persen', 'keterangan'])->all()
                : config('pat.grades');
            $defaultGrades = collect(config('pat.grades'))->keyBy('grade');
            foreach ($grades as $g) {
                if (in_array($g['grade'], ['A', 'B'], true) && $defaultGrades->has($g['grade'])) {
                    $defaultGrade = $defaultGrades->get($g['grade']);
                    $g['kenaikan_persen'] = $defaultGrade['kenaikan_persen'];
                    $g['keterangan'] = $defaultGrade['keterangan'];
                }

                $period->grades()->create($g);
            }

            $rules = $prev && $prev->hrdRules->isNotEmpty()
                ? $prev->hrdRules->map->only(['rule_key', 'label', 'kategori', 'bobot'])->all()
                : config('pat.hrd_rules');
            foreach ($rules as $r) {
                $period->hrdRules()->create($r);
            }

            return $period;
        });
    }

    /** @return list<string> */
    public function criteriaTemplateFor(Period $period): array
    {
        $previousPeriod = Period::with('criteria')
            ->where('id', '!=', $period->id)
            ->orderByDesc('tahun')
            ->first();

        return $previousPeriod && $previousPeriod->criteria->isNotEmpty()
            ? $previousPeriod->criteria->pluck('nama')->all()
            : config('pat.criteria');
    }

    /** Ganti daftar kriteria (hanya saat draft). @param list<string> $names */
    public function replaceCriteria(Period $period, array $names): void
    {
        if (! $period->isDraft()) {
            throw new DomainException('Kriteria hanya bisa diubah saat periode masih draft.');
        }

        $names = array_values(array_filter(array_map('trim', $names), fn ($n) => $n !== ''));
        if ($names === []) {
            throw new DomainException('Minimal satu kriteria.');
        }

        DB::transaction(function () use ($period, $names) {
            $period->criteria()->delete();
            foreach ($names as $i => $nama) {
                $period->criteria()->create(['nama' => $nama, 'urutan' => $i + 1]);
            }
        });
    }

    public function deleteOpen(Period $period): void
    {
        if (! $period->isOpen()) {
            throw new DomainException('Hanya periode yang sedang berjalan yang bisa dihapus.');
        }

        $period->delete();
    }

    /**
     * Buka periode dengan membuat penilaian awal untuk seluruh karyawan aktif yang memenuhi syarat.
     *
     * @return array{karyawan:int,tanpa_hrd:int,atasan_tanpa_akun:int,email:int}
     */
    public function open(Period $period): array
    {
        if (! $period->isDraft()) {
            throw new DomainException('Periode ini sudah dibuka.');
        }
        if ($period->criteria()->count() === 0) {
            throw new DomainException('Belum ada kriteria penilaian.');
        }
        if (! $period->deadline) {
            throw new DomainException('Isi deadline pengisian dulu.');
        }
        if (Period::open()->exists()) {
            throw new DomainException('Masih ada periode lain yang sedang berjalan.');
        }

        $employees = Employee::eligibleForPat()->where('is_active', true)->get();
        if ($employees->isEmpty()) {
            throw new DomainException('Belum ada data karyawan. Minta Administrator mengimpor karyawan dulu.');
        }

        $directorEmployeeIds = Employee::query()
            ->whereIn('id', $employees->pluck('atasan_id')->filter())
            ->whereHas('user', fn ($query) => $query->where('role', User::ROLE_DIREKSI))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        DB::transaction(function () use ($period, $employees, $directorEmployeeIds) {
            foreach ($employees as $employee) {
                Evaluation::create([
                    'period_id' => $period->id,
                    'employee_id' => $employee->id,
                    'evaluator_employee_id' => in_array($employee->atasan_id, $directorEmployeeIds, true)
                        ? null
                        : $employee->atasan_id,
                    'status' => Evaluation::DRAFT,
                ]);
            }
            $period->update(['status' => Period::OPEN, 'opened_at' => now()]);
        });

        $withHrd = HrdInput::where('period_id', $period->id)->whereIn('employee_id', $employees->pluck('id'))->count();
        $evaluatorIds = $employees->pluck('atasan_id')->filter()->unique();

        return [
            'karyawan' => $employees->count(),
            'tanpa_hrd' => $employees->count() - $withHrd,
            'atasan_tanpa_akun' => Employee::whereIn('id', $evaluatorIds)->whereNull('user_id')->count(),
            'email' => $this->notifier->notifyEvaluators($period, NotificationService::DIBUKA),
        ];
    }

    public function syncOpenPeriodRoster(Period $period): int
    {
        if (! $period->isOpen()) {
            return 0;
        }

        Evaluation::query()
            ->where('period_id', $period->id)
            ->subjectIsDirector()
            ->where('status', Evaluation::DRAFT)
            ->whereNull('filled_by_user_id')
            ->whereDoesntHave('scores')
            ->delete();

        $employees = Employee::eligibleForPat()
            ->where('is_active', true)
            ->get();

        if ($employees->isEmpty()) {
            return 0;
        }

        $evaluations = Evaluation::query()
            ->where('period_id', $period->id)
            ->whereIn('employee_id', $employees->modelKeys())
            ->withCount('scores')
            ->get()
            ->keyBy('employee_id');

        $directorEmployeeIds = Employee::query()
            ->whereIn('id', $employees->pluck('atasan_id')->filter())
            ->whereHas('user', fn ($query) => $query->where('role', User::ROLE_DIREKSI))
            ->pluck('id')
            ->all();

        $created = 0;

        DB::transaction(function () use ($period, $employees, $evaluations, $directorEmployeeIds, &$created): void {
            foreach ($employees as $employee) {
                $managerId = $employee->atasan_id === null ? null : (int) $employee->atasan_id;
                $expectedEvaluatorId = $managerId !== null && in_array($managerId, $directorEmployeeIds, true)
                    ? null
                    : $managerId;
                $evaluation = $evaluations->get($employee->id);

                if ($evaluation === null) {
                    $evaluation = Evaluation::firstOrCreate(
                        ['period_id' => $period->id, 'employee_id' => $employee->id],
                        [
                            'evaluator_employee_id' => $expectedEvaluatorId,
                            'status' => Evaluation::DRAFT,
                        ],
                    );

                    if ($evaluation->wasRecentlyCreated) {
                        $created++;

                        continue;
                    }
                }

                if (
                    $evaluation->status === Evaluation::DRAFT
                    && $evaluation->filled_by_user_id === null
                    && (int) $evaluation->scores_count === 0
                ) {
                    $currentEvaluatorId = $evaluation->evaluator_employee_id === null
                        ? null
                        : (int) $evaluation->evaluator_employee_id;

                    if ($currentEvaluatorId !== $expectedEvaluatorId) {
                        $evaluation->update(['evaluator_employee_id' => $expectedEvaluatorId]);
                    }
                }
            }
        });

        return $created;
    }

    public function close(Period $period): void
    {
        if (! $period->isOpen()) {
            throw new DomainException('Hanya periode yang berjalan yang bisa ditutup.');
        }

        $this->syncOpenPeriodRoster($period);

        $belumFinal = Evaluation::where('period_id', $period->id)->where('status', '!=', Evaluation::FINAL)->count();
        if ($belumFinal > 0) {
            throw new DomainException("Masih ada {$belumFinal} penilaian yang belum final.");
        }

        $period->update(['status' => Period::CLOSED, 'closed_at' => now()]);
    }
}
