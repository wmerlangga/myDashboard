@if($record->hasTaxChangeQuota())
    <div class="p-4 mb-4 rounded-lg bg-yellow-50 text-yellow-800 dark:bg-gray-800 dark:text-yellow-300">
        <i class="fa-solid fa-circle-info mr-1"></i>
        Pajak transaksi ini bisa diubah <strong>1 kali</strong> oleh Finance setelah tahap {{ $settings['steps'][config('invoice_exchange.tax_change.after_step')] ?? '' }}.

        @if($record->canChangeTaxBy(auth()->user()))
            <form method="POST" enctype="multipart/form-data" action="{{ route("invoice-exchanges.$type.change-tax", $record) }}"
                data-confirm="Pajak hanya bisa diubah 1 kali. Lanjutkan?" class="mt-3 max-w-md space-y-3">
                @csrf
                @if($record->tax_type === 'non_pkp')
                    <input name="tax_invoice_number" required placeholder="No. Faktur Pajak" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <x-file-dropzone name="tax_invoice_file" required />
                @endif
                <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-4 py-2">
                    Ubah ke {{ $record->tax_type === 'pkp' ? 'NON-PKP' : 'PKP' }}
                </button>
            </form>
        @endif
    </div>
@endif
