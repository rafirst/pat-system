<div class="space-y-6">
    <section aria-labelledby="employee-edit-title" class="relative isolate overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-white via-white to-red-50/70 shadow-sm">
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
            <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                Data Karyawan
            </p>
            <h1 id="employee-edit-title" class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Edit Karyawan</h1>
            <p class="mt-1 text-sm text-slate-600">Perbarui informasi {{ $employee->nama }}.</p>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    <form wire:submit="update" class="card space-y-4">
        <div class="border-b border-neutral-200 pb-4">
            <h2 class="text-lg font-bold">Informasi Karyawan</h2>
            <p class="mt-1 text-sm text-neutral-500">Perbarui rincian dan status karyawan.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label" for="employee-id">ID Karyawan <span class="text-toyota">*</span></label>
                <input id="employee-id" type="text" wire:model="idKaryawan" maxlength="40" class="input" required>
                @error('idKaryawan') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-nama">Nama <span class="text-toyota">*</span></label>
                <input id="employee-nama" type="text" wire:model="nama" maxlength="255" class="input" required>
                @error('nama') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-cabang">Cabang</label>
                <select id="employee-cabang" wire:model="cabang" class="input">
                    <option value="">Pilih cabang</option>
                    @foreach ($branches as $code => $name)
                        <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                    @endforeach
                </select>
                @error('cabang') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-jabatan">Jabatan</label>
                <input id="employee-jabatan" type="text" wire:model="jabatan" maxlength="255" class="input">
                @error('jabatan') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-divisi">Divisi</label>
                <input id="employee-divisi" type="text" wire:model="divisi" maxlength="255" class="input">
                @error('divisi') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-atasan">Atasan</label>
                <select id="employee-atasan" wire:model="atasanId" class="input">
                    <option value="">Tidak ada - dinilai oleh Direksi</option>
                    @foreach ($supervisors as $supervisor)
                        <option value="{{ $supervisor->id }}">
                            {{ $supervisor->nama }} ({{ $supervisor->id_karyawan }}){{ $supervisor->jabatan ? ' - '.$supervisor->jabatan : '' }}
                        </option>
                    @endforeach
                </select>
                @error('atasanId') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-tanggal-masuk">Tanggal Masuk</label>
                <input id="employee-tanggal-masuk" type="date" wire:model="tanggalMasuk" class="input">
                @error('tanggalMasuk') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-gaji-terakhir">Gaji Terakhir (Rp)</label>
                <input id="employee-gaji-terakhir" type="number" wire:model="gajiTerakhir" min="0" step="0.01" class="input">
                @error('gajiTerakhir') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="employee-active">Status</label>
                <select id="employee-active" wire:model="isActive" class="input">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
                @error('isActive') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-neutral-200 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.employees', $employee) }}" class="btn">Batal</a>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="update">
                <span wire:loading.remove wire:target="update">Simpan Perubahan</span>
                <span wire:loading wire:target="update">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
