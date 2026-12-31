<?php

namespace App\Console\Commands;

use App\Services\BankIndonesiaRateService;
use Illuminate\Console\Command;

class FetchCurrencyRates extends Command
{
    protected $signature = 'currency:fetch-rates {--days=10 : Number of days to look back}';

    protected $description = 'Import Bank Indonesia transaction rates';

    public function handle(BankIndonesiaRateService $rates)
    {
        $result = $rates->importRates((int) $this->option('days'));
        $this->info($result['added'].' kurs baru ditambahkan.');

        if ($result['failed']) {
            $this->error('Gagal: '.implode(', ', $result['failed']).' (lihat laravel.log)');

            return 1;
        }

        return 0;
    }
}
