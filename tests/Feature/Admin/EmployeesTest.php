<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\EditEmployee;
use App\Livewire\Admin\Employees as EmployeeIndex;
use App\Livewire\Admin\ShowEmployee;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_employee_index_shows_adjacent_actions_and_only_the_employee_list(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $employee = Employee::create([
            'id_karyawan' => '1001',
            'nama' => 'Karyawan Atasan',
        ]);

        $this->get(route('admin.employees'))
            ->assertOk()
            ->assertSee(route('admin.employees.import'), false)
            ->assertSee(route('admin.employees.create'), false)
            ->assertSee('Karyawan Atasan')
            ->assertSee('ID Karyawan')
            ->assertSee('Aksi')
            ->assertSee(route('admin.employees.show', $employee), false)
            ->assertSee(route('admin.employees.edit', $employee), false)
            ->assertSee('aria-label="Lihat karyawan Karyawan Atasan"', false)
            ->assertSee('aria-label="Edit karyawan Karyawan Atasan"', false)
            ->assertDontSee('wire:submit="createEmployee"', false)
            ->assertDontSee('wire:submit="import"', false);
    }

    public function test_employee_index_lists_fifteen_employees_per_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        for ($employeeNumber = 1; $employeeNumber <= 16; $employeeNumber++) {
            Employee::create([
                'id_karyawan' => (string) (1000 + $employeeNumber),
                'nama' => sprintf('Karyawan %02d', $employeeNumber),
            ]);
        }

        $component = Livewire::actingAs($admin)
            ->test(EmployeeIndex::class)
            ->assertSee('Karyawan 01')
            ->assertSee('Karyawan 15')
            ->assertDontSee('Karyawan 16')
            ->assertSee('Menampilkan 1&ndash;15 dari 16 karyawan', false)
            ->assertSeeHtml('wire:click="setPage(1)"')
            ->assertSeeHtml('wire:click="setPage(2)"');
        preg_match_all('/<tr wire:key="emp-\d+">/', $component->html(), $displayedRows);
        $this->assertCount(15, $displayedRows[0]);

        $component->call('setPage', 2)
            ->assertSee('Karyawan 16')
            ->assertDontSee('Karyawan 01')
            ->assertSee('Menampilkan 16&ndash;16 dari 16 karyawan', false);
    }

    public function test_admin_can_view_all_employee_details(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $supervisor = Employee::create([
            'id_karyawan' => '2001',
            'nama' => 'Atasan Karyawan',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '2002',
            'nama' => 'Karyawan Detail',
            'cabang' => 'PLG',
            'jabatan' => 'Mekanik',
            'divisi' => 'After Sales',
            'atasan_id' => $supervisor->id,
            'tanggal_masuk' => '2020-03-15',
            'gaji_terakhir' => 7500000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employees.show', $employee))
            ->assertOk()
            ->assertSee('Karyawan Detail')
            ->assertSee('2002')
            ->assertSee('PLG - Palembang')
            ->assertSee('Mekanik')
            ->assertSee('After Sales')
            ->assertSee('Atasan Karyawan')
            ->assertSee('15/03/2020')
            ->assertSee('Rp 7.500.000')
            ->assertSee('Aktif');
    }

    public function test_admin_can_update_employee_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $supervisor = Employee::create([
            'id_karyawan' => '3001',
            'nama' => 'Atasan',
        ]);
        $employee = Employee::create([
            'id_karyawan' => '3002',
            'nama' => 'Nama Lama',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employees.edit', $employee))
            ->assertOk()
            ->assertSee('Edit Karyawan');

        Livewire::actingAs($admin)
            ->test(EditEmployee::class, ['employee' => $employee])
            ->set('idKaryawan', '3002')
            ->set('nama', 'Nama Baru')
            ->set('cabang', 'PLG')
            ->set('jabatan', 'Mekanik')
            ->set('divisi', 'After Sales')
            ->set('atasanId', (string) $supervisor->id)
            ->set('tanggalMasuk', '2022-01-10')
            ->set('gajiTerakhir', '8500000')
            ->set('isActive', false)
            ->call('update')
            ->assertRedirectToRoute('admin.employees');

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'id_karyawan' => '3002',
            'nama' => 'Nama Baru',
            'cabang' => 'PLG',
            'jabatan' => 'Mekanik',
            'divisi' => 'After Sales',
            'atasan_id' => $supervisor->id,
            'is_active' => false,
        ]);

        $this->assertSame('2022-01-10', $employee->refresh()->tanggal_masuk->toDateString());
        $this->assertSame('8500000.00', (string) $employee->gaji_terakhir);
    }

    public function test_employee_edit_rejects_an_existing_employee_id(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $employee = Employee::create([
            'id_karyawan' => '4001',
            'nama' => 'Karyawan Satu',
        ]);
        $otherEmployee = Employee::create([
            'id_karyawan' => '4002',
            'nama' => 'Karyawan Dua',
        ]);

        Livewire::actingAs($admin)
            ->test(EditEmployee::class, ['employee' => $employee])
            ->set('idKaryawan', $otherEmployee->id_karyawan)
            ->call('update')
            ->assertHasErrors(['idKaryawan' => 'unique']);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'id_karyawan' => '4001',
            'nama' => 'Karyawan Satu',
        ]);
    }

    public function test_employee_edit_rejects_a_subordinate_as_its_supervisor(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $employee = Employee::create([
            'id_karyawan' => '5001',
            'nama' => 'Atasan',
        ]);
        $subordinate = Employee::create([
            'id_karyawan' => '5002',
            'nama' => 'Bawahan',
            'atasan_id' => $employee->id,
        ]);

        Livewire::actingAs($admin)
            ->test(EditEmployee::class, ['employee' => $employee])
            ->set('atasanId', (string) $subordinate->id)
            ->call('update')
            ->assertHasErrors(['atasanId']);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'atasan_id' => null,
        ]);
    }

    public function test_employee_with_pat_records_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $employee = Employee::create([
            'id_karyawan' => '6001',
            'nama' => 'Karyawan Berdata',
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::CLOSED,
        ]);
        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'employee_id' => $employee->id,
            'status' => Evaluation::FINAL,
        ]);

        Livewire::actingAs($admin)
            ->test(ShowEmployee::class, ['employee' => $employee])
            ->call('delete')
            ->assertSet('err', 'Karyawan ini masih memiliki akun, bawahan, atau data PAT. Pindahkan data terkait sebelum menghapusnya.');

        $this->assertModelExists($employee);
        $this->assertModelExists($evaluation);
    }

    public function test_employee_linked_to_an_account_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $account = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $employee = Employee::create([
            'id_karyawan' => '6101',
            'nama' => 'Karyawan Bertaut',
            'user_id' => $account->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ShowEmployee::class, ['employee' => $employee])
            ->call('delete')
            ->assertSet('err', 'Karyawan ini masih memiliki akun, bawahan, atau data PAT. Pindahkan data terkait sebelum menghapusnya.');

        $this->assertModelExists($employee);
        $this->assertModelExists($account);
    }

    public function test_employee_with_subordinates_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $employee = Employee::create([
            'id_karyawan' => '6201',
            'nama' => 'Atasan',
        ]);
        $subordinate = Employee::create([
            'id_karyawan' => '6202',
            'nama' => 'Bawahan',
            'atasan_id' => $employee->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ShowEmployee::class, ['employee' => $employee])
            ->call('delete')
            ->assertSet('err', 'Karyawan ini masih memiliki akun, bawahan, atau data PAT. Pindahkan data terkait sebelum menghapusnya.');

        $this->assertModelExists($employee);
        $this->assertSame($employee->id, $subordinate->refresh()->atasan_id);
    }

    public function test_admin_can_delete_employee_without_linked_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $employee = Employee::create([
            'id_karyawan' => '7001',
            'nama' => 'Karyawan Tanpa Data',
        ]);

        Livewire::actingAs($admin)
            ->test(ShowEmployee::class, ['employee' => $employee])
            ->call('delete')
            ->assertRedirectToRoute('admin.employees');

        $this->assertModelMissing($employee);
    }

    public function test_non_admin_cannot_open_employee_detail_or_edit_pages(): void
    {
        $head = User::factory()->create(['role' => User::ROLE_HEAD, 'is_active' => true]);
        $employee = Employee::create([
            'id_karyawan' => '8001',
            'nama' => 'Karyawan',
        ]);

        $this->actingAs($head)
            ->get(route('admin.employees.show', $employee))
            ->assertForbidden();

        $this->get(route('admin.employees.edit', $employee))
            ->assertForbidden();
    }
}
