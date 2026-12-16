<?php

namespace App\Services\Pat\Import;

use App\Models\Period;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TemplateBuilder
{
    public function employees(): Spreadsheet
    {
        $sheet = new Spreadsheet;
        $ws = $sheet->getActiveSheet()->setTitle('Karyawan');
        $ws->fromArray(EmployeeImporter::HEADERS, null, 'A1');
        $ws->fromArray(['1001', 'CONTOH ATASAN', 'PLG', 'KEPALA BENGKEL', 'After Sales', '', '2015-01-31'], null, 'A2');
        $ws->fromArray(['1002', 'CONTOH BAWAHAN', 'PLG', 'MEKANIK', 'After Sales', '1001', '31/01/2020'], null, 'A3');
        $ws->getStyle('A1:G1')->getFont()->setBold(true);
        $ws->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        $ws->getStyle('F:F')->getNumberFormat()->setFormatCode('@');
        foreach (range('A', 'G') as $col) {
            $ws->getColumnDimension($col)->setAutoSize(true);
        }

        return $sheet;
    }

    public function hrd(Period $period): Spreadsheet
    {
        $sheet = new Spreadsheet;
        $ws = $sheet->getActiveSheet()->setTitle('Data HRD');
        $keys = $period->hrdRules()->pluck('rule_key')->all();
        $ws->fromArray(array_merge(['ID Karyawan', 'Nama'], $keys), null, 'A1');
        $ws->fromArray(array_merge(['1002', 'CONTOH BAWAHAN'], array_fill(0, count($keys), 0)), null, 'A2');
        $ws->getStyle('A1:'.$ws->getHighestColumn().'1')->getFont()->setBold(true);
        $ws->getStyle('A:A')->getNumberFormat()->setFormatCode('@');

        return $sheet;
    }

    public function download(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
