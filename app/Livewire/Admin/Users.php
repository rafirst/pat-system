<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Pengguna')]
class Users extends Component
{
    use WithFlash;
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->ok = session()->pull('users_success');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function searchUsers(): void
    {
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function render()
    {
        $query = User::with('employee')->orderBy('role')->orderBy('name');
        $search = trim($this->search);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(fn ($users) => $users
                ->where('name', 'like', $like)
                ->orWhere('username', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhereHas('employee', fn ($employees) => $employees
                    ->where('nama', 'like', $like)
                    ->orWhere('id_karyawan', 'like', $like)));
        }

        return view('livewire.admin.users', [
            'users' => $query->paginate(15),
            'roles' => [
                User::ROLE_ADMIN => 'Administrator',
                User::ROLE_HR => 'HR',
                User::ROLE_HEAD => 'Head',
                User::ROLE_DIREKSI => 'Direksi',
            ],
        ]);
    }
}
