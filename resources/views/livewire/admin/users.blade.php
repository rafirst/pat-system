<div class="space-y-6">
    <section class="relative isolate overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-white via-white to-red-50/70 shadow-sm">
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
        <div class="relative flex flex-col gap-5 p-5 sm:flex-row sm:items-end sm:justify-between sm:px-7 sm:py-8">
            <div class="min-w-0">
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                    Manajemen Akses
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Pengguna</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Kelola akun sistem, peran, status aktif, dan tautan ke data karyawan.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">+ Users</a>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form wire:submit="searchUsers" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label class="label" for="user-search">Cari pengguna</label>
                <input id="user-search" type="search" wire:model="search"
                       class="input mt-1 w-full" placeholder="Cari nama, username, email, atau karyawan">
            </div>
            <div class="flex gap-2 sm:pb-0.5">
                <button type="submit" wire:loading.attr="disabled" wire:target="searchUsers"
                        class="inline-flex size-11 items-center justify-center rounded-lg bg-toyota text-white shadow-sm transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                        aria-label="Cari pengguna" title="Cari pengguna">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                        <circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/>
                        <path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </button>
                <button type="button" wire:click="resetSearch" wire:loading.attr="disabled" wire:target="resetSearch"
                        class="inline-flex size-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-toyota focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                        aria-label="Reset pencarian" title="Reset pencarian">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                        <path d="M3 12a9 9 0 1 0 2.64-6.36L3 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M3 3v5h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </form>
    </section>

    <div class="table-wrap">
        <table class="tbl min-w-[72rem]">
            <thead>
                <tr>
                    <th scope="col">Nama</th><th scope="col">Username</th><th scope="col">Email notifikasi</th>
                    <th scope="col">Peran</th><th scope="col">Karyawan</th><th scope="col">Aktif</th><th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr wire:key="user-{{ $u->id }}">
                        <td>{{ $u->name }}</td>
                        <td>{{ $u->username }}</td>
                        <td>{{ $u->email ?? '-' }}</td>
                        <td>{{ $roles[$u->role] ?? $u->role }}</td>
                        <td>{{ $u->employee ? $u->employee->nama . ' (' . $u->employee->id_karyawan . ')' : '-' }}</td>
                        <td>
                            <span class="badge {{ $u->is_active ? 'bg-green-100 text-green-800' : 'bg-neutral-100 text-neutral-600' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.users.show', $u) }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" aria-label="Lihat pengguna {{ $u->name }}" title="Lihat">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                        <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                        <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/>
                                    </svg>
                                </a>
                                <a href="{{ route('admin.users.edit', $u) }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" aria-label="Edit pengguna {{ $u->name }}" title="Edit">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                        <path d="m15 5 4 4M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-neutral-500">Belum ada pengguna.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links('pagination.compact', ['itemLabel' => 'pengguna']) }}
</div>
