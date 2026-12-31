@php
    $canFill = $record->canFillPph(auth()->user());
    $input = 'block w-64 bg-gray-50 border border-gray-300 text-gray-900 rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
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
            <input type="text" inputmode="decimal" id="pphAmount" name="pph_amount" required placeholder="0.00" value="{{ \App\Models\InvoiceExchange::formatAmount(old('pph_amount', $record->pph_amount)) }}" @unless($canFill) disabled @endunless class="{{ $input }}">
        </label>
        <label class="block mb-4">Total
            <input type="text" id="pphTotal" readonly data-invoice="{{ (float) $record->invoice_amount }}" class="{{ $input }}" style="opacity:.6">
        </label>
        @if($canFill)
            <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan PPh</button>
        @endif
    </form>

    <script>
        (function () {
            const amount = document.getElementById('pphAmount');
            const total = document.getElementById('pphTotal');
            const radios = document.querySelectorAll('[name=pph_type]');
            const toNumber = (text) => Number(String(text).replace(/,/g, '')) || 0;
            const format = (number) => number.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 6 });

            function updateTotal() {
                total.value = format(Number(total.dataset.invoice) - toNumber(amount.value));
            }

            function syncAmount(isUserChange) {
                const checked = document.querySelector('[name=pph_type]:checked');
                const isNone = Boolean(checked) && checked.value === 'non_pph';

                if (isNone) amount.value = '0.00';
                else if (isUserChange && amount.readOnly) amount.value = '';

                amount.readOnly = isNone;
                amount.style.opacity = isNone || amount.disabled ? '.6' : '';
                amount.style.cursor = isNone || amount.disabled ? 'not-allowed' : '';
                updateTotal();
            }

            radios.forEach((radio) => radio.addEventListener('change', () => syncAmount(true)));
            amount.addEventListener('input', updateTotal);
            amount.addEventListener('change', () => {
                if (amount.value !== '') amount.value = format(toNumber(amount.value));
                updateTotal();
            });
            syncAmount(false);
        })();
    </script>
@endif
