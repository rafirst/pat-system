<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Employee;
use App\Models\Period;
use App\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DownloadControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pat_results_download_is_an_excel_workbook(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '007701',
            'nama' => 'Budi Santoso',
        ]);
        Result::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'nilai_hrd' => 30,
            'nilai_atasan' => 60,
            'nilai_pat' => 90,
            'grade' => 'A',
            'keterangan' => 'Sangat Baik',
            'kenaikan_persen' => 9,
            'snapshot' => [
                'nama' => $employee->nama,
                'id_karyawan' => $employee->id_karyawan,
            ],
        ]);

        $response = $this->actingAs($hr)->get(route('hr.download.results', $period));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition');
        $this->assertStringContainsString('hasil-pat-2026.xlsx', $response->headers->get('content-disposition'));

        $path = tempnam(sys_get_temp_dir(), 'pat-results-') ?: throw new \RuntimeException('Unable to create a temporary workbook file.');
        file_put_contents($path, $response->streamedContent());

        try {
            $worksheet = IOFactory::load($path)->getActiveSheet();

            $this->assertSame('ID Karyawan', $worksheet->getCell('A1')->getValue());
            $this->assertSame('007701', $worksheet->getCell('A2')->getValue());
            $this->assertSame('Budi Santoso', $worksheet->getCell('B2')->getValue());
        } finally {
            unlink($path);
        }
    }
}
