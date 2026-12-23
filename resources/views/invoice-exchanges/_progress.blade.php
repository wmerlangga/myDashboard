<div class="p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow">
    <div class="mb-2">Status: <strong>{{ $record->getStatusLabelFor($settings['steps'], auth()->user()) }}</strong></div>
    <div class="flex flex-wrap gap-2">
        @foreach($record->visibleSteps($settings['steps'], auth()->user()) as $step => $label)
            @php
                $reached = $record->isStepReached($settings['steps'], $step);
            @endphp
            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium {{ $reached ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' }}">
                <i class="{{ $reached ? 'fa-solid fa-circle-check' : 'fa-regular fa-circle' }}"></i>
                {{ $label }}
            </span>
        @endforeach
    </div>
</div>
