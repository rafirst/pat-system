<?php

namespace Tests\Feature\Hr;

use App\Livewire\Hr\Results;
use App\Models\Employee;
use App\Models\Period;
use App\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResultsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_results_search_can_be_applied_and_reset(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);
        $firstEmployee = Employee::create([
            'id_karyawan' => '7701',
            'nama' => 'Budi Santoso',
        ]);
        $secondEmployee = Employee::create([
            'id_karyawan' => '7702',
            'nama' => 'Siti Aminah',
        ]);

        foreach ([$firstEmployee, $secondEmployee] as $employee) {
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
        }

        $results = Livewire::actingAs($hr)->test(Results::class, ['period' => $period->id])
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->set('search', '7702')
            ->call('applySearch')
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso')
            ->call('resetSearch')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertSet('search', '');
    }
}
