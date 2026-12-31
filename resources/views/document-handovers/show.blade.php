@extends('layouts.app')
@section('title', $settings['label'].' '.$record->handover_number)
@section('content')
    @php
        $user = auth()->user();
        $isSender = $record->canActAs($user, 'sender');
        $isReceiver = $record->canActAs($user, 'receiver');
        $canReceive = $isReceiver && $record->handed_over_at && ! $record->received_at;
        $card = 'p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow';
        $primary = 'text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5';
        $format = function ($value) { return \App\Models\InvoiceExchange::formatAmount($value); };
        $totals = [];
        $statuses = [
            'Serah' => [$record->handed_over_at, optional($record->handedOverBy)->name],
            'Terima' => [$record->received_at, optional($record->receivedBy)->name],
        ];
    @endphp
    <div class="w-full text-sm text-gray-900 dark:text-white">
        <div class="{{ $card }} flex flex-wrap gap-6">
            @foreach($statuses as $label => [$time, $name])
                <div>
                    <span style="{{ $time ? 'color:#16a34a' : 'color:#9ca3af' }}"><i class="{{ $time ? 'fa-solid fa-square-check' : 'fa-regular fa-square' }}"></i></span>
                    <strong>{{ $label }}</strong>
                    @if($time) <div class="text-xs text-gray-500">{{ $name }}, {{ $time->format('d/m/Y H:i') }}</div> @endif
                </div>
            @endforeach
            <div>
                <span style="{{ $record->isClosed() ? 'color:#16a34a' : 'color:#9ca3af' }}"><i class="{{ $record->isClosed() ? 'fa-solid fa-square-check' : 'fa-regular fa-square' }}"></i></span>
                <strong>Closed</strong>
            </div>
        </div>

        <div class="{{ $card }}">
            <div>Nomor: <strong>{{ $record->handover_number }}</strong></div>
            <div>Tanggal: <strong>{{ $record->handover_date->format('d/m/Y') }}</strong></div>
            <div style="white-space:pre-line">Keterangan: {{ $record->notes }}</div>
        </div>

        <form id="receiveForm" method="POST" action="{{ route("document-handovers.$direction.receive", $record) }}" data-confirm="Terima dokumen yang dicentang Ok?">
            @csrf
        </form>
        <div class="{{ $card }} overflow-x-auto">
            <table class="min-w-full text-left whitespace-nowrap">
                <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                    <tr>
                        @foreach(['Status', 'No. Transaksi', 'No. Invoice', 'Surat Jalan / BL', 'Supplier', 'Amount Invoice', 'Amount PPh', 'Jumlah Amount'] as $heading)
                            <th class="px-3 py-2">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($record->items as $item)
                        @php
                            $exchange = $item->invoiceExchange;
                            $currency = $exchange->currency ?: 'IDR';
                            $total = $exchange->invoice_amount - $exchange->pph_amount;
                            $totals[$currency] = ($totals[$currency] ?? 0) + $total;
                        @endphp
                        <tr>
                            <td class="px-3 py-2">
                                <label><input type="checkbox" form="receiveForm" name="ok_items[]" value="{{ $item->id }}" @if($item->is_ok) checked @endif @unless($canReceive) disabled @endunless> Ok</label>
                            </td>
                            <td class="px-3 py-2">{{ $exchange->transaction_number }}</td>
                            <td class="px-3 py-2">{{ $exchange->invoice_number }}</td>
                            <td class="px-3 py-2">{{ $exchange->deliveryNotes->pluck('delivery_note_number')->implode(', ') }}</td>
                            <td class="px-3 py-2">{{ optional($exchange->supplier)->nama }}</td>
                            <td class="px-3 py-2 text-right">{{ $format($exchange->invoice_amount) }}</td>
                            <td class="px-3 py-2 text-right">{{ $format($exchange->pph_amount ?: 0) }}</td>
                            <td class="px-3 py-2 text-right">{{ $format($total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-3 text-right font-semibold">
                @foreach($totals as $currency => $value) <div>Total {{ $currency }} {{ $format($value) }}</div> @endforeach
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="button" onclick="location.href='{{ route("document-handovers.$direction.index") }}'" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Kembali</button>

            @if(! $record->handed_over_at && $isSender)
                @canmenu("document-handovers.$direction.index", 'edit', true)
                    <button type="button" onclick="location.href='{{ route("document-handovers.$direction.edit", $record) }}'" class="{{ $primary }}">Edit</button>
                @endcanmenu
                @canmenu("document-handovers.$direction.index", 'delete', true)
                    <form method="POST" action="{{ route("document-handovers.$direction.destroy", $record) }}" data-confirm="Yakin hapus data ini?">
                        @csrf @method('DELETE')
                        <button class="px-5 py-2.5 rounded-lg" style="background:#dc2626;color:#fff">Hapus</button>
                    </form>
                @endcanmenu
                <form method="POST" action="{{ route("document-handovers.$direction.hand-over", $record) }}" data-confirm="Serahkan semua dokumen ini?">
                    @csrf
                    <button class="{{ $primary }}">Serah</button>
                </form>
            @endif

            @if($record->handed_over_at && ! $record->received_at && $isSender)
                <form method="POST" action="{{ route("document-handovers.$direction.cancel-hand-over", $record) }}" data-confirm="Batalkan serah?">
                    @csrf @method('DELETE')
                    <button class="px-5 py-2.5 text-red-600">Batalkan Serah</button>
                </form>
            @endif

            @if($canReceive)
                <button type="submit" form="receiveForm" class="{{ $primary }}">Terima</button>
            @endif

            @if($record->received_at && $isReceiver)
                <form method="POST" action="{{ route("document-handovers.$direction.cancel-receipt", $record) }}" data-confirm="Batalkan terima?">
                    @csrf @method('DELETE')
                    <button class="px-5 py-2.5 text-red-600">Batalkan Terima</button>
                </form>
            @endif
        </div>
    </div>
    <x-confirm-modal />
@endsection
