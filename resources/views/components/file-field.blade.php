@props(['name', 'url' => null, 'fileName' => '', 'required' => false])
@if(! $url)
    <x-file-dropzone :name="$name" :required="$required" />
@else
    <div data-file-field>
        <div data-current class="flex items-center gap-3 px-3 py-2 border border-gray-200 rounded-lg dark:border-gray-600">
            <i class="fa-solid fa-file-pdf text-2xl text-red-600"></i>
            <div class="flex-1 min-w-0">
                <div class="truncate font-semibold">{{ $fileName }}</div>
                <div class="text-xs text-gray-500">Tersimpan</div>
            </div>
            <button type="button" title="Lihat" onclick="window.open('{{ $url }}', '_blank')" class="px-2.5 py-1 border rounded text-blue-600 border-blue-300"><i class="fa-solid fa-eye"></i></button>
            <button type="button" title="Ganti" onclick="const f = this.closest('[data-file-field]'); f.querySelector('[data-current]').classList.add('hidden'); f.querySelector('[data-new]').classList.remove('hidden'); f.querySelector('input[type=file]').click();" class="px-2.5 py-1 border rounded text-gray-600 border-gray-300 dark:text-gray-300"><i class="fa-solid fa-rotate"></i></button>
            <button type="button" title="Hapus" onclick="const f = this.closest('[data-file-field]'); f.querySelector('[data-current]').classList.add('hidden'); f.querySelector('[data-new]').classList.remove('hidden'); f.querySelector('input[type=file]').required = true;" class="px-2.5 py-1 border rounded text-red-600 border-red-300"><i class="fa-solid fa-trash"></i></button>
        </div>
        <div data-new class="hidden">
            <x-file-dropzone :name="$name" />
            <button type="button" onclick="const f = this.closest('[data-file-field]'); const i = f.querySelector('input[type=file]'); i.value = ''; i.required = false; i.dispatchEvent(new Event('change', { bubbles: true })); f.querySelector('[data-new]').classList.add('hidden'); f.querySelector('[data-current]').classList.remove('hidden');" class="mt-1 text-xs text-gray-500 hover:underline">Batal, pakai file lama</button>
        </div>
    </div>
@endif
