<?php

namespace Tests\Feature\Hr;

use App\Livewire\Hr\HrdInputImport;
use App\Models\Employee;
use App\Models\HrdInput;
use App\Models\Period;
use App\Models\PeriodHrdRule;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class HrdInputImportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_hr_and_admin_can_open_their_hrd_import_page_but_head_cannot(): void
    {
        $period = $this->createOpenPeriod();
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $head = User::factory()->create([
            'role' => User::ROLE_HEAD,
            'is_active' => true,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.hrd.import', $period->id))
            ->assertOk()
            ->assertSee('Impor Data Absensi')
            ->assertSee(route('hr.download.hrd', $period->id), false);
        $this->actingAs($admin)
            ->get(route('admin.hrd.import', $period->id))
            ->assertOk();
        $this->actingAs($head)
            ->get(route('hr.hrd.import', $period->id))
            ->assertForbidden();
    }

    public function test_import_saves_counts_and_redirects_to_period_index_with_errors(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $period = $this->createOpenPeriod();
        $employee = Employee::create([
            'id_karyawan' => '8101',
            'nama' => 'Karyawan Satu',
        ]);
        $file = UploadedFile::fake()->createWithContent('hrd.csv', implode("\n", [
            'ID Karyawan,pulang_cepat,izin_sakit',
            '8101,2,1',
            '9999,1,0',
        ]));

        Livewire::actingAs($admin)
            ->test(HrdInputImport::class, ['period' => $period->id])
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.hrd', $period->id);

        $this->assertSame(
            ['pulang_cepat' => 2, 'izin_sakit' => 1],
            HrdInput::where('period_id', $period->id)->where('employee_id', $employee->id)->firstOrFail()->counts,
        );

        $this->get(route('admin.hrd', $period->id))
            ->assertOk()
            ->assertSee('Impor selesai: 1 karyawan tersimpan, 1 baris bermasalah.')
            ->assertSee('1 baris tidak dapat diimpor.')
            ->assertSee('Baris 3: ID Karyawan 9999 tidak ditemukan.');
    }

    public function test_import_skips_director_employee_hrd_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI]);
        $employee = Employee::create([
            'id_karyawan' => '8102',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $period = $this->createOpenPeriod();
        $file = UploadedFile::fake()->createWithContent('hrd.csv', implode("\n", [
            'ID Karyawan,pulang_cepat,izin_sakit',
            '8102,2,1',
        ]));

        Livewire::actingAs($admin)
            ->test(HrdInputImport::class, ['period' => $period->id])
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.hrd', $period->id);

        $this->assertDatabaseMissing('hrd_inputs', [
            'period_id' => $period->id,
            'employee_id' => $employee->id,
        ]);
        $this->get(route('admin.hrd', $period->id))
            ->assertOk()
            ->assertSee('Direktur adalah karyawan Direksi dan tidak dinilai.');
    }

    private function createOpenPeriod(): Period
    {
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);

        PeriodHrdRule::create([
            'period_id' => $period->id,
            'rule_key' => 'pulang_cepat',
            'label' => 'Pulang Cepat',
            'kategori' => 'abnormal',
            'bobot' => -0.1,
        ]);
        PeriodHrdRule::create([
            'period_id' => $period->id,
            'rule_key' => 'izin_sakit',
            'label' => 'Izin Sakit',
            'kategori' => 'abnormal',
            'bobot' => -0.1,
        ]);

        return $period;
    }
}
