<div class="space-y-6">
    <section aria-labelledby="user-detail-title" class="relative isolate overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-white via-white to-red-50/70 shadow-sm">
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
            <h1 id="user-detail-title" class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Detail Pengguna</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $user->name }} &middot; Username {{ $user->username }}</p>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    <section class="card">
        <div class="mb-2 flex flex-col gap-3 border-b border-neutral-200 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold">Informasi Akun</h2>
                <p class="mt-1 text-sm text-neutral-500">Informasi lengkap akun pengguna.</p>
            </div>
            <span class="badge {{ $user->is_active ? 'bg-green-100 text-green-800' : 'bg-neutral-100 text-neutral-600' }}">
                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Nama</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Username</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $user->username }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Email notifikasi</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $user->email ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Peran</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $roles[$user->role] ?? $user->role }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Karyawan tertaut</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">
                    {{ $user->employee ? $user->employee->nama.' ('.$user->employee->id_karyawan.')' : '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Divisi</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $user->employee?->divisi ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Dibuat pada</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-col gap-3 border-t border-neutral-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-neutral-600">Perubahan status akun akan memengaruhi kemampuan pengguna untuk masuk.</p>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="toggleActive" wire:confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?" @disabled($user->id === auth()->id()) class="btn shrink-0" title="{{ $user->id === auth()->id() ? 'Anda tidak dapat menonaktifkan akun sendiri' : '' }}">
                    {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                </button>
                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                        <path d="m15 5 4 4M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Edit
                </a>
                <button type="button" wire:click="delete" wire:confirm="Hapus akun {{ $user->name }}? Tindakan ini tidak dapat dibatalkan." @disabled($user->id === auth()->id()) class="btn btn-danger" aria-label="Hapus pengguna {{ $user->name }}" title="{{ $user->id === auth()->id() ? 'Anda tidak dapat menghapus akun sendiri' : 'Hapus pengguna' }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                        <path d="M4 7h16m-10 4v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Hapus
                </button>
            </div>
        </div>
    </section>
</div>
