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
                <p class="mt-3 max-w-3xl text-sm text-slate-600">
                    Pilih karyawan untuk mengisi atau mengubah nilai. Penilaian lengkap akan langsung dikirim ke HR.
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

        <form wire:submit="applySearch" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <input id="cari" type="search" wire:model="search" class="input" placeholder="Masukkan ID karyawan atau nama">
            </div>
            <div class="flex shrink-0 items-center gap-2">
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
                @if ($hasEditableEvaluations)
                    <a href="{{ route('evaluate.import') }}" class="btn size-9 p-0"
                       aria-label="Impor nilai penilaian dari Excel" title="Impor Excel">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                            <path d="M12 16V4m0 0L7 9m5-5 5 5M4 16v4h16v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                @endif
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
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($individualEvaluations as $evaluation)
                            @php
                                $canEdit = $editable[$evaluation->id] ?? false;
                                $hasScores = $evaluation->scores->isNotEmpty();
                                $routePrefix = 'evaluate';
                                $actionRoute = $canEdit
                                    ? ($routePrefix.($hasScores ? '.edit' : '.create'))
                                    : ($routePrefix.'.show');
                                $actionLabel = $canEdit
                                    ? ($hasScores ? 'Edit' : 'Input')
                                    : 'Lihat';
                            @endphp
                            <tr wire:key="head-evaluation-{{ $evaluation->id }}">
                                <td>{{ $evaluation->employee->id_karyawan }}</td>
                                <td>
                                    <div class="font-medium">{{ $evaluation->employee->nama }}</div>
                                    @if ($evaluation->status === 'returned' && $evaluation->catatan_kembali)
                                        <div class="mt-1 rounded bg-red-50 px-2 py-1 text-xs text-red-800">Catatan HR: {{ $evaluation->catatan_kembali }}</div>
                                    @endif
                                </td>
                                <td>{{ $evaluation->employee->divisi ?? '-' }}</td>
                                <td>{{ $evaluation->employee->jabatan ?? '-' }}</td>
                                <td>{{ $evaluation->employee->cabang ?? '-' }}</td>
                                <td><x-status :evaluation="$evaluation" /></td>
                                <td class="text-right">
                                    <a href="{{ route($actionRoute, ['evaluation' => $evaluation->id]) }}"
                                       class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                                       aria-label="{{ $actionLabel }} penilaian {{ $evaluation->employee->nama }}"
                                       title="{{ $actionLabel }} penilaian">
                                        @if ($actionRoute === 'evaluate.show')
                                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                                <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                                <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/>
                                            </svg>
                                        @elseif ($hasScores)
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
                            <tr>
                                <td colspan="7" class="text-center text-neutral-500">
                                    Tidak ada bawahan yang perlu dinilai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        {{ $individualEvaluations->links('pagination.compact') }}
    @endif
</div>
