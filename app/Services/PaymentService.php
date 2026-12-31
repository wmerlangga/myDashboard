<?php

namespace App\Services;

use App\Models\InvoiceExchange;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Realization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    // Invoice exchanges that are ready to be paid and not held by another voucher
    public function getAvailableTransactions(?int $exceptPaymentId = null)
    {
        return InvoiceExchange::with('supplier', 'purchaseOrders', 'deliveryNotes')
            ->where(function ($query) {
                foreach (config('payment.ready_steps') as $type => $step) {
                    $query->orWhere(function ($q) use ($type, $step) {
                        $q->where('type', $type)->where('current_step', $step);
                    });
                }
            })
            ->whereNotIn('id', $this->getHeldTransactionIds($exceptPaymentId))
            ->orderBy('transaction_number')
            ->get();
    }

    // Call inside a transaction: locks the rows and returns them when all are still valid
    public function getLockedTransactions(array $ids, int $supplierId, string $currency, ?int $exceptPaymentId = null)
    {
        $records = InvoiceExchange::lockForUpdate()->whereIn('id', $ids)->get();
        $held = $this->getHeldTransactionIds($exceptPaymentId)->all();

        $invalid = $records->count() !== count($ids) || $records->contains(function ($record) use ($supplierId, $currency, $held) {
            return (config('payment.ready_steps')[$record->type] ?? '') !== $record->current_step
                || (int) $record->supplier_id !== $supplierId
                || ($record->currency ?: 'IDR') !== $currency
                || in_array($record->id, $held);
        });

        if ($invalid) {
            $this->fail('Ada transaksi yang tidak cocok dengan supplier atau mata uang, atau sudah tidak siap bayar.');
        }

        return $records;
    }

    public function approve(Payment $payment, string $step, User $user): void
    {
        DB::transaction(function () use ($payment, $step, $user) {
            $record = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($record->getNextStep() !== $step || ! $record->canPost($user, $step)) {
                $this->fail('Tahap ini belum bisa atau tidak boleh Anda centang.');
            }

            $steps = $record->getSteps();
            if ($step === end($steps)) {
                foreach ($record->items as $item) {
                    $exchange = $this->lockExchange($item->invoice_exchange_id);
                    $this->ensureStep($exchange, config('payment.ready_steps')[$exchange->type]);
                    $exchange->approvals()->create(['step' => 'payment_process', 'user_id' => $user->id, 'approved_at' => now()]);
                    $exchange->update(['current_step' => 'payment_process']);
                }

                Realization::createFromPayment($record);
            }

            $record->approvals()->create(['step' => $step, 'user_id' => $user->id, 'approved_at' => now()]);
            $record->update(['current_step' => $step]);
        });
    }

    public function cancelLastStep(Payment $payment, User $user): void
    {
        DB::transaction(function () use ($payment, $user) {
            $record = Payment::lockForUpdate()->findOrFail($payment->id);
            $steps = $record->getSteps();
            $current = array_search($record->current_step, $steps);

            if ($current === false || ! $record->canPost($user, $record->current_step)) {
                $this->fail('Tahap ini tidak bisa Anda batalkan.');
            }

            if ($record->current_step === end($steps)) {
                $realizations = Realization::where('payment_id', $record->id)->lockForUpdate()->get();

                if ($realizations->contains(function ($realization) {
                    return $realization->posted_at !== null;
                })) {
                    $this->fail('Realisasi sudah diposting, batalkan posting realisasi dulu.');
                }

                $realizations->each->delete();

                foreach ($record->items as $item) {
                    $exchange = $this->lockExchange($item->invoice_exchange_id);
                    $this->ensureStep($exchange, 'payment_process');
                    $exchange->approvals()->where('step', 'payment_process')->delete();
                    $exchange->update(['current_step' => config('payment.ready_steps')[$exchange->type]]);
                }
            }

            $record->approvals()->where('step', $record->current_step)->delete();
            $record->update(['current_step' => $current > 0 ? $steps[$current - 1] : null]);
        });
    }

    private function getHeldTransactionIds(?int $exceptPaymentId)
    {
        $paymentIds = Payment::when($exceptPaymentId, function ($query) use ($exceptPaymentId) {
            $query->where('id', '!=', $exceptPaymentId);
        })->pluck('id');

        return PaymentItem::whereIn('payment_id', $paymentIds)->pluck('invoice_exchange_id');
    }

    private function lockExchange(int $id): InvoiceExchange
    {
        $exchange = InvoiceExchange::lockForUpdate()->find($id);

        if (! $exchange) {
            $this->fail('Ada transaksi Tukar Faktur yang sudah dihapus.');
        }

        return $exchange;
    }

    private function ensureStep(InvoiceExchange $exchange, string $step): void
    {
        if ($exchange->current_step !== $step) {
            $this->fail("Transaksi {$exchange->transaction_number} sudah berubah tahap, proses dibatalkan.");
        }
    }

    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
