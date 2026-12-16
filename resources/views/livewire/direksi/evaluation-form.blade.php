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
        <div class="relative flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-6">
            <div class="min-w-0">
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                    Penilaian Kinerja
                </p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    @if ($mode === 'show')
                        Detail Penilaian Head
                    @elseif ($mode === 'edit')
                        Edit Penilaian Head
                    @else
                        Input Penilaian Head
                    @endif
                </h1>
                <p class="mt-2 max-w-3xl text-sm text-slate-600">
                    Halaman penilaian kinerja karyawan yang terdiri dari beberapa point.
                </p>
            </div>

        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    <section class="card space-y-5">
        <div class="border-b border-slate-200 pb-4">
            <h2 class="text-lg font-bold text-slate-900">{{ $employee->nama }}</h2>
            <p class="mt-1 text-sm text-slate-600">
                ID {{ $employee->id_karyawan }}
                <span aria-hidden="true">&middot;</span> {{ $employee->divisi ?? 'Tanpa divisi' }}
                <span aria-hidden="true">&middot;</span> {{ $employee->jabatan ?? 'Tanpa jabatan' }}
                <span aria-hidden="true">&middot;</span> {{ $employee->cabang ?? 'Tanpa cabang' }}
            </p>
            <div class="mt-3"><x-status :evaluation="$evaluation" /></div>
        </div>

        @if ($evaluation->status === 'returned' && $evaluation->catatan_kembali)
            <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">
                Catatan HR: {{ $evaluation->catatan_kembali }}
            </p>
        @endif

        @if (! $isEditable && $mode !== 'show')
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Penilaian ini tidak dapat diubah. Halaman dialihkan ke detail penilaian.
            </p>
        @elseif (! $isEditable)
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Penilaian hanya dapat dilihat karena sudah dikirim, difinalkan, periode ditutup, atau batas pengisian terlewat.
            </p>
        @endif

        @if ($criteria->isEmpty())
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">Periode ini belum memiliki kriteria penilaian.</p>
        @else
            @if ($mode !== 'show')
                <form wire:submit="save" class="space-y-4">
            @endif
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Kriteria</th>
                                <th class="w-40 text-center">Nilai (0-100)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($criteria as $criterion)
                                <tr wire:key="director-criterion-{{ $criterion->id }}">
                                    <td>{{ $criterion->nama }}</td>
                                    <td class="text-center">
                                        @if ($mode === 'show')
                                            {{ $scores[$criterion->id] ?? 'Belum diisi' }}
                                        @else
                                            <input id="score-{{ $criterion->id }}" type="number" min="0" max="100" step="0.01"
                                                   wire:model="scores.{{ $criterion->id }}" class="input w-28 text-center"
                                                   aria-label="Nilai {{ $criterion->nama }} untuk {{ $employee->nama }}"
                                                   @disabled(! $isEditable)>
                                            @error('scores.'.$criterion->id)
                                                <p class="mt-1 text-left text-sm text-red-700">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        <a href="{{ $indexUrl }}" class="btn">Kembali</a>
                        @if ($mode === 'show' && $isEditable)
                            <a href="{{ $editUrl }}" class="btn">Edit penilaian</a>
                        @endif
                    </div>

                    @if ($mode !== 'show' && $isEditable)
                        <div class="flex flex-col-reverse gap-2 sm:flex-row">
                            @if ($mode === 'edit' && $hasScores)
                                <button type="button" wire:click="delete" wire:loading.attr="disabled"
                                        wire:confirm="Hapus seluruh nilai draft untuk karyawan ini? Record penilaian tetap ada dan status dikembalikan ke draft."
                                        class="btn text-red-700 hover:border-red-300 hover:bg-red-50">
                                    Hapus nilai
                                </button>
                            @endif
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                                <span wire:loading.remove wire:target="save">Submit</span>
                                <span wire:loading wire:target="save">Mengirim...</span>
                            </button>
                        </div>
                    @endif
                </div>
            @if ($mode !== 'show')
                </form>
            @endif
        @endif
    </section>

    @if ($mode !== 'show')
        <section aria-labelledby="head-scoring-guide" class="card space-y-3">
            <div>
                <h2 id="head-scoring-guide" class="font-bold">Panduan Perhitungan Penilaian Head</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Beri nilai 0-100 untuk setiap kriteria. Rata-rata nilai ini menjadi bobot 70%; HR mengisi bobot 30% dari data absensi dan sanksi.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Rentang Nilai</th>
                            <th>Predikat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>91-100</td>
                            <td>Sangat Baik</td>
                        </tr>
                        <tr>
                            <td>80 sampai kurang dari 91</td>
                            <td>Baik</td>
                        </tr>
                        <tr>
                            <td>60 sampai kurang dari 80</td>
                            <td>Cukup</td>
                        </tr>
                        <tr>
                            <td>0 sampai kurang dari 60</td>
                            <td>Kurang</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
