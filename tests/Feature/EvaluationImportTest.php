<?php

namespace Tests\Feature;

use App\Livewire\EvaluationImport;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class EvaluationImportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_head_can_open_import_page_and_download_template_for_their_team(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '8400',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $otherHeadEmployee = Employee::create([
            'id_karyawan' => '8500',
            'nama' => 'Atasan Lain',
        ]);
        $period = $this->createOpenPeriod();
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '008401',
            'nama' => 'Bawahan Sendiri',
        ]);
        $otherEmployee = Employee::create([
            'id_karyawan' => '008501',
            'nama' => 'Bawahan Lain',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
            'nilai' => 80,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $otherEmployee->id,
            'evaluator_employee_id' => $otherHeadEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($head)
            ->get(route('evaluate.index'))
            ->assertOk()
            ->assertSee(route('evaluate.import'), false)
            ->assertSee('Impor nilai penilaian dari Excel', false);
        $this->get(route('evaluate.import'))
            ->assertOk()
            ->assertSee('Import Nilai Penilaian')
            ->assertSee('Panduan Perhitungan Penilaian Head')
            ->assertSee('Nilai kontribusi Head dihitung dari rata-rata semua kriteria')
            ->assertSee('91-100')
            ->assertSee('Sangat Baik')
            ->assertSee('Kinerja')
            ->assertDontSee($criterion->id.' - Kinerja')
            ->assertSee(route('evaluate.import.template'), false);

        $response = $this->get(route('evaluate.import.template'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition');
        $worksheet = $this->loadWorkbook($response->streamedContent())->getActiveSheet();

        $this->assertSame('ID Karyawan', $worksheet->getCell('A1')->getValue());
        $this->assertSame('Kinerja', $worksheet->getCell('C1')->getValue());
        $this->assertSame('008401', $worksheet->getCell('A2')->getValue());
        $this->assertSame('Bawahan Sendiri', $worksheet->getCell('B2')->getValue());
        $this->assertNull($worksheet->getCell('C2')->getValue());
        $this->assertNull($worksheet->getCell('A3')->getValue());
    }

    public function test_import_updates_assigned_scores_and_ignores_another_heads_subordinate(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '8410',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $otherHeadEmployee = Employee::create([
            'id_karyawan' => '8510',
            'nama' => 'Atasan Lain',
        ]);
        $period = $this->createOpenPeriod();
        $firstCriterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $secondCriterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kehadiran',
            'urutan' => 2,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '008411',
            'nama' => 'Bawahan Sendiri',
        ]);
        $otherEmployee = Employee::create([
            'id_karyawan' => '008511',
            'nama' => 'Bawahan Lain',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        $otherEvaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $otherEmployee->id,
            'evaluator_employee_id' => $otherHeadEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $firstCriterion->id,
            'nilai' => 20,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $otherEvaluation->id,
            'period_criterion_id' => $firstCriterion->id,
            'nilai' => 30,
        ]);
        $file = $this->makeWorkbookUpload(
            ['ID Karyawan', 'Nama', $firstCriterion->nama, $secondCriterion->nama],
            [
                ['008411', 'Bawahan Sendiri', 88, 97],
                ['008511', 'Bawahan Lain', 70, 75],
            ],
        );

        Livewire::actingAs($head)
            ->test(EvaluationImport::class)
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertSee('1 penilaian berhasil dikirim ke HR, 1 baris bermasalah')
            ->assertSee('bukan bawahan yang masih dapat dinilai');

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::SUBMITTED,
        ]);
        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $firstCriterion->id,
            'nilai' => 88,
        ]);
        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $secondCriterion->id,
            'nilai' => 97,
        ]);
        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $otherEvaluation->id,
            'period_criterion_id' => $firstCriterion->id,
            'nilai' => 30,
        ]);
        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $otherEvaluation->id,
            'period_criterion_id' => $secondCriterion->id,
        ]);
    }

    public function test_import_does_not_save_a_row_with_an_out_of_range_score(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '8420',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = $this->createOpenPeriod();
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '008421',
            'nama' => 'Bawahan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        $file = $this->makeWorkbookUpload(
            ['ID Karyawan', 'Nama', "Nilai Kriteria {$criterion->id} - Kinerja"],
            [['008421', 'Bawahan', 101]],
        );

        Livewire::actingAs($head)
            ->test(EvaluationImport::class)
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertSee('nilai untuk Kinerja harus angka 0 sampai 100');

        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
    }

    public function test_import_does_not_submit_a_row_with_a_missing_score(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $headEmployee = Employee::create([
            'id_karyawan' => '8430',
            'nama' => 'Atasan',
            'user_id' => $head->id,
        ]);
        $period = $this->createOpenPeriod();
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '008431',
            'nama' => 'Bawahan',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $headEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);
        $file = $this->makeWorkbookUpload(
            ['ID Karyawan', 'Nama', $criterion->nama],
            [['008431', 'Bawahan', null]],
        );

        Livewire::actingAs($head)
            ->test(EvaluationImport::class)
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertSee('nilai untuk Kinerja wajib diisi');

        $this->assertDatabaseHas('evaluations', [
            'id' => $evaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
        ]);
    }

    public function test_non_head_users_cannot_open_the_import_page(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);

        $this->get(route('evaluate.import'))
            ->assertRedirectToRoute('login');

        $this->actingAs($hr)
            ->get(route('evaluate.import'))
            ->assertForbidden();
    }

    private function createOpenPeriod(): Period
    {
        return Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function makeWorkbookUpload(array $headers, array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->fromArray($headers, null, 'A1');
        $worksheet->fromArray($rows, null, 'A2');

        foreach ($rows as $index => $row) {
            $worksheet->setCellValueExplicit('A'.($index + 2), (string) $row[0], DataType::TYPE_STRING);
        }

        $path = tempnam(sys_get_temp_dir(), 'evaluation-import-') ?: throw new \RuntimeException('Unable to create a temporary workbook file.');
        (new Xlsx($spreadsheet))->save($path);
        $contents = file_get_contents($path);
        unlink($path);
        $spreadsheet->disconnectWorksheets();

        if (! is_string($contents)) {
            throw new \RuntimeException('Unable to read the generated workbook.');
        }

        return UploadedFile::fake()->createWithContent('nilai.xlsx', $contents);
    }

    private function loadWorkbook(string $contents): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'evaluation-template-') ?: throw new \RuntimeException('Unable to create a temporary workbook file.');
        file_put_contents($path, $contents);

        try {
            return IOFactory::load($path);
        } finally {
            unlink($path);
        }
    }
}
