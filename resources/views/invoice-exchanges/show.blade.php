@extends('layouts.app')
@section('title', $settings['label'].' '.$record->transaction_number)
@section('content')
    @php
        $card = 'p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow';
        $stepKeys = array_keys($settings['steps']);
        $done = $record->current_step ? array_search($record->current_step, $stepKeys) + 1 : 0;
        $isAdmin = auth()->user()->isAdministrator();
        $account = $record->supplierRekening;
        $details = [
            'No. Urut' => $record->queue_number,
            'No. Transaksi' => $record->transaction_number,
            'Jenis' => $record->office === 'ho' ? 'HO' : ucfirst((string) $record->office),
            'Tanggal' => $record->transaction_date->format('d/m/Y'),
            'Tanggal Cetak Faktur' => $record->invoice_print_date->format('d/m/Y'),
            'Estimasi Bayar' => optional($record->payment_estimate_date)->format('d/m/Y'),
            'Supplier' => optional($record->supplier)->nama,
            'No. Rekening' => $account ? $account->nama_bank.' - '.$account->nomor_rekening : null,
            'Pajak' => ['pkp' => 'PKP', 'non_pkp' => 'NON-PKP'][$record->tax_type] ?? null,
            'No. Faktur Pajak' => $record->tax_invoice_number,
            'No. Kwitansi' => $record->receipt_number,
            'No. Invoice' => $record->invoice_number,
            'Nilai Invoice' => trim($record->currency.' '.\App\Models\InvoiceExchange::formatAmount($record->invoice_amount)),
            'Jenis PPh' => config('invoice_exchange.pph_types')[$record->pph_type] ?? null,
            'Nilai PPh' => $record->pph_type ? \App\Models\InvoiceExchange::formatAmount($record->pph_amount) : null,
            'Keterangan' => $record->notes,
            'No. PO' => $record->purchaseOrders->pluck('po_number')->implode(', '),
            $settings['delivery_label'] => $record->deliveryNotes->pluck('delivery_note_number')->implode(', '),
        ];
    @endphp

    <div class="w-full text-sm text-gray-900 dark:text-white">
        <div class="{{ $card }}">
            <div class="mb-3 font-semibold">Status: {{ $record->getStatusLabelFor($settings['steps'], auth()->user()) }}</div>
            <ol class="flex overflow-x-auto pb-2">
                @foreach($record->visibleSteps($settings['steps'], auth()->user()) as $step => $label)
                    @php
                        $approval = $record->approvals->firstWhere('step', $step);
                        $canApprove = $record->canApproveStep($settings['steps'], $step, auth()->user());
                        $circle = $approval
                            ? 'background:#16a34a;color:#fff'
                            : ($canApprove ? 'background:#2563eb;color:#fff' : 'background:#9ca3af;color:#fff');
                    @endphp
                    <li class="flex-1 text-center" style="min-width: 72px">
                        <div class="flex items-center py-1">
                            <div style="height:2px;background:{{ $approval ? '#16a34a' : '#9ca3af' }}" class="flex-1 {{ $loop->first ? 'invisible' : '' }}"></div>
                            <span style="{{ $circle }}" class="flex shrink-0 items-center justify-center w-8 h-8 rounded-full text-sm font-semibold">{{ $loop->iteration }}</span>
                            <div style="height:2px;background:{{ $approval ? '#16a34a' : '#9ca3af' }}" class="flex-1 {{ $loop->last ? 'invisible' : '' }}"></div>
                        </div>
                        <div class="px-1 mt-1 text-xs font-medium {{ $approval ? 'text-green-700 dark:text-green-400' : '' }}">{{ $label }}</div>
                        @if($approval)
                            <div class="px-1 text-xs text-gray-500 dark:text-gray-400">{{ optional($approval->user)->name }}<br>{{ $approval->approved_at->format('d/m/y H:i') }}</div>
                        @elseif($canApprove)
                            <form method="POST" action="{{ route("invoice-exchanges.$type.approve", $record) }}" class="mt-1">
                                @csrf
                                <input type="hidden" name="step" value="{{ $step }}">
                                <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-xs px-2 py-1">Centang</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ol>
            @if($record->canCancelStep($settings['steps'], auth()->user()))
                <form method="POST" action="{{ route("invoice-exchanges.$type.cancel-approval", $record) }}" data-confirm="Batalkan tahapan terakhir?">
                    @csrf @method('DELETE')
                    <button class="mt-2 text-red-600 hover:underline">Batalkan tahapan terakhir</button>
                </form>
            @endif
        </div>

        @include('invoice-exchanges._tax-change')

        <dl class="{{ $card }} grid gap-3 md:grid-cols-2">
            @foreach($details as $label => $value)
                @if(filled($value))
                    <div><dt class="text-gray-500">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
                @endif
            @endforeach
            <x-attachment-row label="Attachment Invoice" :name="$record->getAttachmentName('invoice')" :url="route('invoice-exchanges.'.$type.'.file', [$record, 'invoice'])" />
            @if($record->tax_invoice_file)
                <x-attachment-row label="Attachment Pajak" :name="$record->getAttachmentName('tax')" :url="route('invoice-exchanges.'.$type.'.file', [$record, 'tax'])" />
            @endif
        </dl>

        <div class="flex gap-3">
            <button type="button" onclick="location.href='{{ route("invoice-exchanges.$type.index") }}'" class="px-5 py-2.5 font-medium rounded-lg bg-gray-500 hover:bg-gray-600 text-white">Kembali</button>
            @canmenu("invoice-exchanges.$type.index", 'edit', true)
                <button type="button" onclick="location.href='{{ route("invoice-exchanges.$type.edit", $record) }}'" class="px-5 py-2.5 font-medium rounded-lg text-on-primary bg-primary-500 hover:bg-primary-400">Edit</button>
            @endcanmenu
        </div>
    </div>
    <x-confirm-modal />
@endsection