<div class="space-y-5">
    <header>
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('direksi.evaluate.index') }}" class="border-l-2 border-toyota pl-2 font-semibold text-slate-800 hover:text-toyota">Penilaian Head</a>
            <span aria-hidden="true">/</span>
            <span>Impor Excel</span>
        </div>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Import Nilai Penilaian</h1>
        @if ($period)
            <p class="mt-1 text-sm text-slate-600">{{ $period->nama }} &middot; {{ $evaluations->count() }} Head dapat dinilai</p>
        @endif
    </header>

    <x-flash :ok="$ok" :err="$err" />

    @if ($importErrors !== [])
        <ul class="max-h-48 list-disc space-y-0.5 overflow-y-auto rounded-lg bg-red-50 p-3 pl-6 text-sm text-red-800">
            @foreach ($importErrors as $error)
                <li wire:key="evaluation-import-error-{{ $loop->index }}">{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if (! $period)
        <div class="card text-sm text-neutral-600">Tidak ada periode PAT yang sedang berjalan.</div>
    @elseif ($criteria->isEmpty())
        <div class="card text-sm text-neutral-600">Belum ada kriteria penilaian untuk periode ini.</div>
    @elseif ($evaluations->isEmpty())
        <div class="card text-sm text-neutral-600">Tidak ada penilaian Head yang masih dapat diubah.</div>
    @else
        <form wire:submit="import" class="space-y-4">
            <section class="card">
                <div class="flex items-start gap-3 sm:gap-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-toyota text-sm font-bold text-white shadow-sm shadow-toyota/20">1</span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Siapkan File</h2>
                                <p class="mt-0.5 text-sm text-slate-600">Unduh template, isi nilai 0 sampai 100, lalu unggah kembali.</p>
                            </div>
                            <a href="{{ route('direksi.evaluate.import.template') }}" class="btn shrink-0 border-toyota text-toyota hover:bg-red-50">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Unduh Template Excel
                            </a>
                        </div>

                        <div class="mt-3 overflow-x-auto rounded-lg bg-slate-100 px-3 py-2.5">
                            <p class="whitespace-nowrap font-mono text-xs font-medium text-slate-700 sm:text-sm">
                                ID Karyawan | Nama
                                @foreach ($criteria as $criterion)
                                    <span wire:key="evaluation-import-criterion-{{ $criterion->id }}"> | {{ $criterion->nama }}</span>
                                @endforeach
                            </p>
                        </div>

                        <div class="mt-2 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="mt-0.5 size-4 shrink-0">
                                <path d="m12 3 10 18H2L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                <path d="M12 9v5m0 3h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                            <p>Gunakan template sesuai periode ini dan isi semua nilai. Setiap baris yang valid akan langsung dikirim ke HR.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="flex items-start gap-3 sm:gap-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-toyota text-sm font-bold text-white shadow-sm shadow-toyota/20">2</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold text-slate-900">Upload File</h2>
                        <p class="mt-0.5 text-sm text-slate-600">Pilih file Excel atau CSV yang akan diimpor.</p>

                        <div class="mt-3 grid gap-3 lg:grid-cols-2">
                            <label for="evaluation-import-file" class="relative flex min-h-36 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-300 bg-white px-4 py-5 text-center transition hover:border-toyota hover:bg-red-50/40 focus-within:border-toyota focus-within:ring-2 focus-within:ring-toyota/20">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-8 text-slate-400">
                                    <path d="M7 18a4 4 0 0 1-.4-7.98A5.5 5.5 0 0 1 17.3 8a4.5 4.5 0 0 1 .2 9M12 12v9m0-9-3 3m3-3 3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span class="mt-1 text-sm font-bold text-slate-800">Pilih file untuk diunggah</span>
                                <span class="text-xs text-slate-500">Format .xlsx / .xls / .csv</span>
                                <input id="evaluation-import-file" type="file" wire:model="file" accept=".xlsx,.xls,.csv" class="absolute inset-0 size-full cursor-pointer opacity-0 focus-visible:rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" aria-label="Pilih file nilai penilaian">
                            </label>

                            <div role="status" class="flex min-h-36 items-center gap-4 rounded-xl bg-slate-100 px-4 py-5 sm:px-6">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-green-600 text-lg font-bold text-white shadow-sm">
                                    @if ($file)
                                        {{ strtoupper($file->getClientOriginalExtension()) }}
                                    @else
                                        XLS
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    @if ($file)
                                        <p class="break-all text-sm font-bold text-slate-900">{{ $file->getClientOriginalName() }}</p>
                                        <p class="mt-1 text-sm text-slate-600">File siap diimpor.</p>
                                    @else
                                        <p class="text-sm font-bold text-slate-800">Belum ada file dipilih</p>
                                        <p class="mt-1 text-sm text-slate-500">Ukuran maksimum 5 MB.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @error('file')
                            <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('direksi.evaluate.index') }}" class="btn min-h-11 px-5">Kembali</a>
                <button type="submit" class="btn btn-primary min-h-11 px-5" wire:loading.attr="disabled" wire:target="file,import">
                    <span wire:loading.remove wire:target="file,import">Import Nilai</span>
                    <span wire:loading wire:target="file,import">Memproses...</span>
                </button>
            </div>
        </form>

        <section aria-labelledby="head-scoring-guide" class="card space-y-3">
            <div>
                <h2 id="head-scoring-guide" class="font-bold">Panduan Perhitungan Penilaian Head</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Beri nilai 0-100 untuk setiap kriteria. Nilai kontribusi Head dihitung dari rata-rata semua kriteria dikalikan bobot 70%.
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
