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
            <div class="min-w-0">
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                    Detail Periode PAT
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $period->nama }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="text-sm text-slate-600">Status:</span>
                    <span class="badge {{ $period->isOpen() ? 'bg-green-50 text-green-800' : ($period->isDraft() ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                        {{ $period->statusLabel() }}
                    </span>
                </div>
                <p class="mt-2 max-w-2xl text-sm text-slate-600">Tinjau pengaturan, kriteria, dan informasi penilaian pada periode ini.</p>
            </div>
        </div>
    </section>

    <div class="card space-y-4">
        <h2 class="font-bold">Pengaturan</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <p class="label">Batas pengisian (deadline)</p>
                <p>{{ $period->deadline?->format('d/m/Y') ?? 'Belum diatur' }}</p>
            </div>
            <div>
                <p class="label">Kuota grade tertinggi (% dari bawahan)</p>
                <p>{{ $period->persen_kuota + 0 }}%</p>
            </div>
            <div>
                <p class="label">Pembulatan kuota</p>
                <p>Selalu dibulatkan ke atas (ceil).</p>
            </div>
        </div>

        <div>
            <h3 class="label">Kriteria penilaian karyawan</h3>
            <ol class="list-decimal space-y-1 pl-5 text-sm">
                @forelse ($period->criteria as $c)
                    <li>{{ $c->nama }}</li>
                @empty
                    <li class="list-none text-neutral-500">Belum ada kriteria.</li>
                @endforelse
            </ol>
            <p class="mt-2 text-xs text-neutral-500">Pengaturan dan kriteria hanya dapat diubah dari halaman Edit saat periode masih Draft.</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-2 font-bold">Bobot &amp; grade</h2>
            <p class="mb-2 text-sm text-neutral-600">Bobot: HR {{ rtrim(rtrim(number_format($period->bobot_hrd, 2), '0'), '.') }}% : Penilaian Head oleh atasan/Direksi {{ rtrim(rtrim(number_format($period->bobot_atasan, 2), '0'), '.') }}%</p>
            <table class="tbl">
                <thead><tr><th>Grade</th><th>Nilai minimal</th><th>Kenaikan</th></tr></thead>
                <tbody>
                    @foreach ($period->grades as $g)
                        <tr><td><x-grade :grade="$g->grade" /></td><td>{{ $g->min_score + 0 }}</td><td>{{ $g->kenaikan_persen + 0 }}%</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card">
            <h2 class="mb-2 font-bold">Rules penilaian</h2>
            <table class="tbl">
                <thead><tr><th>Jenis</th><th>Kategori</th><th class="text-right">Bobot</th></tr></thead>
                <tbody>
                    @foreach ($period->hrdRules as $r)
                        <tr><td>{{ $r->label }}</td><td>{{ $r->kategori }}</td><td class="text-right">{{ $r->bobot + 0 }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
