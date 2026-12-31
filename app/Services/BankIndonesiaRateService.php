<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class BankIndonesiaRateService
{
    private const URL = 'https://www.bi.go.id/biwebservice/wskursbi.asmx/getSubKursLokal3';

    // Adds missing dates from the last days for every currency; manual entries are kept
    public function importRates(int $days = 10): array
    {
        $added = 0;
        $failed = [];

        foreach (Currency::where('code', '!=', 'IDR')->get() as $currency) {
            try {
                $added += $this->saveNewRates($currency, $this->fetchRates($currency->code, $days));
            } catch (Throwable $e) {
                logger()->warning('BI rate not imported', ['currency' => $currency->code, 'reason' => $e->getMessage()]);
                $failed[] = $currency->code;
            }
        }

        return ['added' => $added, 'failed' => $failed];
    }

    private function fetchRates(string $code, int $days): array
    {
        $response = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36',
            'Accept' => 'text/html,application/xml',
            'Accept-Language' => 'id-ID,id;q=0.9',
        ])->withOptions(['version' => 1.1])->timeout(20)->get(self::URL, [
            'mts' => $code,
            'startdate' => today()->subDays($days)->toDateString(),
            'enddate' => today()->toDateString(),
        ]);
        $response->throw();

        $xml = simplexml_load_string($response->body());
        if ($xml === false) {
            throw new RuntimeException('Jawaban Bank Indonesia tidak bisa dibaca.');
        }

        $rates = [];
        foreach ($xml->xpath('//*[local-name()="Table"]') as $row) {
            $unit = (float) $row->nil_subkurslokal ?: 1; // JPY is quoted per 100
            $date = substr((string) $row->tgl_subkurslokal, 0, 10);
            $sell = (float) $row->jual_subkurslokal / $unit;
            $buy = (float) $row->beli_subkurslokal / $unit;

            if ($date && $sell > 0 && $buy > 0) {
                $rates[$date] = ['rate_date' => $date, 'sell_rate' => round($sell, 6), 'buy_rate' => round($buy, 6)];
            }
        }

        return $rates;
    }

    private function saveNewRates(Currency $currency, array $rates): int
    {
        return DB::transaction(function () use ($currency, $rates) {
            $added = 0;

            foreach ($rates as $date => $rate) {
                if (! $currency->rates()->whereDate('rate_date', $date)->exists()) {
                    $currency->rates()->create($rate);
                    $added++;
                }
            }

            return $added;
        });
    }
}
