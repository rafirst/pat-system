<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CreateUser;
use App\Livewire\Admin\EditUser;
use App\Livewire\Admin\ShowUser;
use App\Livewire\Admin\Users;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_user_index_lists_users_and_links_to_create_page_without_embedded_form(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        User::factory()->create([
            'name' => 'HR Satu',
            'username' => 'hr_satu',
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Pengguna')
            ->assertSee('HR Satu')
            ->assertSee('hr_satu')
            ->assertSee(route('admin.users.create'), false)
            ->assertSee(route('admin.users.show', User::where('username', 'hr_satu')->firstOrFail()), false)
            ->assertSee(route('admin.users.edit', User::where('username', 'hr_satu')->firstOrFail()), false)
            ->assertSee('Aksi')
            ->assertDontSee('Ganti password')
            ->assertDontSee('wire:click="delete"', false)
            ->assertDontSee('wire:submit="create"', false);
    }

    public function test_admin_can_search_users_and_reset_the_filter(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $matchingUser = User::factory()->create([
            'name' => 'Riky Lesmana',
            'username' => 'riky_hr',
            'role' => User::ROLE_HEAD,
        ]);
        Employee::create([
            'id_karyawan' => '5001',
            'nama' => 'Target Karyawan',
            'user_id' => $matchingUser->id,
        ]);
        User::factory()->create([
            'name' => 'Other User',
            'username' => 'other_user',
            'role' => User::ROLE_HR,
        ]);

        $component = Livewire::actingAs($admin)->test(Users::class)
            ->set('search', 'Target Karyawan')
            ->call('searchUsers')
            ->assertSee('Riky Lesmana')
            ->assertDontSee('Other User')
            ->set('search', 'other_user')
            ->call('searchUsers')
            ->assertSee('Other User')
            ->assertDontSee('Riky Lesmana');

        $component->call('resetSearch')
            ->assertSee('Riky Lesmana')
            ->assertSee('Other User');
    }

    public function test_admin_user_index_paginates_fifteen_users_per_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

        for ($userNumber = 1; $userNumber <= 15; $userNumber++) {
            User::factory()->create([
                'name' => sprintf('Pengguna %02d', $userNumber),
                'username' => sprintf('pengguna_%02d', $userNumber),
                'role' => User::ROLE_HR,
            ]);
        }

        $component = Livewire::actingAs($admin)->test(Users::class)
            ->assertSee('Pengguna 01')
            ->assertSee('Pengguna 14')
            ->assertDontSee('Pengguna 15')
            ->assertSee('Menampilkan 1&ndash;15 dari 16 pengguna', false);

        $component->call('setPage', 2)
            ->assertSee('Pengguna 15')
            ->assertSee('Menampilkan 16&ndash;16 dari 16 pengguna', false);
    }

    public function test_admin_can_open_user_creation_page_and_non_admin_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]))
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Tambah Pengguna')
            ->assertSee('Buat Akun')
            ->assertSee('Finance & Accounting')
            ->assertSee('Head')
            ->assertSee('Direksi')
            ->assertDontSee('Head divisi');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]))
            ->get(route('admin.users.create'))
            ->assertForbidden();
    }

    public function test_admin_can_view_and_edit_user_pages_while_non_admin_is_forbidden(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        $this->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee('Detail Pengguna')
            ->assertSee('Hapus');
        $this->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('Edit Pengguna')
            ->assertSee('Simpan Perubahan');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]))
            ->get(route('admin.users.show', $user))
            ->assertForbidden();
    }

    public function test_user_can_be_created_with_username_and_password_without_email(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        Livewire::test(CreateUser::class)
            ->set('name', 'HR Satu')
            ->set('username', 'hr.satu')
            ->set('password', 'password-123')
            ->set('role', User::ROLE_HR)
            ->call('create')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.users');

        $user = User::where('username', 'hr.satu')->firstOrFail();

        $this->assertNull($user->email);
        $this->assertTrue(Hash::check('password-123', $user->password));

        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Akun dibuat.');
    }

    public function test_head_account_can_be_created_with_notification_email(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $employee = Employee::create([
            'id_karyawan' => '1001',
            'nama' => 'Head Satu',
            'divisi' => 'After Sales',
        ]);

        Livewire::test(CreateUser::class)
            ->set('name', 'Head Satu')
            ->set('username', 'head_satu')
            ->set('email', 'head@example.test')
            ->set('password', 'password-123')
            ->set('role', User::ROLE_HEAD)
            ->set('division', 'After Sales')
            ->set('employeeId', (string) $employee->id)
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'username' => 'head_satu',
            'email' => 'head@example.test',
        ]);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'user_id' => User::where('username', 'head_satu')->value('id'),
        ]);
    }

    public function test_head_account_can_be_created_with_sales_division(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $employee = Employee::create([
            'id_karyawan' => '1002',
            'nama' => 'Head Sales',
            'divisi' => 'Sales',
        ]);

        Livewire::test(CreateUser::class)
            ->assertSee('Sales')
            ->set('name', 'Head Sales')
            ->set('username', 'head_sales')
            ->set('email', 'head.sales@example.test')
            ->set('password', 'password-123')
            ->set('division', 'Sales')
            ->set('employeeId', (string) $employee->id)
            ->call('create')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.users');

        $user = User::where('username', 'head_sales')->firstOrFail();
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_head_account_requires_notification_email(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        Livewire::test(CreateUser::class)
            ->set('name', 'Head Satu')
            ->set('username', 'head_satu')
            ->set('password', 'password-123')
            ->set('role', User::ROLE_HEAD)
            ->call('create')
            ->assertHasErrors(['email', 'division', 'employeeId'])
            ->assertSee('Pilih divisi untuk akun Head.');
    }

    public function test_director_account_requires_and_links_a_director_employee(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $employee = Employee::create([
            'id_karyawan' => '1050',
            'nama' => 'Direktur Satu',
            'divisi' => 'Direksi',
        ]);

        Livewire::test(CreateUser::class)
            ->set('name', 'Direktur Satu')
            ->set('username', 'direktur_satu')
            ->set('password', 'password-123')
            ->set('role', User::ROLE_DIREKSI)
            ->set('employeeId', (string) $employee->id)
            ->call('create')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.users');

        $director = User::where('username', 'direktur_satu')->firstOrFail();
        $this->assertSame(User::ROLE_DIREKSI, $director->role);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'user_id' => $director->id,
        ]);
    }

    public function test_director_account_cannot_be_created_without_a_linked_employee(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));

        Livewire::test(CreateUser::class)
            ->set('name', 'Direktur Satu')
            ->set('username', 'direktur_satu')
            ->set('password', 'password-123')
            ->set('role', User::ROLE_DIREKSI)
            ->call('create')
            ->assertHasErrors(['employeeId'])
            ->assertSee('Pilih karyawan yang ditautkan ke akun ini.');

        $this->assertDatabaseMissing('users', ['username' => 'direktur_satu']);
    }

    public function test_head_account_employee_options_are_filtered_by_selected_division(): void
    {
        Employee::create([
            'id_karyawan' => '1101',
            'nama' => 'Head After Sales',
            'divisi' => 'After Sales',
        ]);
        Employee::create([
            'id_karyawan' => '1102',
            'nama' => 'Head Finance',
            'divisi' => 'Finance & Accounting',
        ]);

        Livewire::test(CreateUser::class)
            ->set('division', 'After Sales')
            ->assertSee('Head After Sales')
            ->assertDontSee('Head Finance');
    }

    public function test_head_account_rejects_employee_from_a_different_division(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $employee = Employee::create([
            'id_karyawan' => '1201',
            'nama' => 'Head Finance',
            'divisi' => 'Finance & Accounting',
        ]);

        Livewire::test(CreateUser::class)
            ->set('name', 'Head Accounting')
            ->set('username', 'head_accounting')
            ->set('email', 'head@example.test')
            ->set('password', 'password-123')
            ->set('division', 'After Sales')
            ->set('employeeId', (string) $employee->id)
            ->call('create')
            ->assertHasErrors(['employeeId']);

        $this->assertDatabaseMissing('users', ['username' => 'head_accounting']);
    }

    public function test_admin_can_edit_user_and_move_the_head_employee_link(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $user = User::factory()->create([
            'name' => 'Head Lama',
            'username' => 'head_lama',
            'email' => 'old@example.test',
            'role' => User::ROLE_HEAD,
        ]);
        $previousEmployee = Employee::create([
            'id_karyawan' => '2001',
            'nama' => 'Karyawan Lama',
            'divisi' => 'After Sales',
            'user_id' => $user->id,
        ]);
        $newEmployee = Employee::create([
            'id_karyawan' => '2002',
            'nama' => 'Karyawan Baru',
            'divisi' => 'After Sales',
        ]);

        Livewire::test(EditUser::class, ['user' => $user])
            ->set('name', 'Head Baru')
            ->set('username', 'head.baru')
            ->set('email', 'new@example.test')
            ->set('division', 'After Sales')
            ->set('employeeId', (string) $newEmployee->id)
            ->set('password', 'password-baru')
            ->call('update')
            ->assertHasNoErrors()
            ->assertRedirectToRoute('admin.users');

        $updatedUser = $user->fresh();
        $this->assertSame('Head Baru', $updatedUser->name);
        $this->assertSame('head.baru', $updatedUser->username);
        $this->assertSame('new@example.test', $updatedUser->email);
        $this->assertTrue(Hash::check('password-baru', $updatedUser->password));
        $this->assertDatabaseHas('employees', ['id' => $previousEmployee->id, 'user_id' => null]);
        $this->assertDatabaseHas('employees', ['id' => $newEmployee->id, 'user_id' => $user->id]);
        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Data pengguna berhasil diperbarui.');
    }

    public function test_admin_can_change_user_role_and_detach_employee_from_non_head_user(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $user = User::factory()->create(['role' => User::ROLE_HEAD, 'email' => 'head@example.test']);
        $employee = Employee::create([
            'id_karyawan' => '3001',
            'nama' => 'Head Satu',
            'user_id' => $user->id,
        ]);

        Livewire::test(EditUser::class, ['user' => $user])
            ->set('role', User::ROLE_HR)
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => User::ROLE_HR, 'email' => 'head@example.test']);
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'user_id' => null]);
    }

    public function test_edit_rejects_an_employee_already_linked_to_another_user(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]));
        $user = User::factory()->create(['role' => User::ROLE_HEAD, 'email' => 'head@example.test']);
        $otherUser = User::factory()->create(['role' => User::ROLE_HEAD, 'email' => 'other@example.test']);
        $employee = Employee::create([
            'id_karyawan' => '4001',
            'nama' => 'Sudah Tertaut',
            'divisi' => 'After Sales',
            'user_id' => $otherUser->id,
        ]);

        Livewire::test(EditUser::class, ['user' => $user])
            ->set('division', 'After Sales')
            ->set('employeeId', (string) $employee->id)
            ->call('update')
            ->assertHasErrors(['employeeId']);

        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'user_id' => $otherUser->id]);
    }

    public function test_admin_can_delete_user_from_detail_page_but_not_delete_own_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $user = User::factory()->create(['role' => User::ROLE_HR]);
        $this->actingAs($admin);

        Livewire::test(ShowUser::class, ['user' => $user])
            ->call('delete')
            ->assertRedirectToRoute('admin.users');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);

        Livewire::test(ShowUser::class, ['user' => $admin])
            ->call('delete')
            ->assertSet('err', 'Anda tidak bisa menghapus akun sendiri.');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_toggle_another_users_status_but_not_disable_own_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $user = User::factory()->create(['role' => User::ROLE_HR, 'is_active' => true]);
        $this->actingAs($admin);

        Livewire::test(ShowUser::class, ['user' => $user])
            ->call('toggleActive')
            ->assertRedirectToRoute('admin.users');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Status akun diubah.');

        Livewire::test(ShowUser::class, ['user' => $admin])
            ->call('toggleActive')
            ->assertSet('err', 'Anda tidak bisa menonaktifkan akun sendiri.');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }
}
