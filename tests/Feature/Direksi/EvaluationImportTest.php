<?php

namespace Tests\Feature\Direksi;

use App\Livewire\Direksi\EvaluationImport;
use App\Models\Employee;
use App\Models\Evaluation;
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

    public function test_director_can_open_import_page_and_download_an_xlsx_template(): void
    {
        $data = $this->createDirectorEvaluation();
        $otherEvaluator = Employee::create([
            'id_karyawan' => '7080',
            'nama' => 'Atasan Head Lain',
        ]);
        $otherEmployee = Employee::create([
            'id_karyawan' => '007081',
            'nama' => 'Head Di Luar Cakupan',
        ]);
        Evaluation::create([
            'period_id' => $data['period']->id,
            'employee_id' => $otherEmployee->id,
            'evaluator_employee_id' => $otherEvaluator->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($data['director'])
            ->get(route('direksi.evaluate.index'))
            ->assertOk()
            ->assertSee(route('direksi.evaluate.import'), false)
            ->assertSee('aria-label="Impor nilai penilaian dari Excel"', false);

        $this->get(route('direksi.evaluate.import'))
            ->assertOk()
            ->assertSee('Import Nilai Penilaian')
            ->assertSee('Penilaian Head')
            ->assertSee('Kinerja')
            ->assertSee(route('direksi.evaluate.import.template'), false);

        $response = $this->get(route('direksi.evaluate.import.template'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition');
        $worksheet = $this->loadWorkbook($response->streamedContent())->getActiveSheet();

        $this->assertSame('ID Karyawan', $worksheet->getCell('A1')->getValue());
        $this->assertSame('Nama', $worksheet->getCell('B1')->getValue());
        $this->assertSame('Kinerja', $worksheet->getCell('C1')->getValue());
        $this->assertSame('007001', $worksheet->getCell('A2')->getValue());
        $this->assertSame('Head Dinilai', $worksheet->getCell('B2')->getValue());
        $this->assertNull($worksheet->getCell('A3')->getValue());
    }

    public function test_director_import_submits_assigned_evaluations_and_ignores_out_of_scope_rows(): void
    {
        $data = $this->createDirectorEvaluation();
        $otherEvaluator = Employee::create([
            'id_karyawan' => '7090',
            'nama' => 'Atasan Head Lain',
        ]);
        $otherEmployee = Employee::create([
            'id_karyawan' => '007091',
            'nama' => 'Karyawan Di Luar Cakupan',
        ]);
        $otherEvaluation = Evaluation::create([
            'period_id' => $data['period']->id,
            'employee_id' => $otherEmployee->id,
            'evaluator_employee_id' => $otherEvaluator->id,
            'status' => Evaluation::DRAFT,
        ]);
        $file = $this->makeWorkbookUpload(
            ['ID Karyawan', 'Nama', $data['criterion']->nama],
            [
                ['007001', 'Head Dinilai', 88],
                ['007091', 'Karyawan Di Luar Cakupan', 70],
            ],
        );

        Livewire::actingAs($data['director'])
            ->test(EvaluationImport::class)
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertSee('1 penilaian berhasil dikirim ke HR, 1 baris bermasalah')
            ->assertSee('bukan penilaian Head yang masih dapat dinilai');

        $this->assertDatabaseHas('evaluations', [
            'id' => $data['evaluation']->id,
            'status' => Evaluation::SUBMITTED,
            'filled_by_user_id' => $data['director']->id,
        ]);
        $this->assertDatabaseHas('evaluation_scores', [
            'evaluation_id' => $data['evaluation']->id,
            'period_criterion_id' => $data['criterion']->id,
            'nilai' => 88,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'id' => $otherEvaluation->id,
            'status' => Evaluation::DRAFT,
        ]);
        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $otherEvaluation->id,
            'period_criterion_id' => $data['criterion']->id,
        ]);
    }

    public function test_director_import_does_not_save_out_of_range_scores(): void
    {
        $data = $this->createDirectorEvaluation();
        $file = $this->makeWorkbookUpload(
            ['ID Karyawan', 'Nama', $data['criterion']->nama],
            [['007001', 'Head Dinilai', 101]],
        );

        Livewire::actingAs($data['director'])
            ->test(EvaluationImport::class)
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertSee('nilai untuk Kinerja harus angka 0 sampai 100');

        $this->assertDatabaseHas('evaluations', [
            'id' => $data['evaluation']->id,
            'status' => Evaluation::DRAFT,
        ]);
        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $data['evaluation']->id,
            'period_criterion_id' => $data['criterion']->id,
        ]);
    }

    public function test_non_director_cannot_open_import_routes_or_component(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);

        $this->get(route('direksi.evaluate.import'))
            ->assertRedirectToRoute('login');

        $this->actingAs($head)
            ->get(route('direksi.evaluate.import'))
            ->assertForbidden();

        $this->get(route('direksi.evaluate.import.template'))
            ->assertForbidden();

        Livewire::actingAs($head)
            ->test(EvaluationImport::class)
            ->assertForbidden();
    }

    /**
     * @return array{director:User,period:Period,criterion:PeriodCriterion,evaluation:Evaluation}
     */
    private function createDirectorEvaluation(): array
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '7000',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '007001',
            'nama' => 'Head Dinilai',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => $directorEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        return compact('director', 'period', 'criterion', 'evaluation');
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

        $path = tempnam(sys_get_temp_dir(), 'director-evaluation-import-')
            ?: throw new \RuntimeException('Unable to create a temporary workbook file.');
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
        $path = tempnam(sys_get_temp_dir(), 'director-evaluation-template-')
            ?: throw new \RuntimeException('Unable to create a temporary workbook file.');
        file_put_contents($path, $contents);

        try {
            return IOFactory::load($path);
        } finally {
            unlink($path);
        }
    }
}
