@extends('layouts.app')
@section('title', 'Realisasi '.$payment->voucher_number)
@section('content')
    @php
        $card = 'p-4 mb-4 bg-white dark:bg-gray-800 rounded-lg shadow';
        $input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
        $format = function ($value) { return \App\Models\InvoiceExchange::formatAmount($value); };
        $canPost = $record->canBePostedBy(auth()->user());
        $isOpen = $canPost && ! $record->posted_at;
        $account = $payment->supplierRekening;
        $details = [
            'No. Voucher' => $payment->voucher_number,
            'Tanggal' => $payment->payment_date->format('d/m/Y'),
            'Transaksi' => ucfirst($payment->method),
            'Bank' => optional($payment->bank)->name,
            'Mata Uang' => $payment->currency_code,
            'Supplier' => optional($payment->supplier)->nama,
            'Rekening Supplier' => $account ? $account->nama_bank.' - '.$account->nomor_rekening : '-',
            'Jenis Pembayaran' => config('payment.payment_types')[$payment->payment_type] ?? '-',
            'Estimasi Bayar' => $payment->estimate_date->format('d/m/Y'),
        ];
    @endphp
    <div class="w-full text-sm text-gray-900 dark:text-white">
        <div class="{{ $card }} flex flex-wrap items-start gap-8">
            {{-- Voucher approvals, copied for reference --}}
            @foreach($payment->getSteps() as $step)
                @php
                    $approval = $payment->approvals->firstWhere('step', $step);
                @endphp
                <div>
                    <span style="color:{{ $approval ? '#16a34a' : '#9ca3af' }}"><i class="{{ $approval ? 'fa-solid fa-square-check' : 'fa-regular fa-square' }}"></i></span>
                    <strong>{{ config('payment.step_labels')[$step] }}</strong>
                    @if($approval)
                        <div class="text-xs text-gray-500">{{ optional($approval->user)->name }}, {{ $approval->approved_at->format('d/m/Y H:i') }}</div>
                    @endif
                </div>
            @endforeach
            <div>
                <span style="color:{{ $record->posted_at ? '#16a34a' : '#9ca3af' }}"><i class="{{ $record->posted_at ? 'fa-solid fa-square-check' : 'fa-regular fa-square' }}"></i></span>
                <strong>Realisasi</strong>
                @if($record->posted_at)
                    <div class="text-xs text-gray-500">{{ optional($record->postedBy)->name }}, {{ $record->posted_at->format('d/m/Y H:i') }}</div>
                @endif
            </div>
        </div>

        <dl class="{{ $card }} grid gap-3 md:grid-cols-3">
            @foreach($details as $label => $value)
                <div><dt class="text-gray-500">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
            @endforeach
        </dl>

        <form id="postForm" method="POST" action="{{ route("realizations.$tier.post", $record) }}" data-confirm="Posting realisasi ini?" class="{{ $card }} grid gap-4 md:grid-cols-3">
            @csrf
            <label>Tanggal Realisasi <x-required />
                <x-date-input name="realization_date" required :value="old('realization_date', $record->realization_date ?? today())" :locked="! $isOpen" />
            </label>
            <label>Total Amount <input id="total" readonly value="{{ $format($payment->total_amount) }}" data-value="{{ (float) $payment->total_amount }}" class="{{ $input }}" style="opacity:.6"></label>
            <label>Biaya Admin <x-required />
                <input id="fee" name="admin_fee" inputmode="decimal" required value="{{ old('admin_fee', $format($record->admin_fee)) }}" @unless($isOpen) readonly @endunless class="{{ $input }}">
            </label>
            <label>Grand Total <input id="grand" readonly value="{{ $format($record->grand_total) }}" class="{{ $input }}" style="opacity:.6"></label>
            <label class="md:col-span-2">Keterangan <x-required />
                <textarea name="notes" rows="3" required @unless($isOpen) readonly @endunless class="{{ $input }}">{{ old('notes', $record->notes) }}</textarea>
            </label>
        </form>

        <div class="{{ $card }} overflow-x-auto">
            <table class="min-w-full text-left whitespace-nowrap">
                <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                    <tr>@foreach(['No. Transaksi', 'Pajak', 'No. Faktur Pajak', 'No. Kwitansi', 'No. Invoice', 'No. PO', 'Surat Jalan / BL', 'Invoice Amount', 'Amount PPh', 'Jumlah Amount'] as $heading)<th class="px-3 py-2">{{ $heading }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($payment->items as $item)
                        @php
                            $exchange = $item->invoiceExchange;
                            $texts = [
                                $exchange->transaction_number, $exchange->tax_type === 'pkp' ? 'PKP' : ($exchange->tax_type ? 'NON-PKP' : '-'),
                                $exchange->tax_invoice_number, $exchange->receipt_number, $exchange->invoice_number,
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
            <button type="button" onclick="location.href='{{ route("realizations.$tier.index") }}'" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Kembali</button>
            @if($isOpen)
                <button type="submit" form="postForm" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Posting</button>
            @endif
            @if($record->posted_at && $canPost)
                <form method="POST" action="{{ route("realizations.$tier.cancel", $record) }}" data-confirm="Batalkan posting realisasi?">
                    @csrf @method('DELETE')
                    <button class="px-5 py-2.5 text-red-600">Batalkan Posting</button>
                </form>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const fee = document.getElementById('fee');
            const total = Number(document.getElementById('total').dataset.value);
            const format = (number) => number.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 6 });

            fee.addEventListener('input', () => {
                document.getElementById('grand').value = format(total + (Number(fee.value.replace(/,/g, '')) || 0));
            });
        })();
    </script>
    <x-confirm-modal />
@endsection
