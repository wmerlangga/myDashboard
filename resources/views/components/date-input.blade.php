@props(['name', 'value' => null, 'locked' => false])
@php
    $isDisplayFormat = is_string($value) && preg_match('#^\d{2}/\d{2}/\d{4}$#', $value);
    $display = $value && ! $isDisplayFormat ? \Carbon\Carbon::parse($value)->format('d/m/Y') : $value;
@endphp
<div class="relative">
    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
        <i class="fa-solid fa-calendar-days text-gray-400"></i>
    </div>
    <input type="text" name="{{ $name }}" value="{{ $display }}" autocomplete="off" placeholder="dd/mm/yyyy"
        @if($locked) readonly @else datepicker datepicker-format="dd/mm/yyyy" @endif
        {{ $attributes->merge(['class' => 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full pl-10 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white']) }}>
</div>
