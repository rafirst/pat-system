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
                    Data Karyawan
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Karyawan</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Kelola data karyawan yang digunakan dalam proses penilaian PAT dan hubungan atasan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.employees.import') }}" class="btn">Import</a>
                <a href="{{ route('admin.employees.create') }}" class="btn btn-primary">+ Tambah</a>
            </div>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />
    @if ($importErrors)
        <ul class="max-h-48 list-disc space-y-0.5 overflow-y-auto rounded-lg bg-red-50 p-3 pl-6 text-sm text-red-800">
            @foreach ($importErrors as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
    @endif

    <section class="card">
        <label class="label" for="cari">Cari karyawan</label>
        <input id="cari" type="search" wire:model.live.debounce.400ms="search" class="input"
               placeholder="Cari berdasarkan ID, nama, cabang, atau divisi">
    </section>

    <div class="table-wrap">
        <table class="tbl min-w-[76rem]">
            <thead>
                <tr>
                    <th scope="col">ID Karyawan</th><th scope="col">Nama</th><th scope="col">Cabang</th>
                    <th scope="col">Jabatan</th><th scope="col">Divisi</th><th scope="col">Atasan</th><th scope="col">Akun</th><th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $e)
                    <tr wire:key="emp-{{ $e->id }}">
                        <td>{{ $e->id_karyawan }}</td>
                        <td>{{ $e->nama }}</td>
                        <td>{{ $e->cabang }}</td>
                        <td>{{ $e->jabatan }}</td>
                        <td>{{ $e->divisi }}</td>
                        <td>{{ $e->atasan?->nama ?? '-' }}</td>
                        <td>{{ $e->user_id ? 'Ada' : '-' }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.employees.show', $e) }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" aria-label="Lihat karyawan {{ $e->nama }}" title="Lihat">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                        <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                        <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/>
                                    </svg>
                                </a>
                                <a href="{{ route('admin.employees.edit', $e) }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" aria-label="Edit karyawan {{ $e->nama }}" title="Edit">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                        <path d="m15 5 4 4M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-neutral-500">Belum ada data karyawan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $employees->links('pagination.compact') }}
</div>
