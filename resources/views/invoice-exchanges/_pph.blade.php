@php
    $canFill = $record->canFillPph(auth()->user());
@endphp
@if($canFill || $record->pph_type)
    <form method="POST" action="{{ route("invoice-exchanges.$type.update-pph", $record) }}" class="p-4 mt-4 bg-white dark:bg-gray-800 rounded-lg shadow">
        @csrf @method('PUT')
        <div class="mb-2">Jenis PPh</div>
        <div class="flex flex-wrap gap-6 mb-4">
            @foreach(config('invoice_exchange.pph_types') as $value => $label)
                <label><input type="radio" name="pph_type" value="{{ $value }}" required @if(old('pph_type', $record->pph_type) === $value) checked @endif @unless($canFill) disabled @endunless> {{ $label }}</label>
            @endforeach
        </div>
        <label class="block mb-4">Nilai PPh
            <input type="text" inputmode="decimal" id="pphAmount" name="pph_amount" placeholder="0.00" value="{{ \App\Models\InvoiceExchange::formatAmount(old('pph_amount', $record->pph_amount)) }}" @unless($canFill) disabled @endunless class="block w-64 bg-gray-50 border border-gray-300 text-gray-900 rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        </label>
        @if($canFill)
            <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan PPh</button>
        @endif
    </form>

    <script>
        (function () {
            const amount = document.getElementById('pphAmount');

            function syncAmount() {
                const none = document.querySelector('[name=pph_type][value=non_pph]').checked;
                amount.readOnly = none;
                if (none) amount.value = '0.00';
            }

            document.querySelectorAll('[name=pph_type]').forEach((radio) => radio.addEventListener('change', syncAmount));
            syncAmount();
        })();
    </script>
@endif
