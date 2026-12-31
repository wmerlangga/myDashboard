@extends('layouts.app')
@section('title', ($record->exists ? 'Edit ' : 'Tambah ').$settings['label'])
@section('content')
    @php
        $input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
        $card = 'p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow';
    @endphp
    <form method="POST" action="{{ $record->exists ? route("payments.$tier.update", $record) : route("payments.$tier.store") }}" class="w-full text-sm text-gray-900 dark:text-white">
        @csrf
        @if($record->exists) @method('PUT') @endif

        <div class="{{ $card }} grid gap-4 md:grid-cols-3">
            <label>No. Voucher <input readonly value="{{ $record->voucher_number }}" placeholder="Otomatis" class="{{ $input }}"></label>
            <label>Tanggal <x-required />
                <x-date-input name="payment_date" required :value="old('payment_date', $record->payment_date)" :locked="$record->exists" />
            </label>
            <div>Transaksi <x-required />
                <div class="flex gap-6 py-2.5">
                    @foreach(['cash' => 'Cash', 'bank' => 'Bank'] as $value => $label)
                        <label><input type="radio" name="method" value="{{ $value }}" required @if(old('method', $record->method) === $value) checked @endif> {{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <label>Bank <x-required />
                <select name="bank_id" required class="{{ $input }}">
                    <option value="">Pilih bank</option>
                    @foreach($banks as $bank)
                        <option value="{{ $bank->id }}" @if((string) old('bank_id', $record->bank_id) === (string) $bank->id) selected @endif>{{ $bank->code }}, {{ $bank->name }}, {{ $bank->account_number }}</option>
                    @endforeach
                </select>
            </label>
            <label>Mata Uang <x-required />
                <select name="currency_code" id="currency" required class="{{ $input }}">
                    @foreach($currencies as $code)
                        <option @if(old('currency_code', $record->currency_code) === $code) selected @endif>{{ $code }}</option>
                    @endforeach
                </select>
            </label>
            <label>Supplier <x-required />
                <select name="supplier_id" id="supplier" required class="{{ $input }}">
                    <option value="">Pilih supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @if((string) old('supplier_id', $record->supplier_id) === (string) $supplier->id) selected @endif>{{ $supplier->kode }} - {{ $supplier->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label>Rekening Supplier
                <select name="supplier_rekening_id" id="account" class="{{ $input }}">
                    <option value="">Pilih rekening</option>
                    @foreach($suppliers as $supplier)
                        @foreach($supplier->rekenings as $account)
                            <option value="{{ $account->id }}" data-supplier="{{ $supplier->id }}" @if((string) old('supplier_rekening_id', $record->supplier_rekening_id) === (string) $account->id) selected @endif>{{ $account->nama_bank }} - {{ $account->nomor_rekening }}</option>
                        @endforeach
                    @endforeach
                </select>
            </label>
            <div>Jenis Pembayaran
                <div class="flex gap-4 py-2.5">
                    @foreach(config('payment.payment_types') as $value => $label)
                        <label><input type="radio" name="payment_type" value="{{ $value }}" @if(old('payment_type', $record->payment_type) === $value) checked @endif> {{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <label>Tanggal Estimasi Bayar <x-required />
                <x-date-input name="estimate_date" required :value="old('estimate_date', $record->estimate_date)" />
            </label>
            <label class="md:col-span-3">Keterangan <x-required />
                <textarea name="notes" rows="3" required class="{{ $input }}">{{ old('notes', $record->notes) }}</textarea>
            </label>
        </div>

        <div class="{{ $card }}">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <select id="picker" class="{{ $input }}" style="max-width:420px"></select>
                <button type="button" id="add" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-4 py-2.5">+ Tambah Transaksi</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left whitespace-nowrap">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                        <tr>@foreach(['No. Transaksi', 'Pajak', 'No. Faktur Pajak', 'No. Kwitansi', 'No. Invoice', 'No. PO', 'Surat Jalan / BL', 'Invoice Amount', 'Amount PPh', 'Jumlah Amount', ''] as $heading)<th class="px-3 py-2">{{ $heading }}</th>@endforeach</tr>
                    </thead>
                    <tbody id="rows" class="divide-y divide-gray-200 dark:divide-gray-700"></tbody>
                </table>
            </div>
            <div id="total" class="mt-3 text-right font-semibold"></div>
        </div>

        <div class="flex justify-end gap-3">
            <button type="button" onclick="location.href='{{ route("payments.$tier.index") }}'" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Batal</button>
            <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan</button>
        </div>
    </form>

    <script>
        (function () {
            const transactions = {!! json_encode($transactions, JSON_HEX_TAG | JSON_HEX_AMP) !!};
            const selected = new Set({!! json_encode($selected) !!});
            const $ = (id) => document.getElementById(id);
            const money = (value) => value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 6 });
            const accounts = [...$('account').querySelectorAll('option[data-supplier]')];
            const matches = (item) => item.supplier === $('supplier').value && item.currency === $('currency').value;

            function cell(text, className) {
                const node = document.createElement('td');
                node.textContent = text ?? '';
                node.className = 'px-3 py-2 ' + (className || '');
                return node;
            }

            function render() {
                let total = 0;
                $('rows').innerHTML = '';
                $('picker').innerHTML = '';
                $('picker').add(new Option($('supplier').value ? 'Pilih transaksi' : 'Pilih supplier dulu', ''));

                transactions.filter(matches).forEach((item) => {
                    if (!selected.has(item.id)) {
                        $('picker').add(new Option(`${item.number} | ${item.invoice} | ${money(item.amount - item.pph)}`, item.id));
                        return;
                    }
                    const row = document.createElement('tr');
                    total += item.amount - item.pph;
                    [item.number, item.tax, item.taxNumber, item.receipt, item.invoice, item.po, item.delivery].forEach((text) => row.appendChild(cell(text)));
                    [item.amount, item.pph, item.amount - item.pph].forEach((value) => row.appendChild(cell(money(value), 'text-right')));

                    const action = cell('');
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'transactions[]';
                    hidden.value = item.id;
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.textContent = 'Hapus';
                    remove.className = 'text-red-600 hover:underline';
                    remove.addEventListener('click', () => { selected.delete(item.id); render(); });
                    action.append(hidden, remove);
                    row.appendChild(action);
                    $('rows').appendChild(row);
                });
                $('total').textContent = `Total Amount ${$('currency').value} ${money(total)}`;
            }

            function filterAccounts() {
                accounts.forEach((option) => {
                    const show = option.dataset.supplier === $('supplier').value;
                    option.hidden = !show;
                    option.disabled = !show;
                    if (!show && option.selected) $('account').value = '';
                });
            }

            function syncPaymentType() {
                const isCash = document.querySelector('[name=method]:checked')?.value === 'cash';
                document.querySelectorAll('[name=payment_type]').forEach((radio) => {
                    radio.disabled = isCash;
                    if (isCash) radio.checked = false;
                    radio.parentElement.style.opacity = isCash ? '.5' : '';
                });
            }

            $('add').addEventListener('click', () => {
                if ($('picker').value) selected.add(Number($('picker').value));
                render();
            });
            $('supplier').addEventListener('change', () => { selected.clear(); filterAccounts(); render(); });
            $('currency').addEventListener('change', () => { selected.clear(); render(); });
            document.querySelectorAll('[name=method]').forEach((radio) => radio.addEventListener('change', syncPaymentType));
            filterAccounts();
            syncPaymentType();
            render();
        })();
    </script>
@endsection
