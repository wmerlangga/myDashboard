@php
    $current = old($name, $supplier->{$name});
    if (is_bool($current)) {
        $current = (int) $current;
    }
@endphp
<div>
    <span class="block mb-1.5 text-sm font-medium text-gray-900 dark:text-white">{{ $title }} @if(!empty($required)) <x-required /> @endif</span>
    <div class="flex flex-wrap gap-x-5 gap-y-2">
        @foreach($options as $value => $text)
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                <input type="radio" name="{{ $name }}" value="{{ $value }}"
                       {{ (string) $current === (string) $value ? 'checked' : '' }}
                       class="text-primary-500 border-gray-300 focus:ring-primary-500">
                {{ $text }}
            </label>
        @endforeach
    </div>
</div>
