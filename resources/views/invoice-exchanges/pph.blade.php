@extends('layouts.app')
@section('title', 'Isi PPh '.$record->transaction_number)
@section('content')
    <div class="max-w-3xl p-4 bg-white dark:bg-gray-800 rounded-lg shadow text-sm text-gray-900 dark:text-white">
        <div class="mb-4">
            <div>Supplier: <strong>{{ optional($record->supplier)->nama }}</strong></div>
            <div>No. Invoice: <strong>{{ $record->invoice_number }}</strong></div>
            <div>Nilai Invoice: <strong>{{ \App\Models\InvoiceExchange::formatAmount($record->invoice_amount) }}</strong></div>
        </div>

        <div class="grid gap-3 mb-4">
            <x-attachment-row label="Attachment Invoice" :name="$record->getAttachmentName('invoice')" :url="route('invoice-exchanges.'.$type.'.file', [$record, 'invoice'])" />
            @if($record->tax_invoice_file)
                <x-attachment-row label="Attachment Pajak" :name="$record->getAttachmentName('tax')" :url="route('invoice-exchanges.'.$type.'.file', [$record, 'tax'])" />
            @endif
        </div>

        <form method="POST" action="{{ route("invoice-exchanges.$type.update-pph", $record) }}">
            @csrf @method('PUT')
            <div class="mb-2">Jenis PPh <x-required /></div>
            <div class="flex flex-wrap gap-6 mb-4">
                @foreach(config('invoice_exchange.pph_types') as $value => $label)
                    <label><input type="radio" name="pph_type" value="{{ $value }}" required @if(old('pph_type', $record->pph_type) === $value) checked @endif> {{ $label }}</label>
                @endforeach
            </div>
            <label class="block mb-4">Nilai PPh <x-required />
                <input type="text" inputmode="decimal" id="pphAmount" name="pph_amount" required placeholder="0.00" value="{{ \App\Models\InvoiceExchange::formatAmount(old('pph_amount', $record->pph_amount)) }}" class="block w-64 bg-gray-50 border border-gray-300 text-gray-900 rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            </label>
            <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan</button>
            <button type="button" onclick="history.back()" class="ml-2 px-5 py-2.5 rounded-lg bg-gray-500 text-white">Batal</button>
        </form>
    </div>

    <script>
        (function () {
            const amount = document.getElementById('pphAmount');

            function syncAmount() {
                const none = document.querySelector('[name=pph_type][value=non_pph]').checked;
                amount.readOnly = none;
                if (none) amount.value = '0.00';
            }

            amount.addEventListener('change', () => {
                const number = Number(amount.value.replace(/,/g, ''));
                if (!Number.isNaN(number)) amount.value = number.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 6 });
            });
            document.querySelectorAll('[name=pph_type]').forEach((radio) => radio.addEventListener('change', syncAmount));
            syncAmount();
        })();
    </script>
@endsection