<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ImportEmployees;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\User;
use App\Services\Pat\Import\EmployeeImporter;
use App\Services\Pat\Import\TemplateBuilder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ImportEmployeesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_open_dedicated_employee_import_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        $this->get(route('admin.employees.import'))
            ->assertOk()
            ->assertSee('Impor Data Karyawan')
            ->assertSee(route('admin.download.employees'), false)
            ->assertSee(route('admin.employees'), false)
            ->assertSee('ID Karyawan')
            ->assertSee('ID Atasan')
            ->assertSee('PLG')
            ->assertSee('LLG')
            ->assertSee('PRB')
            ->assertSee('POL')
            ->assertSee('TME')
            ->assertSee('THO')
            ->assertDontSee('Gaji Terakhir');
    }

    public function test_import_requires_a_file(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        Livewire::test(ImportEmployees::class)
            ->call('import')
            ->assertHasErrors(['file' => 'required']);
    }

    public function test_successful_import_redirects_to_employee_index_with_import_summary_and_row_errors(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $file = UploadedFile::fake()->createWithContent('employees.csv', implode("\n", [
            'ID Karyawan,Nama,Cabang,Jabatan,Divisi,ID Atasan,Tanggal Masuk',
            '1001,Karyawan Valid,PLG,Staff,After Sales,,2020-01-31',
            '1002,Karyawan Invalid,UNKNOWN,Staff,After Sales,,2020-01-31',
        ]));

        Livewire::test(ImportEmployees::class)
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.employees');

        $this->assertDatabaseHas('employees', [
            'id_karyawan' => '1001',
            'nama' => 'Karyawan Valid',
        ]);
        $this->assertDatabaseMissing('employees', ['id_karyawan' => '1002']);

        $this->get(route('admin.employees'))
            ->assertOk()
            ->assertSee('Impor selesai: 1 baru, 0 diperbarui, 1 baris bermasalah.')
            ->assertSee('1 baris tidak dapat diimpor.')
            ->assertSee('Baris 3: Cabang UNKNOWN tidak valid.');
    }

    public function test_employee_template_contains_seven_new_import_columns_and_short_branch_codes(): void
    {
        $sheet = app(TemplateBuilder::class)->employees()->getActiveSheet();

        $this->assertSame([
            'ID Karyawan',
            'Nama',
            'Cabang',
            'Jabatan',
            'Divisi',
            'ID Atasan',
            'Tanggal Masuk',
        ], $sheet->rangeToArray('A1:G1')[0]);
        $this->assertSame('PLG', $sheet->getCell('C2')->getValue());
        $this->assertSame(1001, $sheet->getCell('F3')->getValue());
    }

    public function test_import_uses_employee_ids_normalizes_branches_and_preserves_existing_salary(): void
    {
        $manager = Employee::create([
            'id_karyawan' => '1001',
            'nama' => 'Nama Lama',
            'gaji_terakhir' => 8000000,
        ]);

        $result = $this->importCsv(implode("\n", [
            'ID Karyawan,Nama,Cabang,Jabatan,Divisi,ID Atasan,Tanggal Masuk',
            '1001,CONTOH ATASAN,TAG PALEMBANG,KEPALA BENGKEL,After Sales,,2015-01-31',
            '1002,CONTOH BAWAHAN,PLG,MEKANIK,After Sales,1001,31/01/2020',
        ]));

        $this->assertSame(['created' => 1, 'updated' => 1, 'errors' => []], $result);
        $this->assertSame('PLG', $manager->fresh()->cabang);
        $this->assertSame(8000000.0, (float) $manager->fresh()->gaji_terakhir);

        $subordinate = Employee::where('id_karyawan', '1002')->firstOrFail();
        $this->assertSame($manager->id, $subordinate->atasan_id);
        $this->assertSame('2020-01-31', $subordinate->tanggal_masuk->toDateString());
        $this->assertNull($subordinate->gaji_terakhir);
    }

    public function test_supplemental_import_adds_new_employees_to_the_open_period(): void
    {
        $director = User::factory()->create([
            'role' => User::ROLE_DIREKSI,
            'is_active' => true,
        ]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '001',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $period = Period::create([
            'tahun' => 2027,
            'nama' => 'PAT 2027',
            'status' => Period::OPEN,
        ]);

        $result = $this->importCsv(implode("\n", [
            'ID Karyawan,Nama,Cabang,Jabatan,Divisi,ID Atasan,Tanggal Masuk',
            '0101,Head Satu,THO,HEAD,Finance,001,2020-01-31',
            '0102,Head Dua,THO,HEAD,HR,001,2020-01-31',
            '0103,Head Tiga,THO,HEAD,Admin,001,2020-01-31',
        ]));

        $this->assertSame(['created' => 3, 'updated' => 0, 'errors' => []], $result);
        $this->assertDatabaseCount('evaluations', 3);

        foreach (['0101', '0102', '0103'] as $employeeCode) {
            $employee = Employee::where('id_karyawan', $employeeCode)->firstOrFail();

            $this->assertSame($directorEmployee->id, $employee->atasan_id);
            $this->assertDatabaseHas('evaluations', [
                'period_id' => $period->id,
                'employee_id' => $employee->id,
                'evaluator_employee_id' => null,
                'status' => Evaluation::DRAFT,
            ]);
        }
    }

    public function test_import_rejects_unknown_branch_codes_without_creating_employee(): void
    {
        $result = $this->importCsv(implode("\n", [
            'ID Karyawan,Nama,Cabang,Jabatan,Divisi,ID Atasan,Tanggal Masuk',
            '1003,KARYAWAN,UNKNOWN,JABATAN,DIVISI,,2020-01-31',
        ]));

        $this->assertSame(0, $result['created']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(['Baris 2: Cabang UNKNOWN tidak valid. Gunakan PLG, LLG, PRB, POL, TME, atau THO.'], $result['errors']);
        $this->assertDatabaseCount('employees', 0);
    }

    /** @return array{created:int,updated:int,errors:list<string>} */
    private function importCsv(string $contents): array
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'employees-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Unable to create a temporary CSV file.');
        }

        $path = $temporaryPath.'.csv';
        if (! rename($temporaryPath, $path)) {
            throw new \RuntimeException('Unable to prepare a temporary CSV file.');
        }

        try {
            if (file_put_contents($path, $contents) === false) {
                throw new \RuntimeException('Unable to write the temporary CSV file.');
            }

            return app(EmployeeImporter::class)->import($path);
        } finally {
            unlink($path);
        }
    }
}
