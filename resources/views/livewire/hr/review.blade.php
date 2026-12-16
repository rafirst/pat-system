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
        <div class="relative flex flex-col gap-5 p-5 sm:px-7 sm:py-8">
            <div class="min-w-0">
                {{-- <a href="{{ route('hr.progress', $period->id) }}" class="mb-3 inline-flex items-center gap-1 text-sm font-medium text-slate-600 transition hover:text-toyota">
                    <span aria-hidden="true">&larr;</span> {{ $period->nama }}
                </a> --}}
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                    Tinjau Penilaian
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Tinjau tim: {{ $evaluatorName }}</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Periksa hasil penilaian tim, kembalikan penilaian yang perlu direvisi, lalu finalkan jika sudah sesuai.</p>
            </div>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    @php $allocationBlocked = $preview['allocationError'] !== null; @endphp
    <section role="{{ $allocationBlocked ? 'alert' : 'status' }}" class="rounded-xl border p-4 shadow-sm sm:p-5 {{ $allocationBlocked ? 'border-red-200 bg-red-50 text-red-900' : ($preview['demotedCount'] > 0 ? 'border-amber-200 bg-amber-50 text-amber-950' : 'border-slate-200 bg-white text-slate-700') }}">
        <p class="text-xs font-semibold uppercase tracking-wide {{ $allocationBlocked ? 'text-red-700' : ($preview['demotedCount'] > 0 ? 'text-amber-800' : 'text-slate-500') }}">Batas distribusi grade</p>
        <p class="mt-1 text-sm">
            Kuota grade <strong>{{ $preview['top'] }}</strong>: {{ $preview['countTop'] }} orang ditetapkan dari maksimal {{ $preview['maxTop'] }}
            ({{ $preview['size'] }} bawahan, {{ rtrim(rtrim(number_format($period->persen_kuota, 2), '0'), '.') }}%).
        </p>
        @if ($allocationBlocked)
            <p class="mt-2 text-sm font-medium">{{ $preview['allocationError'] }}</p>
        @elseif ($preview['demotedCount'] > 0)
            <p class="mt-2 text-sm font-medium">
                Ada {{ $preview['candidateTopCount'] }} kandidat grade {{ $preview['top'] }}. Peringkat ditentukan dari nilai PAT akhir, nilai Atasan/Direksi, nilai HRD, lalu ID karyawan. {{ $preview['demotedCount'] }} kandidat di luar kuota otomatis mendapat grade B tanpa dikembalikan ke penilai.
            </p>
        @endif
    </section>

    <div class="table-wrap">
        <table class="tbl min-w-[68rem]">
            <thead>
                <tr>
                    <th scope="col">Karyawan</th>
                    <th scope="col" class="text-right">HRD</th>
                    <th scope="col" class="text-right">{{ $evaluatorLabel }} (70%)</th>
                    <th scope="col" class="text-right">PAT</th>
                    <th scope="col">Grade</th>
                    <th scope="col">Status</th>
                    <th scope="col">Kembalikan untuk revisi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pageRows as $row)
                    @php $e = $row['evaluation']; $h = $row['hasil']; @endphp
                    <tr wire:key="rev-{{ $e->id }}">
                        <td class="min-w-48">
                            <div class="font-medium">{{ $e->employee->nama }}</div>
                            <div class="text-xs text-neutral-500">{{ $e->employee->jabatan }} - {{ $e->employee->cabang }}</div>
                            @if ($e->filled_by_user_id)
                                <div class="text-xs text-amber-700">{{ $evaluatorId ? 'Diisi oleh HR atas nama penilai' : 'Diisi oleh Direksi' }}</div>
                            @endif
                        </td>
                        <td class="text-right">{{ $h ? number_format($h['nilai_hrd'], 2) : '-' }}</td>
                        <td class="text-right">{{ $h ? number_format($h['nilai_atasan'], 2) : '-' }}</td>
                        <td class="text-right font-medium">{{ $h ? number_format($h['nilai_pat'], 2) : '-' }}</td>
                        <td><x-grade :grade="$h['grade'] ?? null" /></td>
                        <td><x-status :evaluation="$e" /></td>
                        <td>
                            @if ($e->status === 'submitted')
                                <div class="flex gap-2">
                                    <input type="text" wire:model="notes.{{ $e->id }}" class="input min-w-48" placeholder="Alasan / catatan" aria-label="Catatan pengembalian {{ $e->employee->nama }}">
                                    <button type="button" wire:click="returnEvaluation({{ $e->id }})" class="btn btn-sm">Kembalikan</button>
                                </div>
                            @elseif ($e->status === 'returned')
                                <span class="text-xs text-neutral-500">Menunggu revisi: {{ $e->catatan_kembali }}</span>
                            @else
                                <span class="text-neutral-400">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $pageRows->links('pagination.compact') }}

    @if ($preview['canFinalize'])
        <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <p class="text-sm text-slate-600">Pastikan seluruh hasil sudah benar. Setelah difinalkan, hasil tim akan dikunci.</p>
            <button type="button" wire:click="finalize" wire:loading.attr="disabled"
                    wire:confirm="Finalkan tim ini? Hasil akan dikunci."
                    class="btn btn-primary shrink-0">Finalkan tim</button>
        </div>
    @endif
</div>
