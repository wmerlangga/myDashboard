<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\InvoiceExchange;
use App\Models\InvoiceExchangeApproval;
use App\Models\PaymentItem;
use App\Models\Realization;
use Carbon\Carbon;

class OutstandingReportService
{
    public const BUCKETS = [
        'current' => 'Normal', 'days30' => '1 - 30', 'days60' => '31 - 60', 'days120' => '61 - 120', 'over120' => '> 120',
    ];

    // Invoices up to the date that were not realized yet on that date
    public function getRows(Carbon $asOf, array $filters)
    {
        $realizedIds = InvoiceExchangeApproval::where('step', 'realization')
            ->where('approved_at', '<=', $asOf->copy()->endOfDay())
            ->pluck('invoice_exchange_id');

        $records = InvoiceExchange::with('supplier', 'purchaseOrders', 'deliveryNotes')
            ->whereDate('transaction_date', '<=', $asOf->toDateString())
            ->whereNotIn('id', $realizedIds)
            ->when($filters['supplier_id'] ?? null, function ($query, $supplierId) {
                $query->where('supplier_id', $supplierId);
            })
            ->when($filters['type'] ?? null, function ($query, $type) {
                $query->where('type', $type);
            })
            ->orderBy('transaction_date')
            ->get();

        $realizationDates = $this->getRealizationDates($records->pluck('id')->all());
        $rates = [];

        return $records->map(function ($record) use ($asOf, $realizationDates, &$rates) {
            $currency = $record->currency ?: 'IDR';
            if (! array_key_exists($currency, $rates)) {
                $rates[$currency] = Currency::getSellRate($currency, $asOf->toDateString());
            }

            // Import and CBD have no payment estimate, so the invoice print date is used
            $dueDate = $record->payment_estimate_date ?: $record->invoice_print_date;
            $overdue = max(0, $dueDate->copy()->startOfDay()->diffInDays($asOf->copy()->startOfDay(), false));
            $amount = (float) $record->invoice_amount - (float) $record->pph_amount;
            $rate = $rates[$currency];
            $outstanding = $rate === null ? 0 : round($amount * $rate, 2);

            $row = [
                'supplier' => optional($record->supplier)->nama ?? '-',
                'queue_number' => $record->queue_number,
                'transaction_number' => $record->transaction_number,
                'url' => route("invoice-exchanges.{$record->type}.show", $record->id),
                'transaction_date' => $record->transaction_date->format('d/m/Y'),
                'print_date' => $record->invoice_print_date->format('d/m/Y'),
                'estimate_date' => optional($record->payment_estimate_date)->format('d/m/Y'),
                'realization_date' => $realizationDates[$record->id] ?? null,
                'invoice_amount' => (float) $record->invoice_amount,
                'pph_amount' => (float) $record->pph_amount,
                'amount' => $amount,
                'currency' => $currency,
                'rate' => $rate,
                'overdue' => $overdue,
                'outstanding' => $outstanding,
                'receipt_number' => $record->receipt_number,
                'invoice_number' => $record->invoice_number,
                'purchase_orders' => $record->purchaseOrders->pluck('po_number')->implode(', '),
                'delivery_notes' => $record->deliveryNotes->pluck('delivery_note_number')->implode(', '),
                'pph_type' => config('invoice_exchange.pph_types')[$record->pph_type] ?? null,
                'notes' => $record->notes,
            ];

            $bucket = $this->getBucket($overdue);
            foreach (array_keys(self::BUCKETS) as $key) {
                $row[$key] = $key === $bucket ? $outstanding : 0;
            }

            return $row;
        });
    }

    // Totals are in Rupiah
    public function getTotals($rows): array
    {
        $totals = ['count' => $rows->count(), 'outstanding' => $rows->sum('outstanding')];
        $totals['overdue_amount'] = $rows->where('overdue', '>', 0)->sum('outstanding');

        foreach (array_keys(self::BUCKETS) as $key) {
            $totals[$key] = $rows->sum($key);
        }

        return $totals;
    }

    private function getBucket(int $overdue): string
    {
        if ($overdue <= 0) {
            return 'current';
        }
        if ($overdue <= 30) {
            return 'days30';
        }
        if ($overdue <= 60) {
            return 'days60';
        }

        return $overdue <= 120 ? 'days120' : 'over120';
    }

    // Separate queries instead of SQL joins
    private function getRealizationDates(array $exchangeIds): array
    {
        $items = PaymentItem::whereIn('invoice_exchange_id', $exchangeIds)->get(['invoice_exchange_id', 'payment_id']);
        $dates = Realization::whereIn('payment_id', $items->pluck('payment_id'))->whereNotNull('posted_at')->get()->keyBy('payment_id');
        $result = [];

        foreach ($items as $item) {
            if (isset($dates[$item->payment_id])) {
                $result[$item->invoice_exchange_id] = $dates[$item->payment_id]->realization_date->format('d/m/Y');
            }
        }

        return $result;
    }
}
