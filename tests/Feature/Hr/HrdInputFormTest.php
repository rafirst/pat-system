<?php

namespace Tests\Feature\Hr;

use App\Livewire\Hr\HrdInputForm;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\HrdInput;
use App\Models\Period;
use App\Models\PeriodHrdRule;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HrdInputFormTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_create_and_edit_employee_absence_counts(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $period = $this->createOpenPeriod();
        $employee = Employee::create([
            'id_karyawan' => '8001',
            'nama' => 'Karyawan Satu',
        ]);
        $this->actingAs($admin)
            ->get(route('admin.hrd.input', [$period->id, $employee->id]))
            ->assertOk()
            ->assertSee('Input Absensi');

        Livewire::actingAs($admin)
            ->test(HrdInputForm::class, ['period' => $period->id, 'employee' => $employee->id])
            ->set('counts.pulang_cepat', '2')
            ->set('counts.izin_sakit', '1')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.hrd', $period->id);

        $input = HrdInput::where('period_id', $period->id)->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame(['pulang_cepat' => 2, 'izin_sakit' => 1], $input->counts);

        Livewire::actingAs($admin)
            ->test(HrdInputForm::class, ['period' => $period->id, 'employee' => $employee->id])
            ->assertSet('counts.pulang_cepat', '2')
            ->set('counts.pulang_cepat', '3')
            ->call('save')
            ->assertRedirectToRoute('admin.hrd', $period->id);

        $this->assertSame(
            ['pulang_cepat' => 3, 'izin_sakit' => 1],
            HrdInput::where('period_id', $period->id)->where('employee_id', $employee->id)->firstOrFail()->counts,
        );
    }

    public function test_hr_can_open_employee_input_form_but_head_cannot(): void
    {
        $period = $this->createOpenPeriod();
        $employee = Employee::create([
            'id_karyawan' => '8002',
            'nama' => 'Karyawan Satu',
        ]);
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.hrd.input', [$period->id, $employee->id]))
            ->assertOk()
            ->assertSee('Input Absensi');

        $head = User::factory()->create([
            'role' => User::ROLE_HEAD,
            'is_active' => true,
        ]);
        $this->actingAs($head)
            ->get(route('hr.hrd.input', [$period->id, $employee->id]))
            ->assertForbidden();
    }

    public function test_director_employee_is_excluded_from_hrd_input(): void
    {
        $period = $this->createOpenPeriod();
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI]);
        $employee = Employee::create([
            'id_karyawan' => '8005',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);

        $this->actingAs($hr)
            ->get(route('hr.hrd.input', [$period->id, $employee->id]))
            ->assertNotFound();

        $this->assertDatabaseMissing('hrd_inputs', [
            'period_id' => $period->id,
            'employee_id' => $employee->id,
        ]);
    }

    public function test_finalized_employee_hrd_input_cannot_be_changed(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $period = $this->createOpenPeriod();
        $employee = Employee::create([
            'id_karyawan' => '8003',
            'nama' => 'Karyawan Final',
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::FINAL,
        ]);

        Livewire::actingAs($admin)
            ->test(HrdInputForm::class, ['period' => $period->id, 'employee' => $employee->id])
            ->set('counts.pulang_cepat', '2')
            ->call('save')
            ->assertSet('err', 'Karyawan ini sudah final; data HRD tidak bisa diubah.');

        $this->assertDatabaseMissing('hrd_inputs', [
            'period_id' => $period->id,
            'employee_id' => $employee->id,
        ]);
    }

    public function test_hrd_counts_must_be_whole_numbers_between_zero_and_999(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $period = $this->createOpenPeriod();
        $employee = Employee::create([
            'id_karyawan' => '8004',
            'nama' => 'Karyawan Satu',
        ]);

        Livewire::actingAs($admin)
            ->test(HrdInputForm::class, ['period' => $period->id, 'employee' => $employee->id])
            ->set('counts.pulang_cepat', '-1')
            ->call('save')
            ->assertHasErrors(['counts.pulang_cepat']);

        $this->assertDatabaseMissing('hrd_inputs', [
            'period_id' => $period->id,
            'employee_id' => $employee->id,
        ]);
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
