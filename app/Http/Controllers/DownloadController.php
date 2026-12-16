<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Models\Result;
use App\Models\User;
use App\Services\Pat\EvaluationService;
use App\Services\Pat\Import\EvaluationScoreWorkbook;
use App\Services\Pat\Import\TemplateBuilder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function employeeTemplate(TemplateBuilder $builder): StreamedResponse
    {
        return $builder->download($builder->employees(), 'template-karyawan.xlsx');
    }

    public function hrdTemplate(Period $period, TemplateBuilder $builder): StreamedResponse
    {
        return $builder->download($builder->hrd($period), "template-hrd-{$period->tahun}.xlsx");
    }

    public function evaluationTemplate(
        TemplateBuilder $builder,
        EvaluationScoreWorkbook $workbook,
        EvaluationService $service,
    ): StreamedResponse {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->isHead() && $user->employee, 403);

        $period = Period::open()->firstOrFail();

        return $builder->download(
            $workbook->template($period, $user, $service),
            "template-penilaian-{$period->tahun}.xlsx",
        );
    }

    public function directorEvaluationTemplate(
        TemplateBuilder $builder,
        EvaluationScoreWorkbook $workbook,
        EvaluationService $service,
    ): StreamedResponse {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->isDirector(), 403);

        $period = Period::open()->firstOrFail();

        return $builder->download(
            $workbook->directorTemplate($period, $user, $service),
            "template-penilaian-direksi-{$period->tahun}.xlsx",
        );
    }

    /** Hasil PAT (hanya HR). Gaji & besaran kenaikan ikut diekspor. */
    public function results(Period $period, TemplateBuilder $builder): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $worksheet = $spreadsheet->getActiveSheet()->setTitle('Hasil PAT');
        $worksheet->fromArray([
            'ID Karyawan', 'Nama', 'Cabang', 'Jabatan', 'Divisi', 'Atasan',
            'Nilai HRD', 'Nilai Atasan', 'Nilai PAT', 'Grade', 'Kenaikan %',
            'Gaji Terakhir', 'Besaran Kenaikan',
        ], null, 'A1');

        $rows = Result::where('period_id', $period->id)->orderBy('id')->get()
            ->map(static function (Result $result): array {
                $snapshot = $result->snapshot ?? [];

                return [
                    $snapshot['id_karyawan'] ?? '',
                    $snapshot['nama'] ?? '',
                    $snapshot['cabang'] ?? '',
                    $snapshot['jabatan'] ?? '',
                    $snapshot['divisi'] ?? '',
                    $snapshot['atasan'] ?? '',
                    round($result->nilai_hrd, 2),
                    round($result->nilai_atasan, 2),
                    round($result->nilai_pat, 2),
                    $result->grade,
                    $result->kenaikan_persen,
                    $result->gaji_terakhir,
                    $result->besaran_kenaikan,
                ];
            });

        if ($rows->isNotEmpty()) {
            $worksheet->fromArray($rows->all(), null, 'A2');

            foreach ($rows as $index => $row) {
                $worksheet->setCellValueExplicit('A'.($index + 2), $row[0], DataType::TYPE_STRING);
            }
        }

        $worksheet->getStyle('A1:M1')->getFont()->setBold(true);
        $worksheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');

        foreach (range('A', 'M') as $column) {
            $worksheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $builder->download($spreadsheet, "hasil-pat-{$period->tahun}.xlsx");
    }
}
