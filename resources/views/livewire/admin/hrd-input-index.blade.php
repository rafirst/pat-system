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
        <div class="relative p-5 sm:px-7 sm:py-8">
            <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                Pengelolaan Data HR
            </p>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Input Absensi &amp; Sanksi</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">Kelola data absensi dan sanksi karyawan secara teratur untuk setiap periode PAT.</p>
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

    @if (! $period)
        <section class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-toyota">Pilih periode</p>
                    <h2 class="mt-1 text-lg font-bold text-slate-900">Periode PAT yang tersedia</h2>
                    <p class="mt-1 text-sm text-slate-600">Pilih periode untuk melihat daftar karyawan dan mengelola datanya.</p>
                </div>
                @if ($periodCount > 0)
                    <div class="flex flex-wrap gap-2 text-xs font-medium">
                        <span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-slate-600">
                            {{ $periodCount }} periode PAT tersedia
                        </span>
                        <span class="rounded-full border border-green-200 bg-green-50 px-3 py-1.5 text-green-800">
                            {{ $openPeriodCount }} sedang berjalan
                        </span>
                    </div>
                @endif
            </div>

            @if ($periods->isNotEmpty())
                <div class="table-wrap">
                    <table class="tbl min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Tahun</th>
                                <th>Nama Periode</th>
                                <th>Status</th>
                                <th>Deadline</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                    @foreach ($periods as $p)
                        <tr wire:key="period-{{ $p->id }}">
                            <td>{{ $p->tahun }}</td>
                            <td class="font-semibold text-slate-900">{{ $p->nama }}</td>
                            <td>
                                <span class="badge {{ $p->isOpen() ? 'bg-green-50 text-green-800' : ($p->isDraft() ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $p->statusLabel() }}
                                </span>
                            </td>
                            <td>{{ $p->deadline?->format('d/m/Y') ?? '-' }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.hrd', $p->id) }}"
                                   class="btn btn-sm size-9 p-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                                   aria-label="Buka daftar karyawan {{ $p->nama }}" title="Buka daftar karyawan">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                        <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-3 text-sm text-blue-900">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="mt-0.5 size-5 shrink-0">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    <p>Data absensi dan sanksi disimpan terpisah untuk setiap periode PAT.</p>
                </div>
            @else
                <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-white px-6 py-10 text-center shadow-sm">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-red-50 text-toyota">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-7">
                            <rect x="3.5" y="5" width="17" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M7.5 3v4m9-4v4M4 9.5h16m3 8h-6m3-3v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <h3 class="mt-4 text-lg font-bold text-slate-900">Belum ada periode PAT</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-600">
                        Buat periode PAT terlebih dahulu sebelum mengisi data absensi dan sanksi karyawan.
                    </p>
                    <a href="{{ route('hr.periods') }}" class="btn btn-primary mt-5">Kelola Periode PAT</a>
                </div>
            @endif
        </div>
    @else
        <form wire:submit="applySearch" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <input id="cari" type="search" wire:model="search" class="input" placeholder="Masukkan ID karyawan atau nama">
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if (! $period->isClosed())
                    <a href="{{ route('admin.hrd.import', $period->id) }}"
                       class="inline-flex size-9 items-center justify-center rounded-lg border border-toyota text-toyota transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                       aria-label="Impor data absensi dan sanksi" title="Impor data">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                            <path d="M12 16V4m0 0L7 9m5-5 5 5M4 16v4h16v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                @endif
                <button type="submit" class="btn btn-primary size-9 p-0" wire:loading.attr="disabled" wire:target="applySearch"
                        aria-label="Cari karyawan" title="Cari">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                        <circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/>
                        <path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </button>
                <button type="button" wire:click="resetSearch" class="btn size-9 p-0" wire:loading.attr="disabled" wire:target="resetSearch"
                        aria-label="Reset pencarian" title="Reset">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                        <path d="M4.5 9a8 8 0 1 1-.2 5m.2-5V4.5M4.5 9H9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </form>

        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>ID Karyawan</th>
                        <th>Nama</th>
                        <th>Divisi</th>
                        <th>Jabatan</th>
                        <th>Cabang</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $employee)
                        @php
                            $hasInput = $inputs->has($employee->id);
                            $isLocked = $period->isClosed() || in_array($employee->id, $lockedEmployeeIds, true);
                        @endphp
                        <tr wire:key="hrd-employee-{{ $employee->id }}">
                            <td>{{ $employee->id_karyawan }}</td>
                            <td>{{ $employee->nama }}</td>
                            <td>{{ $employee->divisi ?? '-' }}</td>
                            <td>{{ $employee->jabatan ?? '-' }}</td>
                            <td>{{ $employee->cabang ?? '-' }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.hrd.input', [$period->id, $employee->id]) }}"
                                   class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                                   aria-label="{{ $isLocked ? 'Lihat' : ($hasInput ? 'Edit' : 'Input') }} data absensi dan sanksi {{ $employee->nama }}"
                                   title="{{ $isLocked ? 'Lihat data' : ($hasInput ? 'Edit data' : 'Input data') }}">
                                    @if ($isLocked)
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                            <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                            <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/>
                                        </svg>
                                    @elseif ($hasInput)
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                            <path d="m15 5 4 4M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    @else
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                            <path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                        </svg>
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-neutral-500">Belum ada data karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $rows->links('pagination.compact') }}
    @endif
</div>
