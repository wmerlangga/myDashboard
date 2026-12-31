@extends('layouts.app')
@section('title', 'Laporan Outstanding Tukar Faktur')
@section('content')
    @php
        $input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
        $card = 'bg-white dark:bg-gray-800 rounded-lg shadow';
        $money = function ($value) { return number_format($value, 2); };
        $buckets = $report::BUCKETS;
        $cell = 'px-3 py-2';
    @endphp
    <div class="w-full text-sm text-gray-900 dark:text-white">
        <form method="GET" action="{{ route('reports.outstanding') }}" class="{{ $card }} p-4 mb-4 flex flex-wrap items-end gap-3">
            <label class="w-full md:w-72">Supplier
                <select name="supplier_id" class="{{ $input }}">
                    <option value="">Semua supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @if($filters['supplier_id'] === $supplier->id) selected @endif>{{ $supplier->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="w-full md:w-52">Jenis
                <select name="type" class="{{ $input }}">
                    <option value="">Semua jenis</option>
                    @foreach(config('invoice_exchange.types') as $type => $settings)
                        <option value="{{ $type }}" @if($filters['type'] === $type) selected @endif>{{ $settings['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="w-full md:w-48">Posisi per tanggal
                <x-date-input name="date" :value="$asOf" />
            </label>
            <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Tampilkan</button>
            {{-- A download link: the page stays, so no loading spinner. Uses the filters being shown --}}
            <a href="{{ route('reports.outstanding.export', request()->query()) }}" download class="px-5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600">
                <i class="fa-solid fa-file-excel" style="color:#16a34a"></i> Export
            </a>
        </form>

        @if($missingRates)
            <div class="mb-4 p-3 rounded-lg bg-yellow-50 text-yellow-800">Kurs {{ $missingRates }} belum ada, nilainya belum ikut dihitung di total.</div>
        @endif

        <div class="grid gap-3 md:grid-cols-3 mb-3">
            <div class="{{ $card }} p-4"><div class="text-gray-500">Total Outstanding (Rp)</div><div class="text-2xl font-bold">{{ $money($totals['outstanding']) }}</div></div>
            <div class="{{ $card }} p-4"><div class="text-gray-500">Sudah lewat estimasi bayar (Rp)</div><div class="text-2xl font-bold" style="color:#dc2626">{{ $money($totals['overdue_amount']) }}</div></div>
            <div class="{{ $card }} p-4"><div class="text-gray-500">Jumlah invoice / supplier</div><div class="text-2xl font-bold">{{ $totals['count'] }} / {{ $groups->count() }}</div></div>
        </div>
        <div class="grid gap-3 grid-cols-2 md:grid-cols-5 mb-4">
            @foreach($buckets as $key => $label)
                <div class="{{ $card }} p-3">
                    <div class="text-xs text-gray-500">{{ $key === 'current' ? $label : $label.' hari' }}</div>
                    <div class="font-semibold">{{ $money($totals[$key]) }}</div>
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <input id="search" placeholder="Cari supplier, no. transaksi, invoice, PO..." class="{{ $input }}" style="max-width:360px">
            <div class="flex gap-4">
                <button type="button" data-all="open" class="text-primary-700 dark:text-primary-400 hover:underline">Buka semua</button>
                <button type="button" data-all="close" class="text-primary-700 dark:text-primary-400 hover:underline">Tutup semua</button>
            </div>
        </div>

        @forelse($groups as $supplier => $rows)
            <details class="{{ $card }} mb-2" data-group @if($groups->count() === 1) open @endif>
                <summary class="flex flex-wrap items-center justify-between gap-2 p-3 cursor-pointer">
                    <span class="font-semibold">{{ $supplier }} <span class="font-normal text-gray-500">({{ $rows->count() }} invoice)</span></span>
                    <span>
                        @if($rows->max('overdue') > 0)
                            <span class="mr-3 text-xs" style="color:#dc2626">terlama {{ $rows->max('overdue') }} hari</span>
                        @endif
                        <strong>Rp {{ $money($rows->sum('outstanding')) }}</strong>
                    </span>
                </summary>
                <div class="overflow-x-auto border-t border-gray-200 dark:border-gray-700">
                    <table class="min-w-full text-left whitespace-nowrap">
                        <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                            <tr>
                                @foreach(['No. Transaksi', 'No. Urut', 'Tanggal', 'Cetak Faktur', 'Estimasi Bayar', 'Realisasi', 'Nilai Invoice', 'Nilai PPh', 'Jumlah Amount', 'Overdue'] as $heading)
                                    <th class="{{ $cell }}">{{ $heading }}</th>
                                @endforeach
                                @foreach($buckets as $label) <th class="{{ $cell }} text-right">{{ $label }}</th> @endforeach
                                @foreach(['Outstanding', 'No. Kwitansi', 'No. Invoice', 'Kurs', 'No. PO', 'No. Surat Jalan', 'Jenis PPh', 'Keterangan'] as $heading)
                                    <th class="{{ $cell }}">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($rows as $row)
                                <tr data-row class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="{{ $cell }}"><a href="{{ $row['url'] }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">{{ $row['transaction_number'] }}</a></td>
                                    @foreach(['queue_number', 'transaction_date', 'print_date', 'estimate_date', 'realization_date'] as $key)
                                        <td class="{{ $cell }}">{{ $row[$key] ?? '-' }}</td>
                                    @endforeach
                                    <td class="{{ $cell }} text-right">{{ $row['currency'] !== 'IDR' ? $row['currency'] : '' }} {{ $money($row['invoice_amount']) }}</td>
                                    <td class="{{ $cell }} text-right">{{ $money($row['pph_amount']) }}</td>
                                    <td class="{{ $cell }} text-right">{{ $money($row['amount']) }}</td>
                                    <td class="{{ $cell }} text-right" @if($row['overdue'] > 0) style="color:#dc2626;font-weight:600" @endif>{{ $row['overdue'] }}</td>
                                    @foreach(array_keys($buckets) as $key)
                                        <td class="{{ $cell }} text-right">{{ $row[$key] ? $money($row[$key]) : '-' }}</td>
                                    @endforeach
                                    <td class="{{ $cell }} text-right font-semibold">{{ $money($row['outstanding']) }}</td>
                                    <td class="{{ $cell }}">{{ $row['receipt_number'] ?: '-' }}</td>
                                    <td class="{{ $cell }}">{{ $row['invoice_number'] }}</td>
                                    <td class="{{ $cell }}">{{ $row['currency'] !== 'IDR' && $row['rate'] ? $money($row['rate']) : '-' }}</td>
                                    <td class="{{ $cell }}">{{ $row['purchase_orders'] ?: '-' }}</td>
                                    <td class="{{ $cell }}">{{ $row['delivery_notes'] ?: '-' }}</td>
                                    <td class="{{ $cell }}">{{ $row['pph_type'] ?? '-' }}</td>
                                    <td class="{{ $cell }}">{{ \Illuminate\Support\Str::limit($row['notes'], 60) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @empty
            <div class="{{ $card }} p-8 text-center text-gray-400">Tidak ada invoice outstanding.</div>
        @endforelse
    </div>

    <script>
        (function () {
            const groups = document.querySelectorAll('[data-group]');

            document.querySelectorAll('[data-all]').forEach((button) => button.addEventListener('click', () => {
                groups.forEach((group) => group.open = button.dataset.all === 'open');
            }));

            // Filters what is already on screen; the totals above do not change
            document.getElementById('search').addEventListener('input', (event) => {
                const keyword = event.target.value.trim().toLowerCase();
                groups.forEach((group) => {
                    const nameMatches = group.querySelector('summary').textContent.toLowerCase().includes(keyword);
                    let visible = 0;
                    group.querySelectorAll('[data-row]').forEach((row) => {
                        const show = !keyword || nameMatches || row.textContent.toLowerCase().includes(keyword);
                        row.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });
                    group.style.display = visible ? '' : 'none';
                    if (keyword) group.open = visible > 0;
                });
            });
        })();
    </script>
@endsection
