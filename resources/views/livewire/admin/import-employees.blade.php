<div class="space-y-5">
    <header>
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('admin.employees') }}" class="border-l-2 border-toyota pl-2 font-semibold text-slate-800 hover:text-toyota">Data Karyawan</a>
            <span aria-hidden="true">/</span>
            <span>Impor</span>
        </div>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Impor Data Karyawan</h1>
    </header>

    <x-flash :ok="$ok" :err="$err" />

    <form wire:submit="import" class="space-y-4">
        <section class="card">
            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-toyota text-sm font-bold text-white shadow-sm shadow-toyota/20">1</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Siapkan File</h2>
                            <p class="mt-0.5 text-sm text-slate-600">Gunakan format kolom berikut pada baris pertama (header):</p>
                        </div>
                        <a href="{{ route('admin.download.employees') }}" class="btn shrink-0 border-toyota text-toyota hover:bg-red-50">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Unduh Template Excel
                        </a>
                    </div>

                    <div class="mt-3 overflow-x-auto rounded-lg bg-slate-100 px-3 py-2.5">
                        <p class="whitespace-nowrap font-mono text-xs font-medium text-slate-700 sm:text-sm">{{ implode('  |  ', $headers) }}</p>
                    </div>

                    <div class="mt-2 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="mt-0.5 size-4 shrink-0">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <p><strong>ID Atasan</strong> dikosongkan untuk karyawan paling atas (dinilai Direksi).</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-toyota text-sm font-bold text-white shadow-sm shadow-toyota/20">2</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-bold text-slate-900">Perhatikan Kode Cabang</h2>
                    <p class="mt-0.5 text-sm text-slate-600">Gunakan kode cabang sesuai tujuan data yang akan diimpor.</p>

                    <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6">
                        @foreach ($branches as $code => $name)
                            <div class="flex min-h-14 flex-col items-center justify-center rounded-lg border border-slate-200 bg-white px-2 py-2 text-center">
                                <span class="text-sm font-bold tracking-wide text-slate-900">{{ $code }}</span>
                                <span class="text-xs text-slate-500">{{ $name }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-2 flex items-start gap-2 rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="mt-0.5 size-4 shrink-0">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <p>Nama cabang lama seperti <strong>TAG PALEMBANG</strong> juga akan dikenali.</p>
                    </div>
                    <div class="mt-2 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="mt-0.5 size-4 shrink-0">
                            <path d="m12 3 10 18H2L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                            <path d="M12 9v5m0 3h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <p>Impor ulang dengan ID Karyawan yang sama akan memperbarui data. Gaji tersimpan tidak diubah oleh impor ini.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-toyota text-sm font-bold text-white shadow-sm shadow-toyota/20">3</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-bold text-slate-900">Upload File</h2>
                    <p class="mt-0.5 text-sm text-slate-600">Pilih file Excel atau CSV yang ingin diimpor.</p>

                    <div class="mt-3 grid gap-3 lg:grid-cols-2">
                        <label for="employee-import-file" class="relative flex min-h-36 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-300 bg-white px-4 py-5 text-center transition hover:border-toyota hover:bg-red-50/40 focus-within:border-toyota focus-within:ring-2 focus-within:ring-toyota/20">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-8 text-slate-400">
                                <path d="M7 18a4 4 0 0 1-.4-7.98A5.5 5.5 0 0 1 17.3 8a4.5 4.5 0 0 1 .2 9M12 12v9m0-9-3 3m3-3 3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span class="mt-1 text-sm font-bold text-slate-800">Seret dan lepas file di sini</span>
                            <span class="text-xs text-slate-500">atau</span>
                            <span class="btn btn-primary pointer-events-none mt-1 px-5 py-1.5">Pilih File</span>
                            <span class="mt-1 text-xs text-slate-500">.xlsx / .xls / .csv</span>
                            <input id="employee-import-file" type="file" wire:model="file" accept=".xlsx,.xls,.csv" class="absolute inset-0 size-full cursor-pointer opacity-0 focus-visible:rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" aria-label="Pilih file karyawan">
                        </label>

                        <div role="status" class="flex min-h-36 items-center gap-4 rounded-xl bg-slate-100 px-4 py-5 sm:px-6">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-green-600 text-lg font-bold text-white shadow-sm">
                                @if ($file)
                                    {{ strtoupper($file->getClientOriginalExtension()) }}
                                @else
                                    X
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                @if ($file)
                                    <p class="break-all text-sm font-bold text-slate-900">{{ $file->getClientOriginalName() }}</p>
                                    <p class="mt-1 text-sm text-slate-600">File siap diimpor.</p>
                                @else
                                    <p class="text-sm font-bold text-slate-800">Belum ada file dipilih</p>
                                    <p class="mt-1 text-sm text-slate-500">File siap diunggah setelah dipilih.</p>
                                @endif
                            </div>
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6 shrink-0 text-slate-400">
                                <circle cx="12" cy="12" r="10" fill="currentColor"/>
                                <path d="m7.5 12 3 3 6-6" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>

                    @error('file')
                        <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    @if ($importErrors)
                        <ul class="mt-3 max-h-48 list-disc space-y-0.5 overflow-y-auto rounded-lg bg-red-50 p-3 pl-6 text-sm text-red-800">
                            @foreach ($importErrors as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.employees') }}" class="btn min-h-11 px-5">Batal</a>
            <button type="submit" class="btn btn-primary min-h-11 px-5" wire:loading.attr="disabled" wire:target="file,import">
                <svg wire:loading.remove wire:target="file,import" aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                    <path d="M12 16V4m0 0L7 9m5-5 5 5M4 16v4h16v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span wire:loading.remove wire:target="file,import">Impor Data</span>
                <span wire:loading wire:target="file,import">Memproses...</span>
            </button>
        </div>
    </form>
</div>
