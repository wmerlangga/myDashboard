<?php

namespace App\Services;

use App\Models\InvoiceExchange;
use App\Models\Realization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RealizationService
{
    // Posting ticks "Realisasi" on the voucher and on every Tukar Faktur in it
    public function post(Realization $realization, array $data, User $user): void
    {
        DB::transaction(function () use ($realization, $data, $user) {
            $record = Realization::lockForUpdate()->findOrFail($realization->id);

            if ($record->posted_at) {
                $this->fail('Sudah diposting.');
            }

            foreach ($record->payment->items as $item) {
                $exchange = $this->lockExchange($item->invoice_exchange_id, 'payment_process');
                $exchange->approvals()->create(['step' => 'realization', 'user_id' => $user->id, 'approved_at' => now()]);
                $exchange->update(['current_step' => 'realization']);
            }

            $record->update($data + [
                'grand_total' => $record->payment->total_amount + $data['admin_fee'],
                'posted_by' => $user->id,
                'posted_at' => now(),
            ]);
        });
    }

    public function cancelPosting(Realization $realization): void
    {
        DB::transaction(function () use ($realization) {
            $record = Realization::lockForUpdate()->findOrFail($realization->id);

            if (! $record->posted_at) {
                $this->fail('Belum diposting.');
            }

            foreach ($record->payment->items as $item) {
                $exchange = $this->lockExchange($item->invoice_exchange_id, 'realization');
                $exchange->approvals()->where('step', 'realization')->delete();
                $exchange->update(['current_step' => 'payment_process']);
            }

            $record->update(['posted_by' => null, 'posted_at' => null]);
        });
    }

    private function lockExchange(int $id, string $expectedStep): InvoiceExchange
    {
        $exchange = InvoiceExchange::lockForUpdate()->find($id);

        if (! $exchange || $exchange->current_step !== $expectedStep) {
            $this->fail('Ada Tukar Faktur yang sudah berubah tahap atau dihapus, proses dibatalkan.');
        }

        return $exchange;
    }

    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['realization' => $message]);
    }
}
