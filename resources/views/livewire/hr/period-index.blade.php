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
            <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                Pengelolaan PAT
            </p>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Periode PAT</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">Buat periode penilaian baru, kelola pengaturannya, dan pantau status serta deadline setiap periode.</p>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    <form wire:submit="create" class="card grid gap-4 sm:grid-cols-[8rem_1fr_auto] sm:items-end">
        <div>
            <label class="label" for="tahun">Tahun</label>
            <input id="tahun" type="number" wire:model="tahun" class="input" placeholder="2026">
            @error('tahun') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="nama">Nama periode</label>
            <input id="nama" type="text" wire:model="nama" class="input" placeholder="PAT 2026">
            @error('nama') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn btn-primary">+ Periode</button>
    </form>

    <p class="text-sm text-neutral-600">Kriteria periode terakhir ditampilkan sebagai pilihan awal. Perubahan baru tersimpan setelah tombol Simpan Pengaturan ditekan.</p>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>Tahun</th><th>Nama</th><th>Status</th><th>Deadline</th><th class="text-right">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($periods as $p)
                    <tr wire:key="p-{{ $p->id }}">
                        <td>{{ $p->tahun }}</td>
                        <td>{{ $p->nama }}</td>
                        <td>
                            <span class="badge {{ $p->isOpen() ? 'bg-green-50 text-green-800' : ($p->isDraft() ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                {{ $p->statusLabel() }}
                            </span>
                        </td>
                        <td>{{ $p->deadline?->format('d/m/Y') ?? '-' }}</td>
                        <td>
                            <div class="flex flex-wrap justify-end gap-2">
                                <a class="btn btn-sm size-9 p-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" href="{{ route('hr.periods.show', $p->id) }}"
                                   aria-label="Lihat detail {{ $p->nama }}" title="Detail">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                        <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/>
                                    </svg>
                                </a>
                                @if ($p->isDraft())
                                    <a class="btn btn-sm size-9 p-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota" href="{{ route('hr.periods.edit', $p->id) }}"
                                       aria-label="Edit {{ $p->nama }}" title="Edit">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                            <path d="m15 5 4 4M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </a>
                                @endif
                                @if ($p->isDraft() && $p->deadline && $p->criteria_count > 0)
                                    <button type="button" class="btn btn-primary btn-sm"
                                            wire:click="openPeriod({{ $p->id }})"
                                            wire:loading.attr="disabled" wire:target="openPeriod"
                                            wire:confirm="Buka periode? Daftar penilaian dibekukan dan email dikirim ke Head serta Direksi.">
                                        Buka periode
                                    </button>
                                @endif
                                @if ($p->isOpen())
                                    <button type="button" class="btn btn-sm size-9 p-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                                            wire:click="remind({{ $p->id }})"
                                            wire:loading.attr="disabled" wire:target="remind"
                                            aria-label="Kirim pengingat {{ $p->nama }}" title="Kirim pengingat">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm size-9 p-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                                            wire:click="closePeriod({{ $p->id }})"
                                            wire:loading.attr="disabled" wire:target="closePeriod"
                                            wire:confirm="Tutup periode {{ $p->nama }}? Hanya bisa bila semua penilaian sudah final."
                                            aria-label="Tutup periode {{ $p->nama }}" title="Tutup periode">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                            <path d="M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4m-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm size-9 p-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                                            wire:click="deletePeriod({{ $p->id }})"
                                            wire:loading.attr="disabled" wire:target="deletePeriod"
                                            wire:confirm="Hapus periode {{ $p->nama }}? Seluruh data periode akan ikut terhapus dan tindakan ini tidak dapat dibatalkan."
                                            aria-label="Hapus periode {{ $p->nama }}" title="Hapus periode">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                            <path d="M4 7h16m-10 4v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-neutral-500">Belum ada periode.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
