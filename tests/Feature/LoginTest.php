<?php

namespace Tests\Feature;

use App\Livewire\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_page_displays_the_system_name_in_the_topbar(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Performance Evaluation System');
    }

    public function test_active_user_can_log_in_with_username_and_password(): void
    {
        User::factory()->create([
            'username' => 'hr.satu',
            'password' => 'password-123',
        ]);

        Livewire::test(Login::class)
            ->set('username', 'hr.satu')
            ->set('password', 'password-123')
            ->call('login')
            ->assertRedirect(route('dashboard'));
    }

    public function test_user_cannot_log_in_with_email_instead_of_username(): void
    {
        User::factory()->create([
            'username' => 'hr_satu',
            'email' => 'hr@example.test',
        ]);

        Livewire::test(Login::class)
            ->set('username', 'hr@example.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors(['username']);
    }

    public function test_inactive_user_cannot_log_in_with_username_and_password(): void
    {
        User::factory()->create([
            'username' => 'hr_satu',
            'password' => 'password-123',
            'is_active' => false,
        ]);

        Livewire::test(Login::class)
            ->set('username', 'hr_satu')
            ->set('password', 'password-123')
            ->call('login')
            ->assertHasErrors(['username']);
    }
}
