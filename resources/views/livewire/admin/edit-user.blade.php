<div class="space-y-6">
    <section aria-labelledby="user-edit-title" class="relative isolate overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-white via-white to-red-50/70 shadow-sm">
        <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 hidden w-2/5 opacity-40 sm:block">
            <svg viewBox="0 0 500 140" preserveAspectRatio="none" class="h-full w-full">
                <polygon points="250,0 310,0 170,140 110,140" fill="#d9dde5"/>
                <polygon points="320,0 346,0 206,140 180,140" fill="#ffffff"/>
                <polygon points="354,0 430,0 290,140 214,140" fill="#eb0a1e" fill-opacity=".12"/>
            </svg>
        </div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 hidden w-2/5 opacity-60 sm:block">
            <svg viewBox="0 0 500 140" preserveAspectRatio="none" class="h-full w-full">
                <polygon points="250,0 310,0 170,140 110,140" fill="#d9dde5"/>
                <polygon points="320,0 346,0 206,140 180,140" fill="#ffffff"/>
                <polygon points="354,0 430,0 290,140 214,140" fill="#eb0a1e" fill-opacity=".12"/>
            </svg>
        </div>
        <div class="relative p-5 sm:px-7 sm:py-8">
            <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                Manajemen Pengguna
            </p>
            <h1 id="user-edit-title" class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Edit Pengguna</h1>
            <p class="mt-1 text-sm text-slate-600">Perbarui informasi akun {{ $user->name }}.</p>
        </div>
    </section>
    <x-flash :ok="$ok" :err="$err" />

    <form wire:submit="update" class="card space-y-4">
        <div class="border-b border-neutral-200 pb-4">
            <h2 class="text-lg font-bold">Informasi Akun</h2>
            <p class="mt-1 text-sm text-neutral-500">Perbarui rincian akun pengguna.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label class="label" for="user-name">Nama <span class="text-toyota">*</span></label>
                <input id="user-name" type="text" wire:model="name" maxlength="255" class="input" required>
                @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="user-username">Username <span class="text-toyota">*</span></label>
                <input id="user-username" type="text" wire:model="username" maxlength="255" class="input" autocomplete="username" required>
                @error('username') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="user-email">Email notifikasi <span class="text-xs font-normal text-neutral-500">(wajib untuk Head)</span></label>
                <input id="user-email" type="email" wire:model="email" maxlength="255" class="input" autocomplete="email">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="user-role">Peran <span class="text-toyota">*</span></label>
                <select id="user-role" wire:model.live="role" class="input">
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('role') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            @if ($role === \App\Models\User::ROLE_HEAD)
                <div>
                    <label class="label" for="user-division">Divisi <span class="text-toyota">*</span></label>
                    <select id="user-division" wire:model.live="division" class="input">
                        <option value="">Pilih divisi</option>
                        @foreach ($divisions as $divisionOption)
                            <option value="{{ $divisionOption }}">{{ $divisionOption }}</option>
                        @endforeach
                    </select>
                    @error('division') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            @endif
            @if (in_array($role, [\App\Models\User::ROLE_HEAD, \App\Models\User::ROLE_DIREKSI], true))
                <div>
                    <label class="label" for="user-employee">Tautkan ke data karyawan <span class="text-toyota">*</span></label>
                    <select id="user-employee" wire:model="employeeId" class="input" @disabled($role === \App\Models\User::ROLE_HEAD && $division === '')>
                        <option value="">Pilih karyawan</option>
                        @foreach ($availableEmployees as $employee)
                            <option value="{{ $employee->id }}">
                                {{ $employee->nama }} ({{ $employee->id_karyawan }}) - {{ $employee->jabatan }}, {{ $employee->cabang }}
                            </option>
                        @endforeach
                    </select>
                    @if ($role === \App\Models\User::ROLE_HEAD && $division === '')
                        <p class="mt-1 text-xs text-neutral-500">Pilih divisi terlebih dahulu.</p>
                    @elseif ($availableEmployees->isEmpty())
                        <p class="mt-1 text-xs text-neutral-500">Tidak ada karyawan aktif yang belum memiliki akun untuk ditautkan.</p>
                    @endif
                    @error('employeeId') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            @endif
            <div>
                <label class="label" for="user-password">Password baru <span class="text-xs font-normal text-neutral-500">(opsional)</span></label>
                <input id="user-password" type="password" wire:model="password" minlength="8" class="input" autocomplete="new-password">
                <p class="mt-1 text-xs text-neutral-500">Kosongkan jika tidak ingin mengganti password.</p>
                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-neutral-200 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.users', $user) }}" class="btn">Batal</a>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="update">
                <span wire:loading.remove wire:target="update">Simpan Perubahan</span>
                <span wire:loading wire:target="update">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
