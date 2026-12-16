<header class="relative z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur-sm sm:px-8">
    <svg aria-hidden="true" viewBox="0 0 1365 64" preserveAspectRatio="none" class="pointer-events-none absolute inset-0 z-0 hidden h-full w-full lg:block">
        <polygon points="1020,0 1138,0 1078,64 960,64" fill="#d9dde5"/>
        <polygon points="1140,0 1190,0 1130,64 1080,64" fill="#ffffff"/>
        <polygon points="1192,0 1318,0 1258,64 1132,64" fill="#eb0a1e"/>
    </svg>

    @auth
        <button
            type="button"
            class="relative z-10 inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota lg:hidden"
            @click="mobileMenuOpen = !mobileMenuOpen; $refs.primaryNavigation.classList.toggle('hidden', !mobileMenuOpen)"
            :aria-expanded="mobileMenuOpen"
            :aria-label="mobileMenuOpen ? 'Tutup navigasi utama' : 'Buka navigasi utama'"
            aria-controls="primary-navigation"
        >
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </button>
    @endauth

    <a
        href="{{ auth()->check() ? route('dashboard') : route('login') }}"
        class="relative z-10 flex shrink-0 items-center"
        aria-label="PT Tunas Auto Graha"
    >
        <img src="{{ asset('assets/images/Logo-TAG.png') }}" alt="Tunas Auto Graha" class="h-10 w-auto sm:h-11">
    </a>

    <div class="relative z-10 ml-auto flex min-w-0 items-center gap-3 sm:gap-5">
        @guest
            <div class="flex min-w-0 items-center gap-2 text-right text-[11px] font-semibold text-slate-900 sm:gap-3 sm:text-sm">
                <span class="h-5 w-0.5 shrink-0 bg-toyota"></span>
                <span class="truncate">Performance Evaluation System</span>
            </div>
        @endguest

        @auth
            <span class="hidden h-8 w-px bg-slate-300 sm:block"></span>
            <details class="relative">
                <summary
                    aria-label="Menu profil {{ auth()->user()->name }}"
                    class="relative z-10 flex cursor-pointer list-none items-center gap-2 rounded-xl p-1.5 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota"
                >
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-600">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="hidden min-w-0 text-right sm:block">
                        <span class="block max-w-36 truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ auth()->user()->role }}</span>
                    </span>
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="size-4 shrink-0 text-slate-500">
                        <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </summary>
                <div class="absolute right-0 top-full z-50 mt-2 w-52 rounded-xl border border-slate-200 bg-white p-2 shadow-lg shadow-slate-900/10">
                    <div class="border-b border-slate-100 px-3 py-2 sm:hidden">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ auth()->user()->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm font-semibold text-slate-700 transition hover:bg-red-50 hover:text-toyota">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                                <path d="M10 17l5-5-5-5m5 5H3m9-9h5a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </details>
        @endauth
    </div>
</header>
