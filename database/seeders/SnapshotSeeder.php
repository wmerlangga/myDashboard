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
        // This replaces the data, so never run it on a database that already has transactions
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
        if (! Schema::hasTable($table)) {
            $this->command->warn("Tabel $table belum ada migration-nya, dilewati.");

            return;
        }

        DB::table($table)->truncate();

        if (! $rows) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing($table));
        $skipped = array_keys(array_diff_key($rows[0], $columns));

        if ($skipped) {
            $this->command->warn("$table: kolom ".implode(', ', $skipped).' tidak ada di migration, dilewati.');
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table($table)->insert(array_map(function ($row) use ($columns) {
                return array_intersect_key($row, $columns);
            }, $chunk));
        }

        $this->command->info($table.': '.count($rows).' baris');
    }
}
