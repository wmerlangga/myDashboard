@extends('layouts.app')
@section('title', 'Realisasi '.($tier === 'low' ? '<= 50 Jt' : '> 50 Jt'))
@section('content')
    <form method="GET" class="flex gap-2 mb-4">
        <input name="search" value="{{ $search }}" placeholder="Cari no. voucher..." class="w-72 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        <button class="px-4 py-2 text-sm rounded-lg border border-gray-300 text-gray-700 dark:text-gray-300 dark:border-gray-600">Cari</button>
    </form>
    <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="min-w-full text-sm text-left text-gray-900 dark:text-white">
            <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                <tr>@foreach(['No. Voucher', 'Supplier', 'Estimasi Bayar', 'Grand Total', 'Tanggal Realisasi', 'Status'] as $heading)<th class="px-4 py-3">{{ $heading }}</th>@endforeach</tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                @forelse($records as $record)
                    <tr class="whitespace-nowrap">
                        <td class="px-4 py-3"><a href="{{ route("realizations.$tier.show", $record) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">{{ $record->payment->voucher_number }}</a></td>
                        <td class="px-4 py-3">{{ optional($record->payment->supplier)->nama }}</td>
                        <td class="px-4 py-3">{{ $record->payment->estimate_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $record->payment->currency_code }} {{ \App\Models\InvoiceExchange::formatAmount($record->grand_total) }}</td>
                        <td class="px-4 py-3">{{ optional($record->realization_date)->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $record->posted_at ? 'Sudah diposting' : 'Belum diposting' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $records->links() }}</div>
@endsection
