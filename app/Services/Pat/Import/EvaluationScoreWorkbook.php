<?php

namespace App\Services\Pat\Import;

use App\Models\Evaluation;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use App\Services\Pat\EvaluationService;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class EvaluationScoreWorkbook
{
    /**
     * @return Collection<int, Evaluation>
     */
    public function editableEvaluations(Period $period, User $user, EvaluationService $service): Collection
    {
        $evaluator = $user->employee;

        if (! $user->is_active || ! $user->isHead() || ! $evaluator) {
            throw new DomainException('Impor nilai hanya tersedia untuk akun Head yang terhubung ke data karyawan.');
        }

        if (! $period->isOpen()) {
            return collect();
        }

        return Evaluation::query()
            ->with(['employee', 'scores', 'period'])
            ->where('period_id', $period->id)
            ->where('evaluator_employee_id', $evaluator->id)
            ->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED])
            ->orderBy('id')
            ->get()
            ->filter(fn (Evaluation $evaluation): bool => $service->canEdit($evaluation, $user))
            ->values();
    }

    /**
     * @return Collection<int, Evaluation>
     */
    public function editableDirectorEvaluations(Period $period, User $user, EvaluationService $service): Collection
    {
        if (! $user->is_active || ! $user->isDirector()) {
            throw new DomainException('Impor nilai hanya tersedia untuk akun Direksi yang aktif.');
        }

        if (! $period->isOpen()) {
            return collect();
        }

        return Evaluation::query()
            ->with(['employee', 'scores', 'period'])
            ->where('period_id', $period->id)
            ->assignedToDirector()
            ->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED])
            ->orderBy('id')
            ->get()
            ->filter(fn (Evaluation $evaluation): bool => $service->canEdit($evaluation, $user))
            ->values();
    }

    public function template(Period $period, User $user, EvaluationService $service): Spreadsheet
    {
        return $this->buildTemplate($period, $this->editableEvaluations($period, $user, $service));
    }

    public function directorTemplate(Period $period, User $user, EvaluationService $service): Spreadsheet
    {
        return $this->buildTemplate($period, $this->editableDirectorEvaluations($period, $user, $service));
    }

    /**
     * @param  Collection<int, Evaluation>  $evaluations
     */
    private function buildTemplate(Period $period, Collection $evaluations): Spreadsheet
    {
        $criteria = $period->criteria;
        $spreadsheet = new Spreadsheet;
        $worksheet = $spreadsheet->getActiveSheet()->setTitle('Nilai Penilaian');
        $headers = array_merge(
            ['ID Karyawan', 'Nama'],
            $criteria->map(fn (PeriodCriterion $criterion): string => $this->criterionHeader($criterion))->all(),
        );
        $worksheet->fromArray($headers, null, 'A1');

        $rows = $evaluations->map(function (Evaluation $evaluation) use ($criteria): array {
            return array_merge(
                [$evaluation->employee->id_karyawan, $evaluation->employee->nama],
                array_fill(0, $criteria->count(), null),
            );
        });

        if ($rows->isNotEmpty()) {
            $worksheet->fromArray($rows->all(), null, 'A2');

            foreach ($rows as $index => $row) {
                $worksheet->setCellValueExplicit('A'.($index + 2), (string) $row[0], DataType::TYPE_STRING);
            }
        }

        $lastColumn = $worksheet->getHighestColumn();
        $worksheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $worksheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        $worksheet->getColumnDimension('A')->setWidth(20);
        $worksheet->getColumnDimension('B')->setWidth(30);

        for ($column = 3; $column <= count($headers); $column++) {
            $worksheet->getColumnDimensionByColumn($column)->setWidth(30);
        }

        return $spreadsheet;
    }

    /**
     * @return array{saved:int,errors:list<string>}
     */
    public function import(Period $period, User $user, string $path, EvaluationService $service): array
    {
        if (! $period->isOpen()) {
            throw new DomainException('Periode PAT tidak sedang berjalan.');
        }

        $evaluations = $this->editableEvaluations($period, $user, $service);
        return $this->importEvaluations(
            $period,
            $user,
            $evaluations,
            $path,
            $service,
            'Tidak ada penilaian bawahan yang dapat diimpor.',
            'bukan bawahan yang masih dapat dinilai oleh akun ini.',
        );
    }

    /**
     * @return array{saved:int,errors:list<string>}
     */
    public function importForDirector(Period $period, User $user, string $path, EvaluationService $service): array
    {
        if (! $period->isOpen()) {
            throw new DomainException('Periode PAT tidak sedang berjalan.');
        }

        $evaluations = $this->editableDirectorEvaluations($period, $user, $service);
        return $this->importEvaluations(
            $period,
            $user,
            $evaluations,
            $path,
            $service,
            'Tidak ada penilaian Head yang dapat diimpor.',
            'bukan penilaian Head yang masih dapat dinilai oleh akun ini.',
        );
    }

    /**
     * @param  Collection<int, Evaluation>  $evaluations
     * @return array{saved:int,errors:list<string>}
     */
    private function importEvaluations(
        Period $period,
        User $user,
        Collection $evaluations,
        string $path,
        EvaluationService $service,
        string $emptyEvaluationsError,
        string $notEditableEvaluationError,
    ): array {
        if ($evaluations->isEmpty()) {
            return ['saved' => 0, 'errors' => [$emptyEvaluationsError]];
        }

        $criteria = $period->criteria;
        if ($criteria->isEmpty()) {
            return ['saved' => 0, 'errors' => ['Tidak ada kriteria penilaian pada periode ini.']];
        }

        $sheet = SheetReader::read($path);
        if (! in_array('id_karyawan', $sheet['headers'], true)) {
            return ['saved' => 0, 'errors' => ['Kolom ID Karyawan tidak ditemukan. Gunakan template Excel.']];
        }

        $criterionIdByHeader = [];
        foreach ($criteria as $criterion) {
            $header = Str::slug($criterion->nama, '_');
            if (isset($criterionIdByHeader[$header])) {
                return ['saved' => 0, 'errors' => ["Nama kriteria {$criterion->nama} tidak unik untuk template impor."]];
            }
            if (in_array($header, ['id_karyawan', 'nama'], true)) {
                return ['saved' => 0, 'errors' => ["Nama kriteria {$criterion->nama} bertabrakan dengan kolom wajib template."]];
            }

            $criterionIdByHeader[$header] = $criterion->id;
        }

        $criterionColumns = [];
        foreach ($sheet['headers'] as $header) {
            $criterionId = $criterionIdByHeader[$header] ?? null;
            if ($criterionId === null && preg_match('/^(?:nilai_kriteria_)?(\d+)(?:_|$)/', $header, $matches) === 1) {
                $criterionId = (int) $matches[1];
            }

            if ($criterionId === null || ! $criteria->contains('id', $criterionId)) {
                continue;
            }
            if (isset($criterionColumns[$criterionId])) {
                $criterionName = $criteria->firstWhere('id', $criterionId)?->nama ?? 'tidak dikenal';

                return ['saved' => 0, 'errors' => ["Kolom untuk kriteria {$criterionName} muncul lebih dari sekali."]];
            }

            $criterionColumns[$criterionId] = $header;
        }

        $missingCriteria = $criteria->reject(
            fn (PeriodCriterion $criterion): bool => isset($criterionColumns[$criterion->id]),
        );
        if ($missingCriteria->isNotEmpty()) {
            $names = $missingCriteria->map(fn (PeriodCriterion $criterion): string => $criterion->nama)->implode(', ');

            return ['saved' => 0, 'errors' => ["Kolom nilai untuk kriteria berikut tidak ditemukan: {$names}. Gunakan template Excel."]];
        }

        $evaluationsByEmployeeId = $evaluations->keyBy(fn (Evaluation $evaluation): string => $evaluation->employee->id_karyawan);
        $rowIds = [];
        foreach ($sheet['rows'] as $row) {
            $employeeId = SheetReader::text($row['data']['id_karyawan'] ?? null);
            if ($employeeId !== null) {
                $rowIds[$employeeId] = ($rowIds[$employeeId] ?? 0) + 1;
            }
        }

        $saved = 0;
        $errors = [];

        foreach ($sheet['rows'] as $row) {
            $employeeId = SheetReader::text($row['data']['id_karyawan'] ?? null);
            if ($employeeId === null) {
                $errors[] = "Baris {$row['line']}: ID Karyawan wajib diisi.";

                continue;
            }
            if ($rowIds[$employeeId] > 1) {
                $errors[] = "Baris {$row['line']}: ID Karyawan {$employeeId} muncul lebih dari sekali; baris duplikat tidak diimpor.";

                continue;
            }

            $evaluation = $evaluationsByEmployeeId->get($employeeId);
            if (! $evaluation) {
                $errors[] = "Baris {$row['line']}: ID Karyawan {$employeeId} {$notEditableEvaluationError}";

                continue;
            }

            $scores = [];
            $rowError = null;
            foreach ($criteria as $criterion) {
                $value = $row['data'][$criterionColumns[$criterion->id]] ?? null;
                if ($value === null || $value === '') {
                    $rowError = "Baris {$row['line']}: nilai untuk {$criterion->nama} wajib diisi.";

                    break;
                }

                if (! is_numeric($value) || ! is_finite((float) $value) || (float) $value < 0 || (float) $value > 100) {
                    $rowError = "Baris {$row['line']}: nilai untuk {$criterion->nama} harus angka 0 sampai 100.";

                    break;
                }

                $scores[$criterion->id] = $value;
            }

            if ($rowError !== null) {
                $errors[] = $rowError;

                continue;
            }

            try {
                $service->saveAndSubmit($evaluation, $scores, $user);
            } catch (DomainException $exception) {
                $errors[] = "Baris {$row['line']}: {$exception->getMessage()}";

                continue;
            }

            $saved++;
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    private function criterionHeader(PeriodCriterion $criterion): string
    {
        return $criterion->nama;
    }
}
