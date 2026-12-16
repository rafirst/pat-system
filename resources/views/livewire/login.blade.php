<div class="relative isolate flex min-h-0 flex-1 flex-col overflow-hidden bg-white">
    <div class="absolute inset-0 z-0 overflow-hidden">
        <img
            src="{{ asset('assets/images/tag-perintis-ai.png') }}"
            alt=""
            class="absolute inset-0 h-full w-full object-cover object-[48%_center]"
        >
        <div class="absolute inset-0 bg-gradient-to-b from-transparent via-white/10 to-white lg:hidden"></div>
        <div class="absolute inset-0 hidden lg:block" style="background: linear-gradient(90deg, transparent 0%, rgba(255,255,255,0.02) 43%, rgba(255,255,255,0.55) 62%, #fff 82%);"></div>
    </div>

    <svg aria-hidden="true" viewBox="0 0 1365 768" preserveAspectRatio="none" class="pointer-events-none absolute inset-0 z-[2] hidden h-full w-full lg:block">
        <polygon points="960,0 1078,0 923,194 805,194" fill="#d9dde5"/>
        <polygon points="1080,0 1130,0 975,194 925,194" fill="#ffffff"/>
        <polygon points="1132,0 1258,0 1103,194 977,194" fill="#eb0a1e"/>
        <polygon points="0,535 286,768 0,768" fill="#eb0a1e"/>
        <polygon points="0,522 24,542 0,562" fill="#ffffff"/>
        <polygon points="1365,575 1365,768 1172,768" fill="#eb0a1e"/>
        <polygon points="1365,650 1365,674 1270,768 1246,768" fill="#ffffff"/>
        <polygon points="1365,688 1365,710 1307,768 1285,768" fill="#eb0a1e"/>
    </svg>

    <main class="relative z-10 flex min-h-0 flex-1 flex-col">
    <section class="relative z-10 flex min-h-[12rem] shrink-0 items-end overflow-hidden px-6 pb-5 pt-6 sm:px-10 lg:absolute lg:inset-x-0 lg:top-0 lg:h-full lg:min-h-0 lg:items-start lg:px-20 lg:pt-[12svh] lg:pb-12">
        <div class="max-w-xl pb-1 lg:pb-0">
            <p class="text-xs font-bold uppercase tracking-[0.28em] text-toyota sm:text-sm lg:text-lg lg:tracking-[0.2em]">PT Tunas Auto Graha</p>
            <h2 class="mt-2 text-4xl font-bold leading-[1.05] tracking-tight text-slate-950 drop-shadow-sm sm:text-5xl lg:text-6xl">
                <span class="text-toyota">Performance</span><br>
                Evaluation System
            </h2>
            <p class="mt-4 hidden max-w-md border-l-4 border-toyota pl-5 text-lg font-medium italic leading-relaxed text-slate-800 sm:block lg:text-xl">
                Membangun Kinerja,<br>Membangun Potensi.
            </p>
        </div>
    </section>

    <section class="relative z-10 flex flex-1 items-start justify-center px-5 pb-4 sm:px-8 sm:pb-5 lg:items-center lg:justify-end lg:px-[4.8vw] lg:py-5">
        <form wire:submit="login" class="w-full max-w-md space-y-4 rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-[0_20px_64px_-24px_rgba(15,23,42,0.25)] backdrop-blur sm:p-7 lg:max-w-lg lg:space-y-5 lg:p-9">
            <div class="space-y-1.5 text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-toyota">Internal Sistem</p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Selamat Datang</h1>
                <p class="text-sm leading-relaxed text-slate-500 sm:text-base">Masuk untuk mengakses sistem penilaian kinerja karyawan.</p>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700" for="username">Username</label>
                    <div class="relative">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-400">
                            <path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <input
                            id="username"
                            type="text"
                            wire:model="username"
                            autocomplete="username"
                            autofocus
                            placeholder="Masukkan username"
                            aria-describedby="username-error"
                            @class([
                                'w-full rounded-xl border bg-slate-50 py-3 pl-12 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-toyota focus:bg-white focus:ring-4 focus:ring-toyota/10',
                                'border-red-400' => $errors->has('username'),
                                'border-slate-200' => ! $errors->has('username'),
                            ])
                        >
                    </div>
                    @error('username') <p id="username-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700" for="password">Password</label>
                    <div class="relative">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-400">
                            <rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                        <input
                            id="password"
                            type="password"
                            wire:model="password"
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            aria-describedby="password-error"
                            @class([
                                'w-full rounded-xl border bg-slate-50 py-3 pl-12 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-toyota focus:bg-white focus:ring-4 focus:ring-toyota/10',
                                'border-red-400' => $errors->has('password'),
                                'border-slate-200' => ! $errors->has('password'),
                            ])
                        >
                    </div>
                    @error('password') <p id="password-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-toyota px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-toyota/20 transition hover:bg-toyota-dark focus:outline-none focus:ring-4 focus:ring-toyota/20 disabled:cursor-not-allowed disabled:opacity-60" wire:loading.attr="disabled">
                <svg wire:loading.remove wire:target="login" aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                    <path d="M10 17l5-5-5-5m5 5H3m9-9h5a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <svg wire:loading wire:target="login" aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 animate-spin">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25"/>
                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                </svg>
                <span wire:loading.remove wire:target="login">Masuk</span>
                <span wire:loading wire:target="login">Memproses...</span>
            </button>

        </form>
    </section>
    </main>

</div>
