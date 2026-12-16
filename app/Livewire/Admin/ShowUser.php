<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Pengguna')]
class ShowUser extends Component
{
    use WithFlash;

    public User $user;

    public function mount(User $user): void
    {
        $this->user = $user;
    }

    public function toggleActive(): void
    {
        $this->clearFlash();

        if ($this->user->id === auth()->id()) {
            $this->fail('Anda tidak bisa menonaktifkan akun sendiri.');

            return;
        }

        $this->user->update(['is_active' => ! $this->user->is_active]);
        session()->flash('users_success', 'Status akun diubah.');
        $this->redirectRoute('admin.users');
    }

    public function delete(): void
    {
        $this->clearFlash();

        if ($this->user->id === auth()->id()) {
            $this->fail('Anda tidak bisa menghapus akun sendiri.');

            return;
        }

        $this->user->delete();
        session()->flash('users_success', 'Pengguna berhasil dihapus.');
        $this->redirectRoute('admin.users');
    }

    public function render()
    {
        return view('livewire.admin.show-user', [
            'user' => $this->user->loadMissing('employee'),
            'roles' => [
                User::ROLE_ADMIN => 'Administrator',
                User::ROLE_HR => 'HR',
                User::ROLE_HEAD => 'Head',
                User::ROLE_DIREKSI => 'Direksi',
            ],
        ]);
    }
}
