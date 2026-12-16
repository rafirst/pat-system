<div class="space-y-6">
    <section aria-labelledby="evaluation-page-title" class="relative isolate overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-white via-white to-red-50/70 shadow-sm">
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
        <div class="relative p-5 sm:px-7 sm:py-6">
            <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                Evaluasi Kinerja
            </p>
            <h1 id="evaluation-page-title" class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                @if ($period)
                    Penilaian {{ $period->nama }}
                @else
                    Penilaian Bawahan
                @endif
            </h1>
            @if ($period)
                <p class="mt-1 text-sm text-slate-600">
                    Penilai: {{ $evaluatorName }}
                    @if ($deadline) <span aria-hidden="true">&middot;</span> Batas pengisian {{ $deadline->format('d/m/Y') }} @endif
                </p>
            @else
                <p class="mt-1 text-sm text-slate-600">Kelola penilaian karyawan berdasarkan periode PAT yang sedang berjalan.</p>
            @endif
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    @if (! $period)
        <div class="card text-sm text-neutral-600">Tidak ada periode PAT yang sedang berjalan.</div>
    @else
        @if ($pastDeadline)
            <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Batas pengisian sudah lewat. Hubungi HR untuk perpanjangan.</p>
        @endif

        <p class="text-sm text-neutral-600">Isi nilai 0 - 100 untuk setiap kriteria. Anda bisa menyimpan draft dulu, lalu kirim semuanya sekaligus.</p>

        @if ($evaluations->count() === 0)
            <div class="card text-sm text-neutral-600">Tidak ada bawahan yang perlu dinilai.</div>
        @else
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            @foreach ($criteria as $criterion)
                                <th class="text-center" title="{{ $criterion->nama }}">{{ $criterion->nama }}</th>
                            @endforeach
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($evaluations as $evaluation)
                            <tr wire:key="eval-{{ $evaluation->id }}">
                                <td class="min-w-48">
                                    <div class="font-medium">{{ $evaluation->employee->nama }}</div>
                                    <div class="text-xs text-neutral-500">{{ $evaluation->employee->jabatan }} - {{ $evaluation->employee->cabang }}</div>
                                    @if ($evaluation->status === 'returned' && $evaluation->catatan_kembali)
                                        <div class="mt-1 rounded bg-red-50 px-2 py-1 text-xs text-red-800">Catatan HR: {{ $evaluation->catatan_kembali }}</div>
                                    @endif
                                </td>
                                @foreach ($criteria as $criterion)
                                    <td class="text-center">
                                        <input type="number" min="0" max="100" step="0.01"
                                               wire:model="scores.{{ $evaluation->id }}.{{ $criterion->id }}"
                                               class="input w-20 text-center"
                                               aria-label="{{ $criterion->nama }} untuk {{ $evaluation->employee->nama }}"
                                               @disabled(! ($editable[$evaluation->id] ?? false))>
                                    </td>
                                @endforeach
                                <td><x-status :evaluation="$evaluation" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $evaluations->links('pagination.compact') }}

            @if ($hasEditableEvaluations)
                <div class="flex flex-wrap gap-3">
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="btn">Simpan draft</button>
                    <button type="button" wire:click="submit" wire:loading.attr="disabled"
                            wire:confirm="Kirim semua penilaian untuk ditinjau?"
                            class="btn btn-primary">Kirim penilaian</button>
                </div>
            @endif
        @endif
    @endif
</div>
