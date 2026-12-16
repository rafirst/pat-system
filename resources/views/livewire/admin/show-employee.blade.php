<div class="space-y-6">
    <section aria-labelledby="employee-detail-title" class="relative isolate overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-white via-white to-red-50/70 shadow-sm">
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
                    Data Karyawan
                </p>
                <h1 id="employee-detail-title" class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Detail Karyawan</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $employee->nama }} &middot; ID {{ $employee->id_karyawan }}</p>
            </div>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    <section class="card">
        <div class="mb-2 flex flex-col gap-3 border-b border-neutral-200 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold">Informasi Karyawan</h2>
                <p class="mt-1 text-sm text-neutral-500">Informasi lengkap data karyawan.</p>
            </div>
            <span class="badge {{ $employee->is_active ? 'bg-green-100 text-green-800' : 'bg-neutral-100 text-neutral-600' }}">
                {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">ID Karyawan</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $employee->id_karyawan }}</dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Nama</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $employee->nama }}</dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Cabang</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">
                    {{ $employee->cabang ? $employee->cabang.' - '.($branches[$employee->cabang] ?? $employee->cabang) : '-' }}
                </dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Jabatan</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $employee->jabatan ?? '-' }}</dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Divisi</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $employee->divisi ?? '-' }}</dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Atasan</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $employee->atasan?->nama ?? '-' }}</dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Tanggal Masuk</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $employee->tanggal_masuk?->format('d/m/Y') ?? '-' }}</dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Gaji Terakhir</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">
                    {{ $employee->gaji_terakhir === null ? '-' : 'Rp '.number_format((float) $employee->gaji_terakhir, 0, ',', '.') }}
                </dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Akun Tertaut</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $employee->user?->name ?? '-' }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-neutral-200 pt-4">
            <a href="{{ route('admin.employees.edit', $employee) }}" class="btn btn-primary">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                    <path d="m15 5 4 4M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Edit
            </a>
            <button type="button" wire:click="delete" wire:confirm="Hapus data karyawan {{ $employee->nama }}? Tindakan ini tidak dapat dibatalkan." class="btn btn-danger" aria-label="Hapus karyawan {{ $employee->nama }}" title="Hapus">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                    <path d="M4 7h16m-10 4v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Hapus
            </button>
        </div>
    </section>
</div>
