<?php

namespace Tests\Feature\Hr;

use App\Livewire\Hr\HrdInputIndex;
use App\Models\Employee;
use App\Models\Period;
use App\Models\PeriodHrdRule;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HrdInputIndexTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_hr_can_open_hrd_index_and_navigate_to_employee_input_and_import_pages(): void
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
        $employee = Employee::create([
            'id_karyawan' => '8001',
            'nama' => 'Karyawan Satu',
        ]);
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.hrd', $period->id))
            ->assertOk()
            ->assertSee('Input Absensi')
            ->assertSee('ID Karyawan')
            ->assertSee('Divisi')
            ->assertSee('Jabatan')
            ->assertSee('Cabang')
            ->assertSee(route('hr.hrd.input', [$period->id, $employee->id]), false)
            ->assertSee(route('hr.hrd.import', $period->id), false)
            ->assertSee('wire:submit="applySearch"', false)
            ->assertSee('aria-label="Cari karyawan"', false)
            ->assertSee('aria-label="Reset pencarian"', false)
            ->assertDontSee('Ganti periode')
            ->assertDontSee('Impor dari Excel');

        Livewire::actingAs($hr)
            ->test(HrdInputIndex::class, ['period' => $period->id])
            ->assertSee('Karyawan Satu');
    }

    public function test_head_cannot_open_hrd_input_page(): void
    {
        $head = User::factory()->create([
            'role' => User::ROLE_HEAD,
            'is_active' => true,
        ]);

        $this->actingAs($head)
            ->get(route('hr.hrd'))
            ->assertForbidden();
    }

    public function test_hr_cannot_open_administrator_hrd_page(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);

        $this->actingAs($hr)
            ->get(route('admin.hrd'))
            ->assertForbidden();
    }

    public function test_admin_can_still_open_administrator_hrd_page(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.hrd'))
            ->assertOk()
            ->assertSee('Input Absensi');
    }

    public function test_period_picker_lists_periods_in_a_table_with_status_and_action(): void
    {
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
            'deadline' => '2026-12-31',
        ]);
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.hrd'))
            ->assertOk()
            ->assertSee('Periode PAT yang tersedia')
            ->assertSee('1 periode PAT tersedia')
            ->assertSee('Nama Periode')
            ->assertSee('Deadline')
            ->assertSee('PAT 2026')
            ->assertSee('Berjalan')
            ->assertSee('31/12/2026')
            ->assertSee('aria-label="Buka daftar karyawan PAT 2026"', false)
            ->assertSee(route('hr.hrd', $period->id), false);
    }

    public function test_period_picker_explains_how_to_continue_when_no_period_exists(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.hrd'))
            ->assertOk()
            ->assertSee('Belum ada periode PAT')
            ->assertSee('Buat periode PAT terlebih dahulu')
            ->assertSee(route('hr.periods'), false);
    }

    public function test_employee_search_can_be_applied_and_reset(): void
    {
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        Employee::create([
            'id_karyawan' => '8101',
            'nama' => 'Karyawan Dicari',
        ]);
        Employee::create([
            'id_karyawan' => '8102',
            'nama' => 'Karyawan Lain',
        ]);
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);

        Livewire::actingAs($hr)
            ->test(HrdInputIndex::class, ['period' => $period->id])
            ->set('search', 'Dicari')
            ->call('applySearch')
            ->assertSee('Karyawan Dicari')
            ->assertDontSee('Karyawan Lain')
            ->call('resetSearch')
            ->assertSee('Karyawan Dicari')
            ->assertSee('Karyawan Lain')
            ->assertSet('search', '');
    }
}
