<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithFlash;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Edit Pengguna')]
class EditUser extends Component
{
    use WithFlash;

    public User $user;

    public string $name = '';

    public string $username = '';

    public ?string $email = null;

    public string $role = '';

    public string $division = '';

    public string $employeeId = '';

    public ?string $password = null;

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->role = $user->role;
        $this->division = $user->employee?->divisi ?? '';
        $this->employeeId = (string) ($user->employee?->id ?? '');
    }

    public function updatedRole(): void
    {
        $this->division = '';
        $this->employeeId = '';
    }

    public function updatedDivision(): void
    {
        $this->employeeId = '';
    }

    public function update(): void
    {
        $this->clearFlash();
        $this->password = $this->password === '' ? null : $this->password;

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($this->user)],
            'email' => [
                Rule::requiredIf($this->role === User::ROLE_HEAD),
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user),
            ],
            'role' => ['required', Rule::in(User::ROLES)],
            'division' => [
                Rule::excludeIf($this->role !== User::ROLE_HEAD),
                'required',
                Rule::in($this->divisionOptions()),
            ],
            'employeeId' => [
                Rule::excludeIf(! in_array($this->role, [User::ROLE_HEAD, User::ROLE_DIREKSI], true)),
                'required',
                Rule::exists('employees', 'id')->where(function (QueryBuilder $query) {
                    $query->where(function (QueryBuilder $query) {
                        $query->whereNull('user_id')->orWhere('user_id', $this->user->id);
                    })->where('is_active', true);
                    if ($this->role === User::ROLE_HEAD) {
                        $query->where('divisi', $this->division);
                    }
                }),
            ],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'division.required' => 'Pilih divisi untuk akun Head.',
            'division.in' => 'Divisi yang dipilih tidak valid.',
            'employeeId.required' => 'Pilih karyawan yang ditautkan ke akun ini.',
            'employeeId.exists' => 'Karyawan tidak ditemukan, tidak aktif, sudah ditautkan ke akun lain, atau bukan dari divisi yang dipilih.',
        ]);

        if ($this->user->id === auth()->id() && $data['role'] !== $this->user->role) {
            $this->fail('Anda tidak bisa mengubah peran akun sendiri.');

            return;
        }

        DB::transaction(function () use ($data) {
            $this->user->update([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'role' => $data['role'],
                ...($data['password'] ? ['password' => $data['password']] : []),
            ]);

            Employee::where('user_id', $this->user->id)->update(['user_id' => null]);

            if (in_array($data['role'], [User::ROLE_HEAD, User::ROLE_DIREKSI], true) && $data['employeeId'] !== '') {
                Employee::whereKey($data['employeeId'])->update(['user_id' => $this->user->id]);
            }
        });

        session()->flash('users_success', 'Data pengguna berhasil diperbarui.');
        $this->redirectRoute('admin.users');
    }

    public function render()
    {
        return view('livewire.admin.edit-user', [
            'availableEmployees' => Employee::where('is_active', true)
                ->where(function (EloquentBuilder $query) {
                    $query->whereNull('user_id')->orWhere('user_id', $this->user->id);
                })
                ->when($this->role === User::ROLE_HEAD, fn (EloquentBuilder $query) => $query->where('divisi', $this->division))
                ->orderBy('nama')
                ->get(['id', 'id_karyawan', 'nama', 'jabatan', 'cabang']),
            'divisions' => $this->divisionOptions(),
            'roles' => [
                User::ROLE_ADMIN => 'Administrator',
                User::ROLE_HR => 'HR',
                User::ROLE_HEAD => 'Head',
                User::ROLE_DIREKSI => 'Direksi',
            ],
        ]);
    }

    /**
     * @return list<string>
     */
    private function divisionOptions(): array
    {
        $divisions = Employee::DIVISIONS;
        $currentDivision = $this->user->employee?->divisi;

        if ($currentDivision && ! in_array($currentDivision, $divisions, true)) {
            $divisions[] = $currentDivision;
        }

        return $divisions;
    }
}
