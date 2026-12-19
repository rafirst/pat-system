<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_sees_overall_evaluation_progress_for_current_period(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $period = Period::create([
            'tahun' => 2025,
            'nama' => 'Periode PAT 2025',
            'status' => Period::OPEN,
        ]);
        $completedEmployee = Employee::create([
            'id_karyawan' => '1001',
            'nama' => 'Karyawan Satu',
        ]);
        $pendingEmployee = Employee::create([
            'id_karyawan' => '1002',
            'nama' => 'Karyawan Dua',
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $completedEmployee->id,
            'status' => Evaluation::FINAL,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $pendingEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($admin);

        Livewire::test(Dashboard::class)
            ->assertSee('Progres Penilaian')
            ->assertSee('50%')
            ->assertSee('Final')
            ->assertSee('Belum dikirim')
            ->assertSee('Total Karyawan')
            ->assertSee('Karyawan aktif')
            ->assertSee('Lihat hasil')
            ->assertDontSee('Kirim pengingat sekarang')
            ->assertDontSee('Akses cepat administrasi')
            ->assertDontSee('Manajemen Pengguna')
            ->assertDontSee('Data Karyawan')
            ->assertDontSee('Input Data HRD')
            ->assertSee('<a href="'.route('admin.employees').'" wire:key="dashboard-metric-0"', false)
            ->assertSee('<a href="'.route('hr.periods.show', $period->id).'" wire:key="dashboard-metric-1"', false);
    }

    public function test_admin_dashboard_groups_director_evaluations_together(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '1060',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $firstSubordinate = Employee::create([
            'id_karyawan' => '1061',
            'nama' => 'Bawahan Satu',
            'atasan_id' => $directorEmployee->id,
        ]);
        $secondSubordinate = Employee::create([
            'id_karyawan' => '1062',
            'nama' => 'Bawahan Dua',
            'atasan_id' => $directorEmployee->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $firstSubordinate->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $secondSubordinate->id,
            'evaluator_employee_id' => $directorEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        preg_match('/<tr>\s*<td>Direksi<\/td>(.*?)<\/tr>/s', $response->getContent(), $directorRow);

        $this->assertCount(2, $directorRow);
        $directorRowText = preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<!--.*?-->/s', '', $directorRow[0])));
        $this->assertStringContainsString('Direksi 2 2 0 0 0', $directorRowText);
    }

    public function test_dashboard_finalization_progress_includes_active_employees_added_after_period_opened(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '1070',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $employees = collect(range(1, 4))->map(fn (int $number): Employee => Employee::create([
            'id_karyawan' => '107'.$number,
            'nama' => 'Head '.$number,
            'atasan_id' => $directorEmployee->id,
            'is_active' => true,
        ]));
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);

        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employees[0]->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::FINAL,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employees[1]->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::SUBMITTED,
        ]);

        Livewire::actingAs($hr)
            ->test(Dashboard::class)
            ->assertSee('50%')
            ->assertSee('Sudah Dikirim/Final')
            ->assertSee('2 dari 4');

        $this->assertDatabaseCount('evaluations', 4);
        $this->assertDatabaseHas('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $employees[2]->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        $this->assertDatabaseHas('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $employees[3]->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
    }

    public function test_hr_dashboard_shows_hr_summary_without_administrator_shortcuts(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR]);
        Employee::create([
            'id_karyawan' => '1051',
            'nama' => 'Karyawan Aktif',
            'is_active' => true,
        ]);
        Employee::create([
            'id_karyawan' => '1052',
            'nama' => 'Karyawan Nonaktif',
            'is_active' => false,
        ]);

        $this->actingAs($hr)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Karyawan')
            ->assertSee('Karyawan aktif')
            ->assertSee('Selamat datang')
            ->assertDontSee('Selamat datang, Pak')
            ->assertDontSee('Akses cepat administrasi')
            ->assertDontSee(route('admin.users'), false)
            ->assertSee('<a href="'.route('hr.history').'" wire:key="dashboard-metric-0"', false)
            ->assertSee('<a href="'.route('hr.periods').'" wire:key="dashboard-metric-1"', false);
    }

    public function test_head_dashboard_counts_only_active_direct_reports(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD]);
        $headEmployee = Employee::create([
            'id_karyawan' => '1061',
            'nama' => 'Head',
            'user_id' => $head->id,
        ]);
        Employee::create([
            'id_karyawan' => '1062',
            'nama' => 'Bawahan Aktif',
            'atasan_id' => $headEmployee->id,
            'is_active' => true,
        ]);
        Employee::create([
            'id_karyawan' => '1063',
            'nama' => 'Bawahan Nonaktif',
            'atasan_id' => $headEmployee->id,
            'is_active' => false,
        ]);
        Employee::create([
            'id_karyawan' => '1064',
            'nama' => 'Bukan Bawahan',
        ]);

        $this->actingAs($head)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Bawahan')
            ->assertSee('Bawahan aktif')
            ->assertDontSee('Total Karyawan')
            ->assertSee('<a href="'.route('evaluate.index').'" wire:key="dashboard-metric-0"', false);
    }

    public function test_authenticated_user_can_access_logout_from_profile_menu(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('<details', false)
            ->assertSee('Menu profil '.$user->name)
            ->assertSee(route('logout'), false)
            ->assertDontSee('Performance Evaluation System');

        $this->assertSame(1, substr_count($response->getContent(), 'Keluar'));
    }

    public function test_admin_can_access_hr_menu_pages_and_sees_them_in_the_sidebar(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $this->actingAs($admin);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('hr.periods'), false)
            ->assertSee(route('hr.results'), false)
            ->assertSee(route('hr.history'), false)
            ->assertDontSee(route('evaluate.index', ['evaluator' => 0]), false);

        $this->get(route('evaluate.index', ['evaluator' => 0]))->assertForbidden();
        $this->get(route('hr.periods'))->assertOk();
        $this->get(route('hr.results'))->assertOk();
        $this->get(route('hr.history'))->assertOk();
    }

    public function test_head_cannot_access_hr_management_pages(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);

        $this->actingAs($head)
            ->get(route('hr.periods'))
            ->assertForbidden();
    }

    public function test_admin_cannot_open_director_evaluation_forms(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'Periode PAT 2026',
            'status' => Period::OPEN,
        ]);
        $criterion = PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kinerja',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9001',
            'nama' => 'Karyawan Satu',
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($admin);

        $this->actingAs($admin)
            ->get(route('direksi.evaluate.create', ['evaluation' => $evaluation->id]))
            ->assertForbidden();

        $this->assertDatabaseMissing('evaluation_scores', [
            'evaluation_id' => $evaluation->id,
            'period_criterion_id' => $criterion->id,
        ]);
    }

    public function test_director_dashboard_shows_head_evaluation_progress_and_excludes_director_from_total(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $directorEmployee = Employee::create([
            'id_karyawan' => '9010',
            'nama' => 'Direktur',
            'user_id' => $director->id,
        ]);
        $head = Employee::create([
            'id_karyawan' => '9011',
            'nama' => 'Head Tanpa Atasan',
        ]);
        $directReport = Employee::create([
            'id_karyawan' => '9012',
            'nama' => 'Head Lapor Direksi',
            'atasan_id' => $directorEmployee->id,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $head->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::DRAFT,
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $directReport->id,
            'evaluator_employee_id' => $directorEmployee->id,
            'status' => Evaluation::DRAFT,
        ]);

        $this->actingAs($director)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Head yang Dinilai')
            ->assertSee('Penilaian Head')
            ->assertSee('0 dari 2')
            ->assertSee($director->name)
            ->assertSee('Periode PAT')
            ->assertSee('Selamat datang Pak')
            ->assertSee('Pantau progres penilaian kinerja dan informasi periode PAT.')
            ->assertSee(route('direksi.evaluate.index'), false)
            ->assertDontSee('DIREKSI')
            ->assertDontSee('Isi penilaian')
            ->assertDontSee('Total Bawahan');

        $this->get(route('direksi.evaluate.index'))->assertOk();

        $this->assertDatabaseMissing('evaluations', [
            'period_id' => $period->id,
            'employee_id' => $directorEmployee->id,
        ]);
    }

    public function test_director_dashboard_hides_continue_link_when_all_evaluations_are_complete(): void
    {
        $director = User::factory()->create(['role' => User::ROLE_DIREKSI, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);
        $employee = Employee::create([
            'id_karyawan' => '9020',
            'nama' => 'Head Selesai Dinilai',
        ]);
        Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'evaluator_employee_id' => null,
            'status' => Evaluation::FINAL,
        ]);

        $this->actingAs($director)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('100%')
            ->assertSee('1 dari 1')
            ->assertDontSee('Lanjutkan');
    }

    public function test_hr_dashboard_lists_fifteen_evaluator_teams_per_page(): void
    {
        $hr = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);

        for ($evaluatorNumber = 1; $evaluatorNumber <= 16; $evaluatorNumber++) {
            $evaluator = Employee::create([
                'id_karyawan' => (string) (9300 + $evaluatorNumber),
                'nama' => sprintf('Head %02d', $evaluatorNumber),
            ]);
            $employee = Employee::create([
                'id_karyawan' => (string) (9400 + $evaluatorNumber),
                'nama' => sprintf('Karyawan %02d', $evaluatorNumber),
            ]);
            Evaluation::create([
                'period_id' => $period->id,
                'employee_id' => $employee->id,
                'evaluator_employee_id' => $evaluator->id,
                'status' => Evaluation::DRAFT,
            ]);
        }

        $component = Livewire::actingAs($hr)
            ->test(Dashboard::class)
            ->assertSee('Head 01')
            ->assertSee('Head 15')
            ->assertDontSee('Head 16')
            ->assertSee('Menampilkan 1&ndash;15 dari 16 penilai', false)
            ->assertSeeHtml('wire:click="setPage(1)"')
            ->assertSeeHtml('wire:click="setPage(2)"');
        preg_match_all('/<tr>\s*<td>/', $component->html(), $displayedRows);
        $this->assertCount(15, $displayedRows[0]);

        $component->call('setPage', 2)
            ->assertSee('Head 16')
            ->assertDontSee('Head 01')
            ->assertSee('Menampilkan 16&ndash;16 dari 16 penilai', false);
    }
}
