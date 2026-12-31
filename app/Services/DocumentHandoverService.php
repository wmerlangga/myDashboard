<?php

namespace App\Services;

use App\Models\DocumentHandover;
use App\Models\DocumentHandoverItem;
use App\Models\InvoiceExchange;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentHandoverService
{
    // Invoice exchanges that are on the right step and not held by another handover
    public function getAvailableTransactions(string $direction, ?int $exceptHandoverId = null)
    {
        $eligible = config("document_handover.directions.$direction.eligible");

        return InvoiceExchange::with('supplier', 'deliveryNotes')
            ->where(function ($query) use ($eligible) {
                foreach ($eligible as $type => $step) {
                    $query->orWhere(function ($q) use ($type, $step) {
                        $q->where('type', $type)->where('current_step', $step);
                    });
                }
            })
            ->whereNotIn('id', $this->getHeldTransactionIds($direction, $exceptHandoverId))
            ->orderBy('transaction_number')
            ->get();
    }

    // Call inside a transaction: locks the rows, then checks they are still available
    public function ensureAvailable(string $direction, array $ids, ?int $exceptHandoverId = null): void
    {
        $records = InvoiceExchange::lockForUpdate()->whereIn('id', $ids)->get();
        $eligible = config("document_handover.directions.$direction.eligible");
        $held = $this->getHeldTransactionIds($direction, $exceptHandoverId)->all();

        $invalid = $records->count() !== count($ids) || $records->contains(function ($record) use ($eligible, $held) {
            return ($eligible[$record->type] ?? '') !== $record->current_step || in_array($record->id, $held);
        });

        if ($invalid) {
            $this->fail('Ada transaksi yang sudah tidak memenuhi syarat. Muat ulang halaman.');
        }
    }

    public function handOver(DocumentHandover $handover, User $user): void
    {
        DB::transaction(function () use ($handover, $user) {
            $record = $this->lock($handover);

            if ($record->handed_over_at) {
                $this->fail('Dokumen ini sudah diserahkan.');
            }

            $settings = $record->getSettings();

            foreach ($record->items as $item) {
                $exchange = $this->lockExchange($item);
                $this->moveForward($exchange, $settings['eligible'][$exchange->type], $settings['handover_step'], $user);
            }

            $record->update(['handed_over_by' => $user->id, 'handed_over_at' => now()]);
        });
    }

    public function cancelHandOver(DocumentHandover $handover): void
    {
        DB::transaction(function () use ($handover) {
            $record = $this->lock($handover);

            if (! $record->handed_over_at || $record->received_at) {
                $this->fail('Serah tidak bisa dibatalkan.');
            }

            $settings = $record->getSettings();

            foreach ($record->items as $item) {
                $exchange = $this->lockExchange($item);
                $this->moveBack($exchange, $settings['handover_step'], $settings['eligible'][$exchange->type]);
            }

            $record->update(['handed_over_by' => null, 'handed_over_at' => null]);
        });
    }

    // Documents that are not OK lose the handover tick and can join a new handover
    public function receive(DocumentHandover $handover, array $okItemIds, User $user): void
    {
        DB::transaction(function () use ($handover, $okItemIds, $user) {
            $record = $this->lock($handover);

            if (! $record->handed_over_at || $record->received_at) {
                $this->fail('Dokumen belum diserahkan atau sudah diterima.');
            }

            $settings = $record->getSettings();

            foreach ($record->items as $item) {
                $exchange = $this->lockExchange($item);
                $isOk = in_array($item->id, $okItemIds);

                if ($isOk) {
                    $this->moveForward($exchange, $settings['handover_step'], $settings['receive_step'], $user);
                } else {
                    $this->moveBack($exchange, $settings['handover_step'], $settings['eligible'][$exchange->type]);
                }

                $item->update(['is_ok' => $isOk]);
            }

            $record->update(['received_by' => $user->id, 'received_at' => now()]);
        });
    }

    public function cancelReceipt(DocumentHandover $handover, User $user): void
    {
        DB::transaction(function () use ($handover, $user) {
            $record = $this->lock($handover);

            if (! $record->received_at) {
                $this->fail('Dokumen belum diterima.');
            }

            $settings = $record->getSettings();

            // Rejected documents must still be free before they come back
            $rejected = $record->items->where('is_ok', false)->pluck('invoice_exchange_id')->all();
            if ($rejected) {
                $this->ensureAvailable($record->direction, $rejected, $record->id);
            }

            foreach ($record->items as $item) {
                $exchange = $this->lockExchange($item);

                if ($item->is_ok) {
                    $this->moveBack($exchange, $settings['receive_step'], $settings['handover_step']);
                } else {
                    $this->moveForward($exchange, $settings['eligible'][$exchange->type], $settings['handover_step'], $record->handedOverBy ?? $user);
                }

                $item->update(['is_ok' => null]);
            }

            $record->update(['received_by' => null, 'received_at' => null]);
        });
    }

    private function getHeldTransactionIds(string $direction, ?int $exceptHandoverId)
    {
        $handoverIds = DocumentHandover::where('direction', $direction)
            ->when($exceptHandoverId, function ($query) use ($exceptHandoverId) {
                $query->where('id', '!=', $exceptHandoverId);
            })
            ->pluck('id');

        return DocumentHandoverItem::whereIn('document_handover_id', $handoverIds)
            ->where(function ($query) {
                $query->whereNull('is_ok')->orWhere('is_ok', true);
            })
            ->pluck('invoice_exchange_id');
    }

    private function lock(DocumentHandover $handover): DocumentHandover
    {
        return DocumentHandover::lockForUpdate()->findOrFail($handover->id);
    }

    private function lockExchange(DocumentHandoverItem $item): InvoiceExchange
    {
        $exchange = InvoiceExchange::lockForUpdate()->find($item->invoice_exchange_id);

        if (! $exchange) {
            $this->fail('Ada transaksi Tukar Faktur yang sudah dihapus. Keluarkan dulu dari daftar.');
        }

        return $exchange;
    }

    private function moveForward(InvoiceExchange $exchange, string $from, string $to, User $user): void
    {
        $this->ensureStep($exchange, $from);
        $exchange->approvals()->create(['step' => $to, 'user_id' => $user->id, 'approved_at' => now()]);
        $exchange->update(['current_step' => $to]);
    }

    private function moveBack(InvoiceExchange $exchange, string $from, string $to): void
    {
        $this->ensureStep($exchange, $from);
        $exchange->approvals()->where('step', $from)->delete();
        $exchange->update(['current_step' => $to]);
    }

    private function ensureStep(InvoiceExchange $exchange, string $step): void
    {
        if ($exchange->current_step !== $step) {
            $this->fail("Transaksi {$exchange->transaction_number} sudah berubah tahap, proses dibatalkan.");
        }
    }

    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['handover' => $message]);
    }
}
