<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CreateEmployee;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreateEmployeeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_open_dedicated_employee_creation_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        $this->get(route('admin.employees.create'))
            ->assertOk()
            ->assertSee('Tambah karyawan')
            ->assertSee('Simpan Karyawan');
    }

    public function test_non_admin_cannot_open_employee_creation_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]));

        $this->get(route('admin.employees.create'))->assertForbidden();
    }

    public function test_admin_can_manually_add_top_level_employee_without_supervisor(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        Livewire::test(CreateEmployee::class)
            ->set('idKaryawan', '1001')
            ->set('nama', 'Karyawan Atasan')
            ->call('createEmployee')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.employees');

        $this->assertDatabaseHas('employees', [
            'id_karyawan' => '1001',
            'nama' => 'Karyawan Atasan',
            'atasan_id' => null,
        ]);

        $this->get(route('admin.employees'))
            ->assertOk()
            ->assertSee('Data karyawan berhasil ditambahkan.');
    }

    public function test_admin_can_manually_add_subordinate_under_an_active_supervisor(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $supervisor = Employee::create([
            'id_karyawan' => '2001',
            'nama' => 'Karyawan Atasan',
        ]);

        Livewire::test(CreateEmployee::class)
            ->set('idKaryawan', '2002')
            ->set('nama', 'Karyawan Bawahan')
            ->set('atasanId', (string) $supervisor->id)
            ->call('createEmployee')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.employees');

        $this->assertDatabaseHas('employees', [
            'id_karyawan' => '2002',
            'nama' => 'Karyawan Bawahan',
            'atasan_id' => $supervisor->id,
        ]);
    }

    public function test_manual_employee_creation_rejects_duplicate_employee_id(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        Employee::create([
            'id_karyawan' => '3001',
            'nama' => 'Karyawan Sebelumnya',
        ]);

        Livewire::test(CreateEmployee::class)
            ->set('idKaryawan', '3001')
            ->set('nama', 'Karyawan Duplikat')
            ->call('createEmployee')
            ->assertHasErrors(['idKaryawan'])
            ->assertSee('ID Karyawan sudah terdaftar.');

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_manual_employee_creation_rejects_inactive_supervisor(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $supervisor = Employee::create([
            'id_karyawan' => '4001',
            'nama' => 'Karyawan Nonaktif',
            'is_active' => false,
        ]);

        Livewire::test(CreateEmployee::class)
            ->set('idKaryawan', '4002')
            ->set('nama', 'Karyawan Bawahan')
            ->set('atasanId', (string) $supervisor->id)
            ->call('createEmployee')
            ->assertHasErrors(['atasanId'])
            ->assertSee('Atasan yang dipilih tidak ditemukan atau tidak aktif.');

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_manual_employee_creation_rejects_unknown_branch_code(): void
    {
        Livewire::test(CreateEmployee::class)
            ->set('idKaryawan', '5001')
            ->set('nama', 'Karyawan Cabang')
            ->set('cabang', 'TAG PALEMBANG')
            ->call('createEmployee')
            ->assertHasErrors(['cabang']);

        $this->assertDatabaseCount('employees', 0);
    }
}
