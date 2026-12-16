<div class="space-y-6">
    <div>
        <h1 class="mt-3 text-xl font-bold">{{ $hasInput ? 'Edit' : 'Input' }} Absensi &amp; Sanksi</h1>
        <p class="mt-1 text-sm text-neutral-600">{{ $period->nama }} ({{ $period->statusLabel() }})</p>
    </div>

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
        </div>

        @if ($isLocked)
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                @if ($period->isClosed())
                    Periode sudah ditutup. Data hanya dapat dilihat.
                @else
                    Penilaian karyawan sudah final. Data hanya dapat dilihat.
                @endif
            </p>
        @endif

        @if ($period->hrdRules->isEmpty())
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Periode ini belum memiliki aturan absensi dan sanksi.
            </p>
        @else
            <form wire:submit="save" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($period->hrdRules as $rule)
                        <div>
                            <label class="label" for="count-{{ $rule->rule_key }}">{{ $rule->label }}</label>
                            <input id="count-{{ $rule->rule_key }}" type="number" min="0" max="999" step="1"
                                   wire:model="counts.{{ $rule->rule_key }}" class="input"
                                   @disabled($isLocked)>
                            @error('counts.'.$rule->rule_key)
                                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                @if (! $isLocked)
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                        <a href="{{ route('admin.hrd', $period->id) }}" class="btn">Batal</a>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save">{{ $hasInput ? 'Simpan Perubahan' : 'Simpan Penilaian' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                @endif
            </form>
        @endif
    </section>

    @if ($period->hrdRules->isNotEmpty())
        <section class="card space-y-3">
            <div>
                <h2 class="font-bold">Panduan aturan pengurang HRD</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Nilai HRD mentah dihitung dari 100 ditambah total abnormal dan total sanksi dikali 100, dengan nilai minimum 0.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th class="text-right">Bobot</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($period->hrdRules as $rule)
                            <tr>
                                <td>{{ $rule->label }}</td>
                                <td>{{ $rule->kategori }}</td>
                                <td class="text-right">{{ $rule->bobot + 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
