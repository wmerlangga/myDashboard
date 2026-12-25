<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SnapshotSeeder extends Seeder
{
    public function run()
    {
        // This replaces master data, so never run it on a database that has transactions
        if (DB::table('invoice_exchanges')->exists()) {
            $this->command->error('Database sudah berisi transaksi. SnapshotSeeder dibatalkan.');

            return;
        }

        $tables = json_decode(file_get_contents(__DIR__.'/data/snapshot.json'), true);
        $regions = json_decode(implode('', gzfile(__DIR__.'/data/wilayah.json.gz')), true);

        if (! $tables || ! $regions) {
            throw new RuntimeException('File data seeder rusak atau tidak terbaca.');
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($tables as $table => $rows) {
                $this->replaceRows($table, $rows);
            }

            // Build the rows per chunk so 80k+ villages fit in the default PHP memory limit
            foreach ($regions as $table => $region) {
                DB::table($table)->truncate();

                foreach (array_chunk($region['rows'], 500) as $chunk) {
                    DB::table($table)->insert(array_map(function ($row) use ($region) {
                        return array_combine($region['columns'], $row);
                    }, $chunk));
                }

                $this->command->info($table.': '.count($region['rows']).' baris');
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function replaceRows(string $table, array $rows): void
    {
        $columns = array_flip(Schema::getColumnListing($table));

        DB::table($table)->truncate();

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert(array_map(function ($row) use ($columns) {
                return array_intersect_key($row, $columns);
            }, $chunk));
        }

        $this->command->info($table.': '.count($rows).' baris');
    }
}
