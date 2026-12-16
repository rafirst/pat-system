@if ($paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $firstPageNumber = min($currentPage, max(1, $lastPage - 1));
        $lastVisiblePage = min($firstPageNumber + 1, $lastPage);
    @endphp

    <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500">
            Menampilkan {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $itemLabel ?? 'karyawan' }}
        </p>
        <nav class="flex items-center gap-1 rounded-xl border border-slate-200 p-1.5" aria-label="Navigasi halaman {{ $itemLabel ?? 'karyawan' }}">
            <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($paginator->onFirstPage())
                    aria-label="Halaman sebelumnya"
                    class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota disabled:cursor-not-allowed disabled:text-slate-300 disabled:hover:border-slate-200 disabled:hover:text-slate-300">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                    <path d="m14.5 18-6-6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            @for ($pageNumber = $firstPageNumber; $pageNumber <= $lastVisiblePage; $pageNumber++)
                <button type="button" wire:click="setPage({{ $pageNumber }})" wire:loading.attr="disabled"
                        aria-label="Halaman {{ $pageNumber }}"
                        @if ($pageNumber === $currentPage) aria-current="page" @endif
                        class="inline-flex size-9 items-center justify-center rounded-lg border font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-toyota {{ $pageNumber === $currentPage ? 'border-toyota bg-toyota text-white' : 'border-transparent bg-white text-slate-600 hover:border-slate-200 hover:text-toyota' }}">
                    {{ $pageNumber }}
                </button>
            @endfor
            <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled($currentPage === $lastPage)
                    aria-label="Halaman berikutnya"
                    class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-toyota hover:text-toyota disabled:cursor-not-allowed disabled:text-slate-300 disabled:hover:border-slate-200 disabled:hover:text-slate-300">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4">
                    <path d="m9.5 18 6-6-6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </nav>
    </div>
@endif
