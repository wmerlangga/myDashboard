@if ($paginator->hasPages())
    @php
        $item = 'inline-flex items-center justify-center min-w-[36px] h-9 px-3 text-sm border border-gray-300 dark:border-gray-600';
        $link = $item.' bg-white text-gray-700 hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700';
        $muted = $item.' bg-white text-gray-400 cursor-default dark:bg-gray-800 dark:text-gray-600';
        $active = $item.' bg-primary-500 text-on-primary font-semibold';
    @endphp
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Menampilkan <span class="font-medium text-gray-900 dark:text-white">{{ $paginator->firstItem() }}</span>
            - <span class="font-medium text-gray-900 dark:text-white">{{ $paginator->lastItem() }}</span>
            dari <span class="font-medium text-gray-900 dark:text-white">{{ $paginator->total() }}</span> data
        </p>

        <div class="inline-flex -space-x-px">
            @if ($paginator->onFirstPage())
                <span class="{{ $muted }} rounded-l-lg">&lsaquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }} rounded-l-lg" aria-label="Sebelumnya">&lsaquo;</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $muted }}">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="{{ $active }}">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ $link }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }} rounded-r-lg" aria-label="Berikutnya">&rsaquo;</a>
            @else
                <span class="{{ $muted }} rounded-r-lg">&rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
