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
        <div class="relative flex flex-col gap-5 p-5 sm:flex-row sm:items-start sm:justify-between sm:px-7 sm:py-8">
            <div class="min-w-0">
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                    Riwayat Penilaian
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Histori PAT per karyawan</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Lihat hasil penilaian final seluruh karyawan berdasarkan periode PAT.</p>
            </div>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form wire:submit="searchEmployees" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label class="label" for="cari">Cari karyawan</label>
                <input id="cari" type="search" wire:model="search"
                       class="input mt-1 w-full" placeholder="Cari berdasarkan nama atau ID karyawan">
            </div>
            <div class="flex gap-2 sm:pb-0.5">
                <button type="submit"
                        class="inline-flex size-11 items-center justify-center rounded-lg bg-toyota text-white shadow-sm transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                        aria-label="Cari karyawan" title="Cari karyawan">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                        <circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/>
                        <path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </button>
                <button type="button" wire:click="resetSearch"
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
        <table class="tbl min-w-[64rem]">
            <thead>
                <tr>
                    <th scope="col">Karyawan</th>
                    <th scope="col">Periode</th>
                    <th scope="col" class="text-right">HRD</th>
                    <th scope="col" class="text-right">Atasan</th>
                    <th scope="col" class="text-right">PAT</th>
                    <th scope="col">Grade</th>
                    <th scope="col" class="text-right">Kenaikan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $employee)
                    @php
                        $employeeResults = $results[$employee->id] ?? collect();
                    @endphp

                    @forelse ($employeeResults as $result)
                        <tr wire:key="history-result-{{ $result->id }}">
                            <td>
                                <div class="font-medium">{{ $employee->nama }}</div>
                                <div class="text-xs text-neutral-500">
                                    {{ $employee->id_karyawan }} · {{ $employee->jabatan ?? 'Tanpa jabatan' }} · {{ $employee->cabang ?? 'Tanpa cabang' }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap">{{ $result->period->nama }}</td>
                            <td class="text-right">{{ number_format($result->nilai_hrd, 2) }}</td>
                            <td class="text-right">{{ number_format($result->nilai_atasan, 2) }}</td>
                            <td class="text-right font-medium">{{ number_format($result->nilai_pat, 2) }}</td>
                            <td><x-grade :grade="$result->grade" /></td>
                            <td class="text-right">{{ $result->kenaikan_persen + 0 }}%</td>
                        </tr>
                    @empty
                        <tr wire:key="history-employee-{{ $employee->id }}">
                            <td>
                                <div class="font-medium">{{ $employee->nama }}</div>
                                <div class="text-xs text-neutral-500">
                                    {{ $employee->id_karyawan }} · {{ $employee->jabatan ?? 'Tanpa jabatan' }} · {{ $employee->cabang ?? 'Tanpa cabang' }}
                                </div>
                            </td>
                            <td colspan="6" class="text-sm text-neutral-500">Belum ada hasil final.</td>
                        </tr>
                    @endforelse
                @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-neutral-500">
                            {{ $search !== '' ? 'Karyawan tidak ditemukan. Coba periksa kembali nama atau ID karyawan.' : 'Belum ada data karyawan.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $employees->links('pagination.compact') }}
</div>
