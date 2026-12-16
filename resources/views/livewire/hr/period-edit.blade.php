<div class="space-y-6">
    <div>
        <a href="{{ route('hr.periods') }}" class="text-sm text-neutral-600 hover:underline">&larr; Kembali ke index periode</a>
        <h1 class="mt-3 text-xl font-bold">Edit {{ $period->nama }}</h1>
        <p class="mt-1 text-sm text-neutral-600">Perbarui pengaturan dan kriteria periode yang masih berstatus Draft.</p>
    </div>

    <x-flash :ok="$ok" :err="$err" />

    <form wire:submit="saveSettings" class="card space-y-4">
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="label" for="deadline">Batas pengisian (deadline)</label>
                <input id="deadline" type="date" wire:model.live="deadline" class="input">
                @error('deadline') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="kuota">Kuota grade tertinggi (% dari bawahan)</label>
                <input id="kuota" type="number" step="0.01" min="0" max="100" wire:model.live="persenKuota" class="input">
                @error('persenKuota') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <p class="label">Pembulatan kuota</p>
                <p class="text-sm text-neutral-700">Selalu dibulatkan ke atas (ceil).</p>
            </div>
        </div>

        <div>
            <h2 class="label">Kriteria penilaian karyawan</h2>
            <div class="space-y-2">
                @foreach ($criteriaNames as $i => $nama)
                    <div class="flex gap-2" wire:key="crit-{{ $i }}">
                        <input type="text" wire:model.live.debounce.300ms="criteriaNames.{{ $i }}" class="input" aria-label="Kriteria {{ $i + 1 }}">
                        <button type="button" wire:click="removeCriterion({{ $i }})" class="btn btn-danger btn-sm" aria-label="Hapus kriteria {{ $i + 1 }}">Hapus</button>
                    </div>
                @endforeach
            </div>
            @error('criteriaNames') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            @error('criteriaNames.*') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            <button type="button" wire:click="addCriterion" class="btn btn-sm mt-2">+ Tambah kriteria</button>
            <p class="mt-2 text-xs text-neutral-500">Kriteria dari periode terakhir hanya menjadi pilihan awal. Perubahan tersimpan setelah tombol Simpan Pengaturan ditekan dan dikunci setelah periode dibuka.</p>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-neutral-200 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('hr.periods') }}" class="btn">Batal</a>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveSettings">
                <span wire:loading.remove wire:target="saveSettings">Simpan Pengaturan</span>
                <span wire:loading wire:target="saveSettings">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
