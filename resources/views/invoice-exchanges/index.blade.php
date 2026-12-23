@extends('layouts.app')
@section('title', $settings['label'])
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <form method="GET" class="flex gap-2">
            <input name="search" value="{{ $search }}" placeholder="Cari nomor, invoice, supplier..." class="w-72 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <button class="px-4 py-2 text-sm rounded-lg border border-gray-300 text-gray-700 dark:text-gray-300 dark:border-gray-600">Cari</button>
        </form>
        @canmenu("invoice-exchanges.$type.index", 'add', true)
            <a href="{{ route("invoice-exchanges.$type.create") }}" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-4 py-2">+ Tambah</a>
        @endcanmenu
    </div>

    <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="min-w-full text-sm text-left text-gray-900 dark:text-white">
            <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                <tr>
                    @foreach(['No. Transaksi', 'Tanggal', 'Supplier', 'No. Invoice', 'Nilai', 'Status', 'Aksi'] as $heading)
                        <th class="px-4 py-3 whitespace-nowrap">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                @forelse($records as $record)
                    <tr class="whitespace-nowrap">
                        <td class="px-4 py-3">
                            <a href="{{ route("invoice-exchanges.$type.show", $record) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">{{ $record->transaction_number }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $record->transaction_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ optional($record->supplier)->nama }}</td>
                        <td class="px-4 py-3">{{ $record->invoice_number }}</td>
                        <td class="px-4 py-3">{{ $record->currency }} {{ \App\Models\InvoiceExchange::formatAmount($record->invoice_amount) }}</td>
                        <td class="px-4 py-3">{{ $record->getStatusLabelFor($settings['steps'], auth()->user()) }}</td>
                        <td class="px-4 py-3 space-x-2">
                            @canmenu("invoice-exchanges.$type.index", 'edit', true)
                                <a href="{{ route("invoice-exchanges.$type.edit", $record) }}" class="text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                            @endcanmenu
                            @canmenu("invoice-exchanges.$type.index", 'delete', true)
                                <form action="{{ route("invoice-exchanges.$type.destroy", $record) }}" method="POST" class="inline" data-confirm="Yakin hapus data ini?">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endcanmenu
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $records->links() }}</div>
    <x-confirm-modal />
@endsection
