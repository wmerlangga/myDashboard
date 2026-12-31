<?php

namespace App\Services;

use App\Models\NumberSetup;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransactionNumberService
{
    private const ROMAN_MONTHS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    // Only for display, does not reserve the number
    public function previewTransactionNumber(string $code, $transactionDate = null): string
    {
        $setup = NumberSetup::where('code', $code)->firstOrFail();
        $date = Carbon::parse($transactionDate ?? today());
        $last = DB::table('number_counters')->where($this->buildCounterKey($setup, $date))->value('last_number');

        return $this->formatNumber($setup, $date, (int) $last + 1);
    }

    // Call this inside the same DB transaction that saves the record
    public function generateTransactionNumber(string $code, $transactionDate = null): string
    {
        $setup = NumberSetup::where('code', $code)->firstOrFail();
        $date = Carbon::parse($transactionDate ?? today());

        return DB::transaction(function () use ($setup, $date) {
            $next = $this->generateSequence($setup->code, $date);

            return $this->formatNumber($setup, $date, $next);
        });
    }

    // Next running number of a setup; call inside the transaction that saves the record
    public function generateSequence(string $code, Carbon $date): int
    {
        $setup = NumberSetup::where('code', $code)->firstOrFail();

        return DB::transaction(function () use ($setup, $date) {
            $key = $this->buildCounterKey($setup, $date);

            DB::table('number_counters')->upsert($key + ['last_number' => 0], ['number_setup_id', 'period'], ['period']);

            // Lock the row so two users never get the same number
            $counter = DB::table('number_counters')->where($key)->lockForUpdate()->first();
            $next = $counter->last_number + 1;
            DB::table('number_counters')->where('id', $counter->id)->update(['last_number' => $next]);

            return $next;
        });
    }

    private function buildCounterKey(NumberSetup $setup, Carbon $date): array
    {
        $formats = ['monthly' => 'Y-m', 'yearly' => 'Y'];

        return [
            'number_setup_id' => $setup->id,
            'period' => isset($formats[$setup->reset_period]) ? $date->format($formats[$setup->reset_period]) : 'all',
        ];
    }

    private function formatNumber(NumberSetup $setup, Carbon $date, int $number): string
    {
        return strtr($setup->format, [
            '{NUMBER}' => str_pad($number, $setup->digits, '0', STR_PAD_LEFT),
            '{DAY}' => $date->format('d'),
            '{MONTH}' => $date->format('m'),
            '{ROMAN_MONTH}' => self::ROMAN_MONTHS[$date->month - 1],
            '{YEAR}' => $date->format('Y'),
            '{YEAR2}' => $date->format('y'),
        ]);
    }
}
