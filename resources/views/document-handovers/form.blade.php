@extends('layouts.app')
@section('title', ($record->exists ? 'Edit ' : 'Tambah ').$settings['label'])
@section('content')
    @php
        $input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
        $card = 'p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow';
    @endphp
    <form method="POST" action="{{ $record->exists ? route("document-handovers.$direction.update", $record) : route("document-handovers.$direction.store") }}" class="w-full text-sm text-gray-900 dark:text-white">
        @csrf
        @if($record->exists) @method('PUT') @endif

        <div class="{{ $card }} grid gap-4 md:grid-cols-3">
            <label>Nomor <input readonly value="{{ $record->handover_number }}" placeholder="Otomatis" class="{{ $input }}"></label>
            <label>Tanggal <x-required />
                <x-date-input name="handover_date" required :value="old('handover_date', $record->handover_date)" :locked="$record->exists" />
            </label>
            <label class="md:col-span-3">Keterangan <x-required />
                <textarea name="notes" rows="3" required class="{{ $input }}">{{ old('notes', $record->notes) }}</textarea>
            </label>
        </div>

        <div class="{{ $card }}">
            <button type="button" id="openPicker" class="mb-3 text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-4 py-2">+ Tambah Transaksi</button>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left whitespace-nowrap">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                        <tr>
                            @foreach(['No. Transaksi', 'No. Invoice', 'Surat Jalan / BL', 'Supplier', 'Amount Invoice', 'Amount PPh', 'Jumlah Amount', ''] as $heading)
                                <th class="px-3 py-2">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="rows" class="divide-y divide-gray-200 dark:divide-gray-700"></tbody>
                </table>
            </div>
            <div id="totals" class="mt-3 text-right font-semibold"></div>
        </div>

        <div class="flex justify-end gap-3">
            <button type="button" onclick="location.href='{{ route("document-handovers.$direction.index") }}'" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Batal</button>
            <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan</button>
        </div>
    </form>

    <div id="picker" class="hidden fixed inset-0 z-50 items-center justify-center p-4" style="background:rgba(17,24,39,.6)">
        <div class="w-full max-w-3xl p-4 bg-white rounded-lg shadow dark:bg-gray-800 text-sm text-gray-900 dark:text-white">
            <input id="pickerSearch" placeholder="Cari nomor, invoice, atau supplier..." class="{{ $input }} mb-3">
            <div id="pickerList" style="max-height:50vh;overflow-y:auto"></div>
            <div class="flex justify-end gap-2 mt-3">
                <button type="button" id="closePicker" class="px-4 py-2 rounded-lg bg-gray-500 text-white">Tutup</button>
                <button type="button" id="addPicked" class="px-4 py-2 rounded-lg text-on-primary bg-primary-500 hover:bg-primary-400">Tambahkan</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const transactions = {!! json_encode($transactions, JSON_HEX_TAG | JSON_HEX_AMP) !!};
            const selected = new Set({!! json_encode($selected) !!});
            const $ = (id) => document.getElementById(id);
            const money = (value) => value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 6 });

            function element(tag, text, className) {
                const node = document.createElement(tag);
                if (text !== undefined) node.textContent = text;
                if (className) node.className = className;
                return node;
            }

            function render() {
                const totals = {};
                $('rows').innerHTML = '';
                transactions.filter((item) => selected.has(item.id)).forEach((item) => {
                    const row = element('tr');
                    const total = item.amount - item.pph;
                    totals[item.currency] = (totals[item.currency] || 0) + total;
                    [item.number, item.invoice, item.delivery, item.supplier].forEach((text) => row.appendChild(element('td', text, 'px-3 py-2')));
                    [item.amount, item.pph, total].forEach((value) => row.appendChild(element('td', money(value), 'px-3 py-2 text-right')));
                    const cell = element('td', undefined, 'px-3 py-2');
                    const hidden = element('input');
                    hidden.type = 'hidden';
                    hidden.name = 'transactions[]';
                    hidden.value = item.id;
                    const remove = element('button', 'Hapus', 'text-red-600 hover:underline');
                    remove.type = 'button';
                    remove.addEventListener('click', () => { selected.delete(item.id); render(); });
                    cell.append(hidden, remove);
                    row.appendChild(cell);
                    $('rows').appendChild(row);
                });
                $('totals').textContent = Object.entries(totals).map(([currency, value]) => `Total ${currency} ${money(value)}`).join(' | ');
            }

            function renderPicker() {
                const keyword = $('pickerSearch').value.toLowerCase();
                const list = $('pickerList');
                const checked = new Set([...list.querySelectorAll('input:checked')].map((box) => Number(box.value)));
                list.innerHTML = '';
                transactions
                    .filter((item) => !selected.has(item.id) && `${item.number} ${item.invoice} ${item.supplier}`.toLowerCase().includes(keyword))
                    .forEach((item) => {
                        const label = element('label', undefined, 'flex items-center gap-3 py-2 border-b border-gray-200 dark:border-gray-700');
                        const box = element('input');
                        box.type = 'checkbox';
                        box.value = item.id;
                        box.checked = checked.has(item.id);
                        label.append(box, element('span', `${item.number} | ${item.supplier} | ${item.invoice} | ${item.currency} ${money(item.amount)}`));
                        list.appendChild(label);
                    });
                if (!list.children.length) list.appendChild(element('p', 'Tidak ada transaksi yang memenuhi syarat.', 'py-4 text-gray-400'));
            }

            function togglePicker(open) {
                $('picker').classList.toggle('hidden', !open);
                $('picker').classList.toggle('flex', open);
            }

            $('openPicker').addEventListener('click', () => { $('pickerList').innerHTML = ''; renderPicker(); togglePicker(true); });
            $('closePicker').addEventListener('click', () => togglePicker(false));
            $('pickerSearch').addEventListener('input', renderPicker);
            $('pickerSearch').addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
            $('addPicked').addEventListener('click', () => {
                $('pickerList').querySelectorAll('input:checked').forEach((box) => selected.add(Number(box.value)));
                togglePicker(false);
                render();
            });
            render();
        })();
    </script>
@endsection
