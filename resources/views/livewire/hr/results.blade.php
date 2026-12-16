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
                    Hasil Penilaian PAT
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Hasil PAT</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Lihat hasil akhir penilaian karyawan berdasarkan periode, nilai, grade, dan kenaikan.</p>
            </div>
        </div>
    </section>

    <section class="card grid gap-4 sm:grid-cols-[12rem_minmax(0,1fr)_auto] sm:items-end">
        <div>
            <label class="label" for="periode">Periode</label>
            <select id="periode" wire:model.live="periodId" class="input">
                @foreach ($periods as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <form wire:submit="applySearch" class="flex min-w-0 items-end gap-2">
            <div class="min-w-0 flex-1">
                <label class="label" for="cari">Cari karyawan</label>
                <input id="cari" type="search" wire:model="search" class="input"
                       placeholder="Cari berdasarkan ID, nama, cabang, atau divisi">
            </div>
            <button type="submit" class="btn size-9 shrink-0 p-0" wire:loading.attr="disabled" wire:target="applySearch"
                    aria-label="Cari karyawan" title="Cari">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                    <circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/>
                    <path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </button>
            <button type="button" wire:click="resetSearch" class="btn size-9 shrink-0 p-0" wire:loading.attr="disabled" wire:target="resetSearch"
                    aria-label="Reset pencarian" title="Reset">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                    <path d="M4.5 9a8 8 0 1 1-.2 5m.2-5V4.5M4.5 9H9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </form>
        @if ($periodId)
            <a href="{{ route('hr.download.results', $periodId) }}" class="btn btn-primary size-9 justify-self-start p-0 sm:justify-self-auto"
               aria-label="Unduh Excel hasil PAT" title="Unduh Excel">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                    <path d="M12 3v12m0 0 4.5-4.5M12 15l-4.5-4.5M4 17v3h16v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
        @endif
    </section>

    @if ($summary->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Ringkasan grade</h2>
            <div class="flex flex-wrap gap-2 text-sm">
            @foreach ($summary as $grade => $total)
                <span class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-sm">
                    <x-grade :grade="$grade" /> <span>{{ $total }} orang</span>
                </span>
            @endforeach
            </div>
        </section>
    @endif

    <div class="table-wrap">
        <table class="tbl min-w-[72rem]">
            <thead>
                <tr>
                    <th>Nama</th><th>Cabang</th><th>Divisi</th><th>Atasan</th>
                    <th class="text-right">HRD</th><th class="text-right">Atasan</th><th class="text-right">PAT</th>
                     <th>Grade</th><th class="text-right">Kenaikan</th>{{--<th class="text-right">Besaran</th> --}}
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    @php $s = $r->snapshot ?? []; @endphp
                    <tr wire:key="res-{{ $r->id }}">
                        <td><div class="font-medium">{{ $s['nama'] ?? '-' }}</div><div class="text-xs text-neutral-500">{{ $s['id_karyawan'] ?? '' }} - {{ $s['jabatan'] ?? '' }}</div></td>
                        <td>{{ $s['cabang'] ?? '-' }}</td>
                        <td>{{ $s['divisi'] ?? '-' }}</td>
                        <td>{{ $s['atasan'] ?? '-' }}</td>
                        <td class="text-right">{{ number_format($r->nilai_hrd, 2) }}</td>
                        <td class="text-right">{{ number_format($r->nilai_atasan, 2) }}</td>
                        <td class="text-right font-medium">{{ number_format($r->nilai_pat, 2) }}</td>
                        <td><x-grade :grade="$r->grade" /></td>
                        <td class="text-right">{{ $r->kenaikan_persen + 0 }}%</td>
                        {{-- <td class="text-right">{{ $r->besaran_kenaikan !== null ? 'Rp ' . number_format($r->besaran_kenaikan, 0, ',', '.') : '-' }}</td> --}}
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-neutral-500">Belum ada hasil final untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $rows->links('pagination.compact') }}
</div>
