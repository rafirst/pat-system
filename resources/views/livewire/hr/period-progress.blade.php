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
        <div class="relative flex flex-col gap-5 p-5 sm:flex-row sm:items-start sm:justify-between sm:px-7 sm:py-8">
            <div class="min-w-0">
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                    Pemantauan Penilaian
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Progres per penilai</h1>
                @if ($period)
                    <p class="mt-1 text-sm text-slate-600">{{ $period->nama }} &middot; Status: {{ $period->statusLabel() }}</p>
                @endif
                <p class="mt-2 max-w-2xl text-sm text-slate-600">Pantau progres penilaian, tinjau hasil kerja penilai, dan kelola perpanjangan deadline.</p>
            </div>
        </div>
    </section>

    <x-flash :ok="$ok" :err="$err" />

    <div class="card w-full">
        <label class="label" for="periodId">Periode PAT</label>
        <select id="periodId" wire:model.live="periodId" class="input">
            @forelse ($periods as $availablePeriod)
                <option value="{{ $availablePeriod->id }}">{{ $availablePeriod->nama }}</option>
            @empty
                <option value="">Belum ada periode</option>
            @endforelse
        </select>
    </div>

    @if (! $period)
        <p class="card text-sm text-neutral-600">Belum ada periode PAT.</p>
    @elseif ($period->isDraft())
        <p class="card text-sm text-neutral-600">Progres penilai tersedia setelah periode dibuka.</p>
    @else
        @error('date')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        @if ($period->isOpen())
            <p class="text-sm text-neutral-600">Ubah tanggal untuk menyimpan perpanjangan; kosongkan tanggal untuk menghapusnya.</p>
        @endif

        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Penilai</th><th class="text-right">Bawahan</th><th class="text-right">Belum</th>
                        <th class="text-right">Dikembalikan</th><th class="text-right">Dikirim</th><th class="text-right">Final</th>
                        <th>Perpanjang deadline</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teams as $team)
                        @php $evaluatorId = $team->evaluator_employee_id; @endphp
                        <tr wire:key="team-{{ $evaluatorId ?? 'direksi' }}">
                            <td>{{ $evaluatorId ? ($names[$evaluatorId] ?? '-') : 'Direksi' }}</td>
                            <td class="text-right">{{ $team->total }}</td>
                            <td class="text-right">{{ $team->draft_count }}</td>
                            <td class="text-right">{{ $team->returned_count }}</td>
                            <td class="text-right">{{ $team->submitted_count }}</td>
                            <td class="text-right">{{ $team->final_count }}</td>
                            <td>
                                @if ($evaluatorId && $period->isOpen())
                                    <input type="date" class="input w-40" value="{{ $extensions->get($evaluatorId)?->deadline?->format('Y-m-d') }}"
                                           wire:change="setExtension({{ $evaluatorId }}, $event.target.value)" aria-label="Perpanjang deadline">
                                @else
                                    -
                                @endif
                            </td>
                            <td class="space-x-1 whitespace-nowrap text-right">
                                <a class="btn btn-sm" href="{{ route('hr.review', [$period->id, $evaluatorId ?? 0]) }}">Tinjau</a>
                                @if ($period->isOpen() && $evaluatorId)
                                    <a class="btn btn-sm" href="{{ route('evaluate.index', $evaluatorId) }}">Isi atas nama</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-neutral-500">Belum ada data progres penilai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $teams->links('pagination.compact', ['itemLabel' => 'penilai']) }}
    @endif
</div>
