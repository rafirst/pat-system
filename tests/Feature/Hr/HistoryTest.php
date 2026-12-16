<?php

namespace Tests\Feature\Hr;

use App\Livewire\Hr\History;
use App\Models\Employee;
use App\Models\Period;
use App\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_history_page_lists_all_employees_without_a_search(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);
        $employeeWithResult = Employee::create([
            'id_karyawan' => '7601',
            'nama' => 'Karyawan Ada Hasil',
        ]);
        $employeeWithoutResult = Employee::create([
            'id_karyawan' => '7602',
            'nama' => 'Karyawan Belum Ada Hasil',
        ]);
        Result::create([
            'period_id' => $period->id,
            'employee_id' => $employeeWithResult->id,
            'nilai_hrd' => 30,
            'nilai_atasan' => 60,
            'nilai_pat' => 90,
            'grade' => 'A',
            'keterangan' => 'Sangat Baik',
            'kenaikan_persen' => 9,
            'snapshot' => ['nama' => $employeeWithResult->nama],
        ]);

        $this->actingAs($hr)
            ->get(route('hr.history'))
            ->assertOk()
            ->assertSee('Karyawan Ada Hasil')
            ->assertSee('Karyawan Belum Ada Hasil')
            ->assertSee('PAT 2026')
            ->assertSee('Belum ada hasil final.')
            ->assertDontSee('karyawan ditampilkan')
            ->assertDontSee('min. 2 huruf');
    }

    public function test_history_search_filters_employees_and_can_be_cleared(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        Employee::create([
            'id_karyawan' => '7701',
            'nama' => 'Budi Santoso',
        ]);
        Employee::create([
            'id_karyawan' => '7702',
            'nama' => 'Siti Aminah',
        ]);

        Livewire::actingAs($hr)
            ->test(History::class)
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->set('search', '7702')
            ->call('searchEmployees')
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso')
            ->call('resetSearch')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertSet('search', '');
    }
}
