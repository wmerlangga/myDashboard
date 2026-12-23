@props(['name', 'required' => false, 'current' => false])
<label data-dropzone data-empty-title="{{ $current ? 'File sudah tersimpan' : 'Pilih atau seret file' }}" data-empty-hint="{{ $current ? 'Klik untuk mengganti (PDF, maks 512 KB)' : 'PDF, maksimal 512 KB' }}"
    class="relative flex items-center gap-3 w-full h-[46px] px-2 border border-dashed border-gray-300 rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100 dark:bg-gray-700 dark:border-gray-600 dark:hover:bg-gray-600">
    <input type="file" name="{{ $name }}" accept="application/pdf" class="sr-only" @if($required) required @endif>
    <span data-icon class="flex shrink-0 items-center justify-center w-8 h-8 rounded-lg bg-gray-200 text-gray-500 dark:bg-gray-600 dark:text-gray-300">
        <i class="fa-solid {{ $current ? 'fa-file-pdf' : 'fa-cloud-arrow-up' }}"></i>
    </span>
    <span class="flex-1 min-w-0">
        <span data-title class="block truncate text-sm leading-4 font-medium text-gray-700 dark:text-gray-200">{{ $current ? 'File sudah tersimpan' : 'Pilih atau seret file' }}</span>
        <span data-hint class="block text-xs leading-4 text-gray-500 dark:text-gray-400">{{ $current ? 'Klik untuk mengganti (PDF, maks 512 KB)' : 'PDF, maksimal 512 KB' }}</span>
    </span>
    <button type="button" data-clear class="hidden shrink-0 px-2 text-lg text-gray-400 hover:text-red-600" aria-label="Batalkan file">&times;</button>
</label>

@once
    <script>
        (function () {
            const emptyIcons = new WeakMap();

            function render(zone, file, error) {
                const icon = zone.querySelector('[data-icon] i');
                if (!emptyIcons.has(zone)) emptyIcons.set(zone, icon.className);
                zone.querySelector('[data-title]').textContent = error || (file ? file.name : zone.dataset.emptyTitle);
                zone.querySelector('[data-hint]').textContent = file ? `${Math.ceil(file.size / 1024)} KB, diupload saat klik Simpan` : zone.dataset.emptyHint;
                icon.className = file ? 'fa-solid fa-circle-check' : emptyIcons.get(zone);
                zone.querySelector('[data-clear]').classList.toggle('hidden', !file);
                zone.classList.toggle('border-green-500', Boolean(file));
                zone.classList.toggle('border-red-500', Boolean(error));
                zone.querySelector('[data-icon]').classList.toggle('text-green-600', Boolean(file));
            }

            document.addEventListener('change', (event) => {
                const zone = event.target.closest('[data-dropzone]');
                if (!zone) return;
                let file = event.target.files[0];
                let error = '';
                if (file && !file.name.toLowerCase().endsWith('.pdf')) error = 'File harus PDF';
                else if (file && file.size > 512 * 1024) error = 'Ukuran file lebih dari 512 KB';
                if (error) {
                    event.target.value = '';
                    file = null;
                }
                render(zone, file, error);
            });

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-clear]');
                if (!button) return;
                event.preventDefault();
                const zone = button.closest('[data-dropzone]');
                zone.querySelector('input').value = '';
                render(zone, null, '');
            });

            ['dragover', 'drop'].forEach((type) => document.addEventListener(type, (event) => {
                const zone = event.target.closest('[data-dropzone]');
                if (!zone) return;
                event.preventDefault();
                if (type !== 'drop' || !event.dataTransfer.files.length) return;
                const input = zone.querySelector('input');
                input.files = event.dataTransfer.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }));
        })();
    </script>
@endonce
