@extends('layouts.app')
@section('title', ($record->exists ? 'Edit ' : 'Tambah ').$settings['label'])
@section('content')
    @php
        $input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
        $card = 'p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow';
        $lines = [];
        if ($settings['has_purchase_orders']) {
            $lines['purchase_orders'] = ['No. PO', config('invoice_exchange.max_purchase_orders'), old('purchase_orders', $record->purchaseOrders->pluck('po_number')->all())];
        }
        $lines['delivery_notes'] = [$settings['delivery_label'], config('invoice_exchange.max_delivery_notes'), old('delivery_notes', $record->deliveryNotes->pluck('delivery_note_number')->all())];
    @endphp

    <div class="max-w-4xl text-sm text-gray-900 dark:text-white">
        @if($errors->any())
            <div class="mb-4 text-red-600">File PDF perlu dipilih ulang.</div>
        @endif

        @include('invoice-exchanges._progress')

        <form method="POST" enctype="multipart/form-data" action="{{ $record->exists ? route("invoice-exchanges.$type.update", $record) : route("invoice-exchanges.$type.store") }}">
            @csrf
            @if($record->exists) @method('PUT') @endif

            <div class="{{ $card }} grid grid-cols-1 md:grid-cols-3 gap-4">
                @if($settings['queue_code'])
                    <label>No. Urut <input id="queue" readonly value="{{ $record->queue_number }}" placeholder="Otomatis" class="{{ $input }}"></label>
                @endif
                <label>No. Transaksi <input id="number" readonly value="{{ $record->transaction_number }}" placeholder="Otomatis" class="{{ $input }}"></label>
                @if($settings['has_office'])
                    <div>
                        Jenis <x-required />
                        <div class="flex gap-6 py-2.5">
                            @foreach(['ho' => 'HO', 'ketapang' => 'Ketapang'] as $value => $label)
                                <label><input type="radio" name="office" value="{{ $value }}" required @if(old('office', $record->office) === $value) checked @endif @if($record->exists) disabled @endif> {{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                @endif
                <label>Tanggal <x-required />
                    <x-date-input name="transaction_date" id="date" required :value="old('transaction_date', $record->transaction_date)" :locked="$record->exists" />
                </label>
                <label>Tanggal Cetak Faktur
                    <x-date-input name="invoice_print_date" id="printDate" required :value="old('invoice_print_date', $record->invoice_print_date)" :locked="$settings['has_payment_estimate']" />
                </label>
                @if($settings['has_payment_estimate'])
                    <label>Tanggal Estimasi Bayar <x-required />
                        <x-date-input name="payment_estimate_date" required :value="old('payment_estimate_date', $record->payment_estimate_date)" />
                    </label>
                @endif
            </div>

            <div class="{{ $card }} grid gap-4 md:grid-cols-2">
                <label>Supplier <x-required />
                    <select id="supplier" name="supplier_id" required class="{{ $input }}"></select>
                </label>
                <label>No. Rekening
                    <select id="account" name="supplier_rekening_id" class="{{ $input }}"></select>
                </label>
                @if($settings['has_tax'])
                    <div>
                        Pajak <x-required />
                        <div class="flex gap-6 py-2.5">
                            @foreach(['non_pkp' => 'NON-PKP', 'pkp' => 'PKP'] as $value => $label)
                                <label><input type="radio" name="tax_type" value="{{ $value }}" @if(old('tax_type', $record->tax_type) === $value) checked @endif> {{ $label }}</label>
                            @endforeach
                        </div>
                        <p id="taxHint" class="hidden text-xs text-gray-500 dark:text-gray-400">Mengikuti data supplier, tidak bisa diubah di sini.</p>
                    </div>
                @endif
            </div>

            <div class="{{ $card }} grid gap-4 md:grid-cols-2">
                @if($settings['has_tax'])
                    <label data-tax>No. Faktur Pajak <x-required />
                        <input name="tax_invoice_number" value="{{ old('tax_invoice_number', $record->tax_invoice_number) }}" class="{{ $input }}">
                    </label>
                    <div data-tax>File Faktur Pajak <x-required />
                        <x-file-field name="tax_invoice_file" :url="$record->tax_invoice_file ? route('invoice-exchanges.'.$type.'.file', [$record, 'tax']) : null" :file-name="$record->getAttachmentName('tax')" />
                    </div>
                @endif
                <label>No. Invoice <x-required />
                    <input name="invoice_number" required value="{{ old('invoice_number', $record->invoice_number) }}" class="{{ $input }}">
                </label>
                <div>File Invoice @unless($record->exists) <x-required /> @endunless
                    <x-file-field name="invoice_file" :required="! $record->exists" :url="$record->exists ? route('invoice-exchanges.'.$type.'.file', [$record, 'invoice']) : null" :file-name="$record->getAttachmentName('invoice')" />
                </div>
                @if($settings['has_tax'])
                    <label>No. Kwitansi <x-required />
                        <input name="receipt_number" required value="{{ old('receipt_number', $record->receipt_number) }}" class="{{ $input }}">
                    </label>
                @endif
                @if($settings['has_currency'])
                    <label>Mata Uang <x-required />
                        <select name="currency" required class="{{ $input }}">
                            @foreach(config('invoice_exchange.currencies') as $currency)
                                <option @if(old('currency', $record->currency) === $currency) selected @endif>{{ $currency }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label>Nilai Invoice <x-required />
                    <input type="text" inputmode="decimal" id="amount" name="invoice_amount" required autocomplete="off" value="{{ \App\Models\InvoiceExchange::formatAmount(old('invoice_amount', $record->invoice_amount)) }}" class="{{ $input }}">
                </label>
                @if($settings['has_currency'])
                    <label>Jumlah Amount <input id="total" readonly class="{{ $input }}"></label>
                @endif
                <label class="md:col-span-2">Keterangan <x-required />
                    <textarea name="notes" rows="3" required class="{{ $input }}">{{ old('notes', $record->notes) }}</textarea>
                </label>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                @foreach($lines as $field => [$label, $max, $values])
                    <div class="{{ $card }}" data-lines data-field="{{ $field }}" data-max="{{ $max }}" data-label="{{ $label }}">
                        <div class="mb-2 font-semibold">{{ $label }} <span data-count></span></div>
                        <div data-rows>
                            @foreach(count($values) ? $values : [''] as $value)
                                <div class="flex gap-2 mb-2">
                                    <input name="{{ $field }}[]" value="{{ $value }}" maxlength="50" aria-label="{{ $label }}" class="{{ $input }}">
                                    <button type="button" data-remove class="px-3 text-red-600" aria-label="Hapus baris">&times;</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" data-add class="text-primary-700 dark:text-primary-400 hover:underline">+ Tambah {{ $label }}</button>
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route("invoice-exchanges.$type.index") }}" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Batal</a>
                <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan</button>
            </div>
        </form>

        @if($record->exists && in_array($type, ['po', 'non_po']))
            @include('invoice-exchanges._pph')
        @endif
    </div>

    <script>
        (function () {
            const suppliers = {!! json_encode($suppliers, JSON_HEX_TAG | JSON_HEX_AMP) !!};
            const selected = {
                supplier: {!! json_encode((string) old('supplier_id', $record->supplier_id), JSON_HEX_TAG) !!},
                account: {!! json_encode((string) old('supplier_rekening_id', $record->supplier_rekening_id), JSON_HEX_TAG) !!},
            };
            const $ = (id) => document.getElementById(id);
            const supplier = $('supplier');
            const currentSupplier = () => suppliers.find((item) => String(item.id) === supplier.value);

            function fillSelect(select, items, placeholder, value) {
                select.innerHTML = '';
                select.add(new Option(placeholder, ''));
                items.forEach((item) => select.add(new Option(item.label, item.id)));
                select.value = value;
            }

            function updateTaxFields() {
                const checked = document.querySelector('[name=tax_type]:checked');
                document.querySelectorAll('[data-tax]').forEach((element) => {
                    element.querySelectorAll('input[type=file]').forEach((input) => {
                        input.disabled = Boolean(checked && checked.value === 'non_pkp');
                    });
                    element.style.display = checked && checked.value === 'non_pkp' ? 'none' : '';
                });
            }

            function applySupplier(isUserChange) {
                const item = currentSupplier();
                fillSelect($('account'), item ? item.accounts : [], 'Pilih rekening', isUserChange ? '' : selected.account);
                document.querySelectorAll('[name=tax_type]').forEach((radio) => {
                    if (item && (isUserChange || !item.canChangeTax)) radio.checked = radio.value === item.tax;
                    radio.disabled = Boolean(item) && !item.canChangeTax;
                });
                updateTaxFields();
                const hint = $('taxHint');
                if (hint) hint.classList.toggle('hidden', !item || item.canChangeTax);
            }

            fillSelect(supplier, suppliers, 'Pilih supplier', selected.supplier);
            if (suppliers.length === 1) supplier.value = suppliers[0].id;
            supplier.addEventListener('change', () => applySupplier(true));
            document.querySelectorAll('[name=tax_type]').forEach((radio) => radio.addEventListener('change', updateTaxFields));
            applySupplier(false);

            const amount = $('amount');
            amount.addEventListener('input', () => {
                const fromEnd = amount.value.length - amount.selectionStart;
                const [whole, ...rest] = amount.value.replace(/[^\d.]/g, '').split('.');
                const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                amount.value = rest.length ? `${grouped}.${rest.join('').slice(0, 6)}` : grouped;
                const caret = Math.max(amount.value.length - fromEnd, 0);
                amount.setSelectionRange(caret, caret);
            });

            const total = $('total');
            if (total) {
                const copyTotal = () => { total.value = $('amount').value; };
                $('amount').addEventListener('input', copyTotal);
                copyTotal();
            }

            @unless($record->exists)
            async function loadNumbers() {
                const parts = $('date').value.split('/');
                if (parts.length !== 3) return;
                const date = `${parts[2]}-${parts[1]}-${parts[0]}`;
                @if($settings['has_payment_estimate'])
                const next = new Date(date + 'T00:00:00Z');
                next.setUTCDate(next.getUTCDate() + 1);
                $('printDate').value = next.toISOString().slice(0, 10).split('-').reverse().join('/');
                @endif
                const office = document.querySelector('[name=office]:checked');
                const query = new URLSearchParams({ date, office: office ? office.value : '' });
                const response = await fetch(`{{ route("invoice-exchanges.$type.preview-number") }}?${query}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                $('number').value = data.transaction;
                if ($('queue')) $('queue').value = data.queue;
            }
            ['change', 'changeDate'].forEach((type) => $('date').addEventListener(type, loadNumbers));
            document.querySelectorAll('[name=office]').forEach((radio) => radio.addEventListener('change', loadNumbers));
            loadNumbers();
            @endunless

            document.querySelectorAll('[data-lines]').forEach((box) => {
                const rows = box.querySelector('[data-rows]');
                const addButton = box.querySelector('[data-add]');
                const max = Number(box.dataset.max);

                function refresh() {
                    box.querySelector('[data-count]').textContent = `(${rows.children.length}/${max})`;
                    addButton.style.display = rows.children.length >= max ? 'none' : '';
                }

                addButton.addEventListener('click', () => {
                    const row = rows.firstElementChild.cloneNode(true);
                    row.querySelector('input').value = '';
                    rows.appendChild(row);
                    row.querySelector('input').focus();
                    refresh();
                });
                rows.addEventListener('click', (event) => {
                    if (!event.target.closest('[data-remove]')) return;
                    const row = event.target.closest('[data-remove]').parentElement;
                    if (rows.children.length > 1) row.remove();
                    else row.querySelector('input').value = '';
                    refresh();
                });
                refresh();
            });
        })();
    </script>

    @if($record->exists && $record->isLockedFor(auth()->user()))
        <script>
            (function () {
                const form = document.querySelector('form[enctype="multipart/form-data"]');
                form.querySelectorAll('input, select, textarea').forEach((field) => field.disabled = true);
                form.querySelectorAll('[data-add], [data-remove], [data-dropzone], [title="Ganti"], [title="Hapus"], button:not([type])')
                    .forEach((element) => element.style.display = 'none');
            })();
        </script>
    @endif
@endsection
