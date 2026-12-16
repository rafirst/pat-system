<div class="space-y-6">
    <x-flash :ok="$ok" :err="$err" />

    @php
        $evaluationTotal = $teams->sum('total');
        $submittedTotal = $teams->sum('submitted_count');
        $finalTotal = $teams->sum('final_count');
        $returnedTotal = $teams->sum('returned_count');
        $draftTotal = $teams->sum('draft_count');
        $completedTotal = $submittedTotal + $finalTotal;
        $evaluationTargetTotal = $period?->isOpen() ? max($evaluationTotal, $evaluationTargetCount) : $evaluationTotal;
        $missingEvaluationCount = max(0, $evaluationTargetTotal - $evaluationTotal);
        $notSubmittedTotal = max(0, $evaluationTargetTotal - $completedTotal);
        $needsAttentionTotal = $returnedTotal + $draftTotal + $missingEvaluationCount;
        $progressPercent = $evaluationTargetTotal ? round($completedTotal / $evaluationTargetTotal * 100) : 0;
        $myTeamTargetCount = $myTeam && $period?->isOpen() ? max($employeeCount, $myTeam->total) : ($myTeam->total ?? 0);
        $myTeamMissingCount = max(0, $myTeamTargetCount - ($myTeam->total ?? 0));
        $employeeDataUrl = $user->isAdmin() ? route('admin.employees') : route('hr.history');
        $evaluationIndexUrl = $user->isDirector() ? route('direksi.evaluate.index') : route('evaluate.index');
        $evaluationDataUrl = $user->canManageHr()
            ? ($period ? route('hr.periods.show', $period->id) : route('hr.periods'))
            : $evaluationIndexUrl;
        $metrics = $user->canManageHr()
            ? [
                [
                    'label' => 'Total Karyawan',
                    'value' => number_format($employeeCount, 0, ',', '.'),
                    'note' => 'Karyawan aktif',
                    'url' => $employeeDataUrl,
                    'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-7.87a4 4 0 0 1 0 7.75',
                    'iconBg' => 'bg-blue-50',
                    'iconColor' => 'text-blue-600',
                ],
                [
                    'label' => 'Sudah Dinilai',
                    'value' => number_format($completedTotal, 0, ',', '.'),
                    'note' => $evaluationTotal ? 'Dikirim atau final' : 'Belum ada penilaian',
                    'url' => $evaluationDataUrl,
                    'icon' => 'm5 12 4 4L19 6',
                    'iconBg' => 'bg-emerald-50',
                    'iconColor' => 'text-emerald-600',
                ],
                [
                    'label' => 'Menunggu Review',
                    'value' => number_format($submittedTotal, 0, ',', '.'),
                    'note' => 'Menunggu tindak lanjut HR',
                    'url' => $evaluationDataUrl,
                    'icon' => 'M8 3h8l4 4v14H4V3h4Zm4 5v5m0 4h.01',
                    'iconBg' => 'bg-amber-50',
                    'iconColor' => 'text-amber-600',
                ],
                [
                    'label' => 'Perlu Tindak Lanjut',
                    'value' => number_format($needsAttentionTotal, 0, ',', '.'),
                    'note' => 'Draft, revisi, atau belum terdaftar',
                    'url' => $evaluationDataUrl,
                    'icon' => 'M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                    'iconBg' => 'bg-red-50',
                    'iconColor' => 'text-toyota',
                ],
            ]
            : [
                [
                    'label' => $user->isDirector() ? 'Total Head yang Dinilai' : 'Total Bawahan',
                    'value' => number_format($employeeCount, 0, ',', '.'),
                    'note' => $user->isDirector() ? 'Head dan karyawan yang dinilai Direksi' : 'Bawahan aktif',
                    'url' => $evaluationDataUrl,
                    'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-7.87a4 4 0 0 1 0 7.75',
                    'iconBg' => 'bg-blue-50',
                    'iconColor' => 'text-blue-600',
                ],
                [
                    'label' => 'Sudah Dinilai',
                    'value' => number_format($completedTotal, 0, ',', '.'),
                    'note' => 'Sudah dikirim atau final',
                    'url' => $evaluationDataUrl,
                    'icon' => 'm5 12 4 4L19 6',
                    'iconBg' => 'bg-emerald-50',
                    'iconColor' => 'text-emerald-600',
                ],
                [
                    'label' => 'Belum Dikirim',
                    'value' => number_format($draftTotal + $myTeamMissingCount, 0, ',', '.'),
                    'note' => 'Draft atau belum terdaftar',
                    'url' => $evaluationDataUrl,
                    'icon' => 'M8 3h8l4 4v14H4V3h4Zm4 5v5m0 4h.01',
                    'iconBg' => 'bg-amber-50',
                    'iconColor' => 'text-amber-600',
                ],
                [
                    'label' => 'Dikembalikan',
                    'value' => number_format($returnedTotal, 0, ',', '.'),
                    'note' => 'Perlu diperbaiki',
                    'url' => $evaluationDataUrl,
                    'icon' => 'M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                    'iconBg' => 'bg-red-50',
                    'iconColor' => 'text-toyota',
                ],
            ];
    @endphp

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
        <div class="relative flex flex-col gap-6 p-5 sm:flex-row sm:items-start sm:justify-between sm:px-7 sm:py-8">
            <div class="min-w-0">
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-toyota">
                    <span aria-hidden="true" class="size-1.5 rounded-full bg-toyota"></span>
                    Selamat datang{{ $user->isDirector() ? ' Pak' : '' }}
                </p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $user->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau progres penilaian kinerja dan informasi periode PAT.</p>
            </div>

            <div class="flex min-w-0 flex-col gap-4 sm:mt-6 sm:flex-row sm:items-center sm:justify-end">
                <div class="flex min-w-0 items-center gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Periode PAT</p>
                        @if ($period)
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate text-lg font-bold text-slate-900 sm:text-xl">{{ $period->nama }}</h2>
                                <span class="badge {{ $period->isOpen() ? 'bg-emerald-100 text-emerald-800' : ($period->isDraft() ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $period->statusLabel() }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate-600">
                                @if ($period->deadline)
                                    Batas pengisian {{ $period->deadline->format('d/m/Y') }}
                                @else
                                    Periode evaluasi karyawan
                                @endif
                            </p>
                        @else
                            <h2 class="text-lg font-bold text-slate-900 sm:text-xl">Belum ada periode PAT</h2>
                            <p class="mt-1 text-sm text-slate-600">Buat periode untuk memulai evaluasi karyawan.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section aria-label="Ringkasan periode" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($metrics as $metric)
            <a href="{{ $metric['url'] }}" wire:key="dashboard-metric-{{ $loop->index }}" class="group relative isolate overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota sm:p-5">
                <div aria-hidden="true" class="pointer-events-none absolute -bottom-9 -right-7 size-28 rotate-45 rounded-3xl bg-gradient-to-br from-slate-50 to-slate-100/70"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-500 transition group-hover:text-toyota">{{ $metric['label'] }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metric['value'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $metric['note'] }}</p>
                    </div>
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full {{ $metric['iconBg'] }} {{ $metric['iconColor'] }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                            <path d="{{ $metric['icon'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>
            </a>
        @endforeach
    </section>

    @if ($user->canManageHr() && $period && $period->isOpen())
        <div class="flex justify-end">
            <button type="button" wire:click="remind" wire:loading.attr="disabled" class="btn btn-primary rounded-lg px-4">
                Kirim pengingat sekarang
            </button>
        </div>
    @endif

    @if ($user->isHead() || $user->isDirector())
        @if ($headWithoutEmployee)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Akun Anda belum ditautkan ke data karyawan. Hubungi Administrator.
            </div>
        @elseif ($myTeam)
            @php
                $teamDone = $myTeam->submitted_count + $myTeam->final_count;
                $teamProgress = $myTeamTargetCount ? round($teamDone / $myTeamTargetCount * 100) : 0;
                $teamNotSubmitted = max(0, $myTeamTargetCount - $teamDone);
            @endphp
            <section aria-label="{{ $user->isDirector() ? 'Progres penilaian Head' : 'Progres penilaian bawahan' }}" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <header class="flex flex-col gap-2 bg-toyota px-5 py-3 text-white sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="font-semibold">{{ $user->isDirector() ? 'Progres Penilaian Head' : 'Progres Penilaian Bawahan' }}</h2>
                    <span class="text-sm font-semibold">Periode {{ $period?->nama ?? 'PAT' }}</span>
                </header>
                <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:gap-8 sm:p-6">
                    <div class="flex shrink-0 items-center justify-center">
                        <div
                            class="flex size-36 items-center justify-center rounded-full p-3"
                            style="background: conic-gradient(#16a34a {{ $teamProgress }}%, #e2e8f0 {{ $teamProgress }}%);"
                            role="img"
                            aria-label="Progres penilaian {{ $user->isDirector() ? 'Head' : 'bawahan' }} {{ $teamProgress }} persen"
                        >
                            <div class="flex size-full flex-col items-center justify-center rounded-full bg-white text-center">
                                <span class="text-3xl font-bold text-slate-900">{{ $teamProgress }}%</span>
                                <span class="text-xs text-slate-500">Progres pengiriman</span>
                            </div>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1 space-y-4">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <span class="flex items-center gap-2 text-sm text-slate-600"><span class="size-2.5 rounded-full bg-emerald-500"></span>Sudah Dikirim/Final</span>
                            <span class="font-bold text-slate-900">{{ number_format($teamDone, 0, ',', '.') }} dari {{ number_format($myTeamTargetCount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex items-center gap-2 text-sm text-slate-600"><span class="size-2.5 rounded-full bg-slate-300"></span>Belum Dikirim</span>
                            <span class="font-bold text-slate-900">{{ number_format($teamNotSubmitted, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-800">{{ $user->isDirector() ? 'Penilaian Head' : 'Penilaian Bawahan' }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ number_format($myTeam->submitted_count, 0, ',', '.') }} menunggu finalisasi HR; {{ number_format($myTeam->returned_count, 0, ',', '.') }} dikembalikan untuk diperbaiki.</p>
                            </div>
                            @if ($period && $period->isOpen() && ($myTeam->draft_count > 0 || $myTeam->returned_count > 0 || $myTeamMissingCount > 0))
                                <a href="{{ $evaluationIndexUrl }}" class="btn btn-primary rounded-lg px-4">Lanjutkan <span aria-hidden="true">›</span></a>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @elseif ($period && $period->isOpen())
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-6 text-sm text-slate-600 shadow-sm">
                {{ $user->isDirector() ? 'Tidak ada Head atau karyawan yang perlu dinilai oleh Direksi.' : 'Anda tidak memiliki bawahan yang perlu dinilai pada periode ini.' }}
            </div>
        @endif
    @endif

    @if ($user->canManageHr())
        @if ($teams->isNotEmpty())
            <section class="grid gap-5 xl:grid-cols-[minmax(19rem,0.8fr)_minmax(0,1.2fr)]">
                <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <header class="flex items-center justify-between gap-3 bg-toyota px-5 py-3 text-white">
                        <div>
                            <h2 class="font-semibold">Progres Penilaian</h2>
                            <p class="mt-0.5 text-xs text-white/80">{{ $period?->nama ?? 'Periode PAT' }}</p>
                        </div>
                        <a href="{{ route('hr.results') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-white underline-offset-2 hover:underline">
                            Lihat hasil <span aria-hidden="true">›</span>
                        </a>
                    </header>
                    <div class="flex flex-col items-center gap-5 p-5 sm:flex-row sm:p-6">
                        <div
                            class="flex size-40 shrink-0 items-center justify-center rounded-full p-3"
                            style="background: conic-gradient(#16a34a {{ $progressPercent }}%, #e2e8f0 {{ $progressPercent }}%);"
                            role="img"
                            aria-label="Progres penilaian {{ $progressPercent }} persen"
                        >
                            <div class="flex size-full flex-col items-center justify-center rounded-full bg-white text-center">
                                <span class="text-3xl font-bold text-slate-900">{{ $progressPercent }}%</span>
                                <span class="text-xs text-slate-500">Progres pengiriman</span>
                            </div>
                        </div>
                        <div class="w-full space-y-4">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3 text-sm">
                                <span class="flex items-center gap-2 text-slate-600"><span class="size-2.5 rounded-full bg-emerald-500"></span>Sudah Dikirim/Final</span>
                                <span class="font-bold text-slate-900">{{ number_format($completedTotal, 0, ',', '.') }} dari {{ number_format($evaluationTargetTotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="flex items-center gap-2 text-slate-600"><span class="size-2.5 rounded-full bg-slate-300"></span>Belum Dikirim</span>
                                <span class="font-bold text-slate-900">{{ number_format($notSubmittedTotal, 0, ',', '.') }}</span>
                            </div>
                            <p class="text-xs text-slate-500">Periode hanya dapat ditutup setelah semua penilaian berstatus Final.</p>
                        </div>
                    </div>
                </article>

                <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4">
                        <h2 class="text-lg font-bold text-slate-900">Ringkasan Status</h2>
                        <p class="mt-1 text-sm text-slate-500">Status penilaian pada {{ $period?->nama ?? 'periode ini' }}.</p>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <div class="flex items-center gap-3 py-3">
                            <span class="relative flex w-4 justify-center"><span class="absolute h-full w-px bg-slate-200"></span><span class="relative size-2.5 rounded-full bg-amber-500 ring-4 ring-white"></span></span>
                            <span class="flex-1 text-sm text-slate-700">Menunggu review</span>
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">{{ number_format($submittedTotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center gap-3 py-3">
                            <span class="relative flex w-4 justify-center"><span class="absolute h-full w-px bg-slate-200"></span><span class="relative size-2.5 rounded-full bg-emerald-500 ring-4 ring-white"></span></span>
                            <span class="flex-1 text-sm text-slate-700">Final</span>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ number_format($finalTotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center gap-3 py-3">
                            <span class="relative flex w-4 justify-center"><span class="absolute h-full w-px bg-slate-200"></span><span class="relative size-2.5 rounded-full bg-red-500 ring-4 ring-white"></span></span>
                            <span class="flex-1 text-sm text-slate-700">Dikembalikan untuk revisi</span>
                            <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">{{ number_format($returnedTotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center gap-3 py-3">
                            <span class="relative flex w-4 justify-center"><span class="relative size-2.5 rounded-full bg-slate-400 ring-4 ring-white"></span></span>
                            <span class="flex-1 text-sm text-slate-700">Belum dikirim</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ number_format($draftTotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </article>
            </section>
        @else
            <section class="rounded-2xl border border-slate-200 bg-white px-5 py-6 text-sm text-slate-600 shadow-sm">
                Belum ada ringkasan penilaian untuk ditampilkan pada periode ini.
            </section>
        @endif
    @endif

    @if ($user->canManageHr() && $teams->isNotEmpty())
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-slate-900">Progres per Penilai</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $finalTotal }} dari {{ $evaluationTargetTotal }} target penilaian sudah final.</p>
            </div>
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Penilai</th>
                            <th class="text-right">Bawahan</th>
                            <th class="text-right">Belum</th>
                            <th class="text-right">Dikembalikan</th>
                            <th class="text-right">Dikirim</th>
                            <th class="text-right">Final</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teamRows as $team)
                            <tr>
                                <td>{{ $team->evaluator_employee_id ? ($names[$team->evaluator_employee_id] ?? '-') : 'Direksi' }}</td>
                                <td class="text-right">{{ $team->total }}</td>
                                <td class="text-right">{{ $team->draft_count }}</td>
                                <td class="text-right">{{ $team->returned_count }}</td>
                                <td class="text-right">{{ $team->submitted_count }}</td>
                                <td class="text-right">{{ $team->final_count }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <a class="btn btn-sm" href="{{ route('hr.review', [$period->id, $team->evaluator_employee_id ?? 0]) }}">Tinjau</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $teamRows->links('pagination.compact', ['itemLabel' => 'penilai']) }}
        </section>
    @endif
</div>
