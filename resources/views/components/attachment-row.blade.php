@props(['label', 'name', 'url'])
<div class="flex flex-wrap items-center gap-2 md:col-span-2">
    <span class="w-40 text-gray-500">{{ $label }} :</span>
    <div class="flex flex-1 items-center gap-3 min-w-0 max-w-xl px-3 py-2 border border-gray-200 rounded-lg dark:border-gray-600">
        <i class="fa-solid fa-file-pdf text-2xl text-red-600"></i>
        <div class="flex-1 min-w-0">
            <div class="truncate font-semibold">{{ $name }}</div>
            <div class="text-xs text-gray-500">Tersimpan</div>
        </div>
        <button type="button" onclick="window.open('{{ $url }}', '_blank')" title="Lihat file" aria-label="Lihat {{ $label }}"
            class="px-3 py-1.5 border border-gray-300 rounded text-blue-600 hover:bg-blue-50 dark:border-gray-600 dark:text-blue-400 dark:hover:bg-gray-700">
            <i class="fa-solid fa-eye"></i>
        </button>
    </div>
</div>
