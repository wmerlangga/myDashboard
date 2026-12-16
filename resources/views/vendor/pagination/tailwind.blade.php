{{-- Override default Laravel Tailwind pagination view.
     File ini otomatis kepake tiap kali manggil {{ $paginator->links() }}
     di mana pun (gak perlu ubah controller/view lain satu-satu). --}}
    {{-- path resources/view/vendor/pagination --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex justify-between flex-1 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-gray-500 bg-white dark:bg-gray-700 dark:text-gray-400 border border-gray-300 dark:border-gray-600 cursor-default rounded-md leading-5">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md leading-5 hover:bg-gray-50 dark:hover:bg-gray-600">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="relative inline-flex items-center px-4 py-2 ml-3 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md leading-5 hover:bg-gray-50 dark:hover:bg-gray-600">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="relative inline-flex items-center px-4 py-2 ml-3 text-sm font-medium text-gray-500 bg-white dark:bg-gray-700 dark:text-gray-400 border border-gray-300 dark:border-gray-600 cursor-default rounded-md leading-5">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        <div class="hidden sm:block">
            <p class="text-sm text-gray-700 dark:text-gray-400 leading-5">
                Showing
                @if ($paginator->firstItem())
                    <span class="font-medium">{{ $paginator->firstItem() }}</span>
                    to
                    <span class="font-medium">{{ $paginator->lastItem() }}</span>
                @else
                    {{ $paginator->count() }}
                @endif
                of
                <span class="font-medium">{{ $paginator->total() }}</span>
                results
            </p>
        </div>

        <div class="flex items-center gap-3">
            {{-- Lompat ke halaman: ketik nomor halaman, langsung Enter atau klik Go.
                 Berguna kalau total halamannya banyak (mis. 50 halaman), gak perlu
                 klik "Next" berkali-kali buat nyampe ke halaman jauh. --}}
            <form method="GET" class="hidden md:flex items-center gap-1.5">
                @foreach(request()->except('page') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="jump-to-page-{{ $paginator->getPageName() }}" class="text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">Ke hal.</label>
                <input type="number" min="1" max="{{ $paginator->lastPage() }}" name="{{ $paginator->getPageName() }}"
                       id="jump-to-page-{{ $paginator->getPageName() }}"
                       value="{{ $paginator->currentPage() }}"
                       class="w-16 bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-white text-sm rounded-md p-1.5 text-center">
                <span class="text-sm text-gray-500 dark:text-gray-400">/ {{ $paginator->lastPage() }}</span>
                <button type="submit" class="text-sm font-medium text-primary-700 dark:text-primary-400 hover:underline px-1">Go</button>
            </form>

            <span class="relative z-0 inline-flex shadow-sm rounded-md">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                        <span class="relative inline-flex items-center px-2 py-2 text-sm font-medium text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-l-md leading-5" aria-hidden="true">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="relative inline-flex items-center px-2 py-2 text-sm font-medium text-gray-500 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-l-md leading-5 hover:bg-gray-50 dark:hover:bg-gray-600" aria-label="{{ __('pagination.previous') }}">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <span aria-disabled="true">
                            <span class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 cursor-default leading-5">{{ $element }}</span>
                        </span>
                    @endif

                    {{-- Array Of Links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page">
                                    <span class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-on-primary bg-primary-500 border border-primary-500 cursor-default leading-5">{{ $page }}</span>
                                </span>
                            @else
                                <a href="{{ $url }}" class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 leading-5 hover:bg-gray-50 dark:hover:bg-gray-600" aria-label="Go to page {{ $page }}">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="relative inline-flex items-center px-2 py-2 -ml-px text-sm font-medium text-gray-500 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-r-md leading-5 hover:bg-gray-50 dark:hover:bg-gray-600" aria-label="{{ __('pagination.next') }}">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                        <span class="relative inline-flex items-center px-2 py-2 text-sm font-medium text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-r-md leading-5" aria-hidden="true">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </span>
                    </span>
                @endif
            </span>
        </div>
    </nav>
@endif
