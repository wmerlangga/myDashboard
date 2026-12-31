@extends('layouts.app')
@section('title', $record->voucher_number)
@section('content')
    @php
        $user = auth()->user();
        $card = 'p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow';
        $format = function ($value) { return \App\Models\InvoiceExchange::formatAmount($value); };
        $account = $record->supplierRekening;
        $details = [
            'No. Voucher' => $record->voucher_number,
            'Tanggal' => $record->payment_date->format('d/m/Y'),
            'Transaksi' => ucfirst($record->method),
            'Bank' => optional($record->bank)->name,
            'Mata Uang' => $record->currency_code,
            'Supplier' => optional($record->supplier)->nama,
            'Rekening Supplier' => $account ? $account->nama_bank.' - '.$account->nomor_rekening : '-',
            'Jenis Pembayaran' => config('payment.payment_types')[$record->payment_type] ?? '-',
            'Estimasi Bayar' => $record->estimate_date->format('d/m/Y'),
            'Total Amount' => $record->currency_code.' '.$format($record->total_amount),
            'Total dalam Rupiah' => $format($record->total_idr),
            'Keterangan' => $record->notes,
        ];
    @endphp
    <div class="w-full text-sm text-gray-900 dark:text-white">
        <div class="{{ $card }} flex flex-wrap items-start gap-8">
            @foreach($record->getSteps() as $step)
                @php
                    $approval = $record->approvals->firstWhere('step', $step);
                @endphp
                <div>
                    <span style="color:{{ $approval ? '#16a34a' : '#9ca3af' }}"><i class="{{ $approval ? 'fa-solid fa-square-check' : 'fa-regular fa-square' }}"></i></span>
                    <strong>{{ config('payment.step_labels')[$step] }}</strong>
                    @if($approval)
                        <div class="text-xs text-gray-500">{{ optional($approval->user)->name }}, {{ $approval->approved_at->format('d/m/Y H:i') }}</div>
                    @elseif($record->getNextStep() === $step && $record->canPost($user, $step))
                        <form method="POST" action="{{ route("payments.$tier.approve", $record) }}" class="mt-1">
                            @csrf
                            <input type="hidden" name="step" value="{{ $step }}">
                            <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-xs px-3 py-1.5">Centang</button>
                        </form>
                    @endif
                </div>
            @endforeach
            @php
                $posted = optional($record->realization)->posted_at;
            @endphp
            <div>
                <span style="color:{{ $posted ? '#16a34a' : '#9ca3af' }}"><i class="{{ $posted ? 'fa-solid fa-square-check' : 'fa-regular fa-square' }}"></i></span>
                <strong>Realisasi</strong>
                <div class="text-xs text-gray-500">{{ $posted ? $posted->format('d/m/Y H:i') : 'Dari modul Realisasi' }}</div>
            </div>
        </div>

        <dl class="{{ $card }} grid gap-3 md:grid-cols-3">
            @foreach($details as $label => $value)
                <div><dt class="text-gray-500">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
            @endforeach
        </dl>

        <div class="{{ $card }} overflow-x-auto">
            <table class="min-w-full text-left whitespace-nowrap">
                <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                    <tr>@foreach(['No. Transaksi', 'No. Faktur Pajak', 'No. Kwitansi', 'No. Invoice', 'No. PO', 'Surat Jalan / BL', 'Invoice Amount', 'Amount PPh', 'Jumlah Amount'] as $heading)<th class="px-3 py-2">{{ $heading }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($record->items as $item)
                        @php
                            $exchange = $item->invoiceExchange;
                            $texts = [
                                $exchange->transaction_number, $exchange->tax_invoice_number, $exchange->receipt_number, $exchange->invoice_number,
                                $exchange->purchaseOrders->pluck('po_number')->implode(', '), $exchange->deliveryNotes->pluck('delivery_note_number')->implode(', '),
                            ];
                        @endphp
                        <tr>
                            @foreach($texts as $value)
                                <td class="px-3 py-2">{{ $value }}</td>
                            @endforeach
                            @foreach([$item->invoice_amount, $item->pph_amount, $item->amount] as $value)
                                <td class="px-3 py-2 text-right">{{ $format($value) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="button" onclick="location.href='{{ route("payments.$tier.index") }}'" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Kembali</button>
            @if(! $record->current_step)
                @canmenu("payments.$tier.index", 'edit', true)
                    <button type="button" onclick="location.href='{{ route("payments.$tier.edit", $record) }}'" class="px-5 py-2.5 rounded-lg text-on-primary bg-primary-500 hover:bg-primary-400">Edit</button>
                @endcanmenu
                @canmenu("payments.$tier.index", 'delete', true)
                    <form method="POST" action="{{ route("payments.$tier.destroy", $record) }}" data-confirm="Yakin hapus voucher ini?">
                        @csrf @method('DELETE')
                        <button class="px-5 py-2.5 rounded-lg" style="background:#dc2626;color:#fff">Hapus</button>
                    </form>
                @endcanmenu
            @elseif($record->canPost($user, $record->current_step))
                <form method="POST" action="{{ route("payments.$tier.cancel-approval", $record) }}" data-confirm="Batalkan tahapan terakhir?">
                    @csrf @method('DELETE')
                    <button class="px-5 py-2.5 text-red-600">Batalkan tahapan terakhir</button>
                </form>
            @endif
        </div>
    </div>
    <x-confirm-modal />
@endsection
