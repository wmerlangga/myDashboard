@if(isset($breadcrumbs) && $breadcrumbs->isNotEmpty())
    <nav class="flex mb-4" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-2 text-sm">
            <li class="inline-flex items-center">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center text-gray-500 hover:text-primary-700 dark:text-gray-400 dark:hover:text-primary-400">
                    <i class="fa-solid fa-house w-4 text-center"></i>
                </a>
            </li>
            @foreach($breadcrumbs as $index => $crumb)
                <li>
                    <div class="flex items-center">
                        <i class="fa-solid fa-chevron-right text-gray-400 text-xs mx-1"></i>
                        @if($index === $breadcrumbs->count() - 1)
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $crumb->name }}</span>
                        @elseif($crumb->route_name && \Illuminate\Support\Facades\Route::has($crumb->route_name))
                            <a href="{{ route($crumb->route_name) }}" class="text-sm font-medium text-gray-500 hover:text-primary-700 dark:text-gray-400 dark:hover:text-white">{{ $crumb->name }}</a>
                        @else
                            <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $crumb->name }}</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </nav>
@endif
