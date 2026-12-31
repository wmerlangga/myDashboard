<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // The snapshot already holds menus, banks, number formats and permissions
        $this->call(SnapshotSeeder::class);
        $this->call(ReportMenuSeeder::class);
    }
}
