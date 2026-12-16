<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    <title>{{ isset($title) ? $title . ' - ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ mobileMenuOpen: false }" class="flex min-h-svh flex-col bg-slate-100 text-slate-900 antialiased">
    <x-topbar />

    @auth
        @php
            $user = auth()->user();
            $links = match ($user->role) {
                'admin' => [
                    ['dashboard', 'Beranda', 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z'],
                    ['admin.users', 'Manajemen Users', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-7.87a4 4 0 0 1 0 7.75'],
                    ['admin.employees', 'Data Karyawan', 'M3 5h18v14H3zM7 9h4m-4 4h4m5-4h3m-3 4h3m-12 3h12'],
                    ['admin.hrd', 'Absensi & Sanksi', 'M12 16V4m0 0L7 9m5-5 5 5M4 16v4h16v-4'],
                    ['evaluate.index', 'Penilaian Bawahan', 'M9 11l3 3L22 4m-6-1H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-9'],
                    ['hr.periods', 'Periode PAT', 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Z'],
                    ['hr.progress', 'Progres Penilai', 'M4 19V5m0 14h16M8 15v-4m4 4V8m4 7V5'],
                    ['hr.results', 'Hasil PAT', 'M3 3v18h18M8 15v-4m5 4V6m5 9V9'],
                    ['hr.history', 'Histori PAT', 'M3 12a9 9 0 1 0 2.64-6.36L3 8m0-5v5h5m4-1v5l3 2'],
                ],
                'hr' => [
                    ['dashboard', 'Beranda', 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z'],
                    ['hr.periods', 'Periode PAT', 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Z'],
                    ['hr.progress', 'Progres Penilai', 'M4 19V5m0 14h16M8 15v-4m4 4V8m4 7V5'],
                    ['hr.results', 'Hasil PAT', 'M3 3v18h18M8 15v-4m5 4V6m5 9V9'],
                    ['hr.hrd', 'Absensi & Sanksi', 'M12 16V4m0 0L7 9m5-5 5 5M4 16v4h16v-4'],
                    ['hr.history', 'Histori PAT', 'M3 12a9 9 0 1 0 2.64-6.36L3 8m0-5v5h5m4-1v5l3 2'],
                ],
                'direksi' => [
                    ['dashboard', 'Beranda', 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z'],
                    ['direksi.evaluate.index', 'Penilaian Head', 'M9 11l3 3L22 4m-6-1H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0-2-2v-9'],
                ],
                default => [
                    ['dashboard', 'Beranda', 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z'],
                    ['evaluate.index', 'Penilaian Bawahan', 'M9 11l3 3L22 4m-6-1H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-9'],
                ],
            };
        @endphp

        <div class="relative flex min-h-0 flex-1 flex-col lg:flex-row">
            <aside id="primary-navigation" x-ref="primaryNavigation"
                   class="absolute inset-x-0 top-0 z-20 hidden shrink-0 border-b border-slate-200 bg-white shadow-lg lg:static lg:block lg:w-64 lg:border-b-0 lg:border-r lg:shadow-none">
                <p class="px-6 pb-2 pt-4 text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400 lg:pt-7">Menu Utama</p>
                <nav aria-label="Navigasi utama" class="space-y-1 px-3 py-3 lg:py-2">
                    @foreach ($links as [$route, $label, $icon])
                        @php
                            $isActive = request()->routeIs($route, $route . '.*');
                            $routeParameters = $route === 'evaluate.index' && ! $user->isHead()
                                ? ['evaluator' => 0]
                                : [];
                        @endphp
                        @if ($route === 'evaluate.index' && ! $user->isHead() && ! $user->isDirector())
                            @continue
                        @endif
                        <a
                            href="{{ route($route, $routeParameters) }}"
                            @if ($isActive) aria-current="page" @endif
                            class="{{ $isActive ? 'bg-red-50 font-semibold text-toyota' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-950' }} flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition"
                        >
                            <span class="{{ $isActive ? 'bg-toyota text-white shadow-sm shadow-toyota/20' : 'bg-slate-100 text-slate-500' }} flex size-9 shrink-0 items-center justify-center rounded-lg">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-[18px]">
                                    <path d="{{ $icon }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <span class="whitespace-nowrap">{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>
            </aside>

            <main class="min-w-0 flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
                {{ $slot }}
            </main>
        </div>
    @else
        <div class="flex min-h-0 flex-1">
            {{ $slot }}
        </div>
    @endauth

    <footer class="relative z-20 flex min-h-12 shrink-0 flex-col items-start justify-between gap-1 border-t border-toyota/40 bg-toyota/85 px-4 py-2 text-xs text-white backdrop-blur-sm sm:flex-row sm:items-center sm:gap-3 sm:px-10 sm:text-sm">
        <span>&copy; {{ now()->year }} PT Tunas Auto Graha</span>
        <span class="sm:text-right">Syarat dan ketentuan berlaku</span>
    </footer>
</body>
</html>
