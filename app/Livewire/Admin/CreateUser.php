<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Tambah Pengguna')]
class CreateUser extends Component
{
    use WithFlash;

    public string $name = '';

    public string $username = '';

    public ?string $email = null;

    public string $password = '';

    public string $role = User::ROLE_HEAD;

    public string $division = '';

    public string $employeeId = '';

    public function updatedRole(): void
    {
        $this->division = '';
        $this->employeeId = '';
    }

    public function updatedDivision(): void
    {
        $this->employeeId = '';
    }

    public function create(): void
    {
        $this->clearFlash();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')],
            'email' => [
                Rule::requiredIf($this->role === User::ROLE_HEAD),
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(User::ROLES)],
            'division' => [
                Rule::excludeIf($this->role !== User::ROLE_HEAD),
                'required',
                Rule::in(Employee::DIVISIONS),
            ],
            'employeeId' => [
                Rule::excludeIf(! in_array($this->role, [User::ROLE_HEAD, User::ROLE_DIREKSI], true)),
                'required',
                Rule::exists('employees', 'id')->where(function ($query) {
                    $query->whereNull('user_id')->where('is_active', true);
                    if ($this->role === User::ROLE_HEAD) {
                        $query->where('divisi', $this->division);
                    }
                }),
            ],
        ], [
            'division.required' => 'Pilih divisi untuk akun Head.',
            'division.in' => 'Divisi yang dipilih tidak valid.',
            'employeeId.required' => 'Pilih karyawan yang ditautkan ke akun ini.',
            'employeeId.exists' => 'Karyawan tidak ditemukan, tidak aktif, sudah punya akun, atau bukan dari divisi yang dipilih.',
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'role' => $data['role'],
                'is_active' => true,
            ]);

            if (in_array($data['role'], [User::ROLE_HEAD, User::ROLE_DIREKSI], true) && $data['employeeId'] !== '') {
                Employee::whereKey($data['employeeId'])->update(['user_id' => $user->id]);
            }
        });

        $this->reset(['name', 'username', 'email', 'password', 'division', 'employeeId']);
        session()->flash('users_success', 'Akun dibuat.');
        $this->redirectRoute('admin.users');
    }

    public function render()
    {
        return view('livewire.admin.create-user', [
            'availableEmployees' => Employee::whereNull('user_id')
                ->where('is_active', true)
                ->when($this->role === User::ROLE_HEAD, fn ($query) => $query->where('divisi', $this->division))
                ->orderBy('nama')
                ->get(['id', 'id_karyawan', 'nama', 'jabatan', 'cabang']),
            'divisions' => Employee::DIVISIONS,
            'roles' => [
                User::ROLE_ADMIN => 'Administrator',
                User::ROLE_HR => 'HR',
                User::ROLE_HEAD => 'Head',
                User::ROLE_DIREKSI => 'Direksi',
            ],
        ]);
    }
}
