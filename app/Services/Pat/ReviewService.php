<?php

namespace App\Services\Pat;

use App\Domain\Pat\GradeResolver;
use App\Domain\Pat\QuotaCalculator;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\Result;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public function __construct(private ResultCalculator $calculator) {}

    /**
     * Ringkasan satu tim (semua bawahan satu penilai) untuk ditinjau HR.
     *
     * @return array{rows:list<array{evaluation:Evaluation,hasil:?array}>,top:string,countTop:int,candidateTopCount:int,demotedCount:int,maxTop:int,size:int,allocationError:?string,canFinalize:bool}
     */
    public function teamPreview(Period $period, ?int $evaluatorId): array
    {
        $period->loadMissing(['criteria', 'grades', 'hrdRules']);

        $evaluations = $this->teamEvaluationsQuery($period, $evaluatorId)
            ->with(['employee', 'scores'])
            ->get()
            ->sortBy(fn ($e) => $e->employee->nama)
            ->values();

        $grades = $this->calculator->grades($period);
        $top = GradeResolver::top($grades)['grade'];
        $gradeB = collect($grades)->firstWhere('grade', 'B');
        $results = Result::where('period_id', $period->id)
            ->whereIn('employee_id', $evaluations->pluck('employee_id'))
            ->get()
            ->keyBy('employee_id');

        $rows = [];
        foreach ($evaluations as $evaluation) {
            if ($evaluation->status === Evaluation::FINAL) {
                $result = $results->get($evaluation->employee_id);
                $hasil = $result ? $result->only(['nilai_hrd', 'nilai_atasan', 'nilai_pat', 'grade', 'keterangan', 'kenaikan_persen']) : null;
                if ($hasil !== null) {
                    $baseGrade = GradeResolver::resolve((float) $hasil['nilai_pat'], $grades);
                    $hasil = array_replace($hasil, [
                        'grade' => $baseGrade['grade'],
                        'keterangan' => $baseGrade['keterangan'],
                        'kenaikan_persen' => (float) $baseGrade['kenaikan_persen'],
                    ]);
                }
            } else {
                $hasil = $this->calculator->compute($period, $evaluation);
            }
            $rows[] = ['evaluation' => $evaluation, 'hasil' => $hasil];
        }

        $candidateIndexes = [];
        foreach ($rows as $index => $row) {
            if ($row['hasil'] !== null && $row['hasil']['grade'] === $top) {
                $candidateIndexes[] = $index;
            }
        }

        $candidateTopCount = count($candidateIndexes);
        $maxTop = QuotaCalculator::maxTop(count($rows), $period->persen_kuota, QuotaCalculator::CEIL);
        $demotedCount = max(0, $candidateTopCount - $maxTop);
        $allocationError = null;

        foreach ($rows as $row) {
            if ($row['evaluation']->status === Evaluation::FINAL && $row['hasil'] === null) {
                $allocationError = 'Hasil penilaian final tidak ditemukan untuk '.$row['evaluation']->employee->nama.'.';
                break;
            }
        }

        if ($allocationError === null && $demotedCount > 0 && $gradeB === null) {
            $allocationError = 'Grade B tidak tersedia pada pengaturan periode, sehingga kandidat grade tertinggi tidak dapat dialokasikan sesuai kuota.';
        } elseif ($allocationError === null && $demotedCount > 0) {
            usort($candidateIndexes, function (int $leftIndex, int $rightIndex) use ($rows): int {
                $left = $rows[$leftIndex];
                $right = $rows[$rightIndex];

                foreach (['nilai_pat', 'nilai_atasan', 'nilai_hrd'] as $score) {
                    $comparison = round((float) $right['hasil'][$score], 6)
                        <=> round((float) $left['hasil'][$score], 6);
                    if ($comparison !== 0) {
                        return $comparison;
                    }
                }

                return strcmp(
                    (string) $left['evaluation']->employee->id_karyawan,
                    (string) $right['evaluation']->employee->id_karyawan,
                );
            });

            foreach (array_slice($candidateIndexes, $maxTop) as $index) {
                $rows[$index]['hasil'] = array_replace($rows[$index]['hasil'], [
                    'grade' => $gradeB['grade'],
                    'keterangan' => $gradeB['keterangan'],
                    'kenaikan_persen' => (float) $gradeB['kenaikan_persen'],
                ]);
            }
        }

        $countTop = count(array_filter(
            $rows,
            fn (array $row): bool => $row['hasil'] !== null && $row['hasil']['grade'] === $top,
        ));
        $canFinalize = $period->isOpen()
            && $rows !== []
            && collect($rows)->every(fn (array $row): bool => in_array(
                $row['evaluation']->status,
                [Evaluation::SUBMITTED, Evaluation::FINAL],
                true,
            ))
            && collect($rows)->contains(fn (array $row): bool => $row['evaluation']->status === Evaluation::SUBMITTED)
            && $allocationError === null;

        return [
            'rows' => $rows,
            'top' => $top,
            'countTop' => $countTop,
            'candidateTopCount' => $candidateTopCount,
            'demotedCount' => $demotedCount,
            'maxTop' => $maxTop,
            'size' => count($rows),
            'allocationError' => $allocationError,
            'canFinalize' => $canFinalize,
        ];
    }

    public function findEvaluationForTeam(Period $period, ?int $evaluatorId, int $evaluationId): Evaluation
    {
        return $this->teamEvaluationsQuery($period, $evaluatorId)->findOrFail($evaluationId);
    }

    public function returnEvaluation(Evaluation $evaluation, string $catatan): void
    {
        if ($evaluation->status !== Evaluation::SUBMITTED) {
            throw new DomainException('Hanya penilaian berstatus "Dikirim" yang bisa dikembalikan.');
        }
        $catatan = trim($catatan);
        if ($catatan === '') {
            throw new DomainException('Isi catatan alasan pengembalian.');
        }

        $evaluation->update([
            'status' => Evaluation::RETURNED,
            'catatan_kembali' => $catatan,
            'returned_at' => now(),
        ]);
    }

    /** @return int jumlah penilaian yang difinalkan */
    public function finalizeTeam(Period $period, ?int $evaluatorId): int
    {
        if (! $period->isOpen()) {
            throw new DomainException('Periode tidak sedang berjalan.');
        }

        $preview = $this->teamPreview($period, $evaluatorId);

        if ($preview['rows'] === []) {
            throw new DomainException('Tim ini tidak punya penilaian.');
        }

        if ($preview['allocationError'] !== null) {
            throw new DomainException($preview['allocationError']);
        }

        $belum = [];
        foreach ($preview['rows'] as $row) {
            if (! in_array($row['evaluation']->status, [Evaluation::SUBMITTED, Evaluation::FINAL], true)) {
                $belum[] = $row['evaluation']->employee->nama;
            }
        }
        if ($belum !== []) {
            throw new DomainException('Belum bisa difinalkan, masih ada yang belum dikirim/direvisi: '.implode(', ', $belum));
        }

        if (! collect($preview['rows'])->contains(fn (array $row): bool => $row['evaluation']->status === Evaluation::SUBMITTED)) {
            throw new DomainException('Semua penilaian tim ini sudah final.');
        }

        $count = 0;
        DB::transaction(function () use ($preview, $period, &$count) {
            $results = Result::where('period_id', $period->id)
                ->whereIn('employee_id', collect($preview['rows'])->pluck('evaluation.employee_id'))
                ->get()
                ->keyBy('employee_id');

            foreach ($preview['rows'] as $row) {
                $evaluation = $row['evaluation'];
                if ($evaluation->status === Evaluation::FINAL) {
                    $result = $results->get($evaluation->employee_id);
                    if ($result === null) {
                        throw new DomainException('Hasil penilaian final tidak ditemukan untuk '.$evaluation->employee->nama.'.');
                    }

                    $gaji = $result->gaji_terakhir;
                    $result->update([
                        'grade' => $row['hasil']['grade'],
                        'keterangan' => $row['hasil']['keterangan'],
                        'kenaikan_persen' => $row['hasil']['kenaikan_persen'],
                        'besaran_kenaikan' => $gaji !== null
                            ? round((float) $gaji * $row['hasil']['kenaikan_persen'] / 100, 2)
                            : null,
                    ]);

                    continue;
                }

                if ($row['hasil'] === null) {
                    continue;
                }

                $employee = $evaluation->employee->loadMissing('atasan');
                $gaji = $employee->gaji_terakhir !== null ? (float) $employee->gaji_terakhir : null;

                Result::updateOrCreate(
                    ['period_id' => $period->id, 'employee_id' => $employee->id],
                    $row['hasil'] + [
                        'gaji_terakhir' => $gaji,
                        'besaran_kenaikan' => $gaji !== null ? round($gaji * $row['hasil']['kenaikan_persen'] / 100, 2) : null,
                        'snapshot' => [
                            'id_karyawan' => $employee->id_karyawan,
                            'nama' => $employee->nama,
                            'cabang' => $employee->cabang,
                            'jabatan' => $employee->jabatan,
                            'divisi' => $employee->divisi,
                            'atasan' => $employee->atasan?->nama ?? 'Direksi',
                        ],
                    ],
                );
                $evaluation->update(['status' => Evaluation::FINAL, 'finalized_at' => now()]);
                $count++;
            }
        });

        return $count;
    }

    private function teamEvaluationsQuery(Period $period, ?int $evaluatorId): Builder
    {
        $query = Evaluation::query()->where('period_id', $period->id);

        if ($evaluatorId === null) {
            return $query->assignedToDirector();
        }

        return $query->where('evaluator_employee_id', $evaluatorId);
    }
}
