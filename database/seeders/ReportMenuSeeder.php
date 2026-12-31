<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class ReportMenuSeeder extends Seeder
{
    public function run()
    {
        $parent = Menu::firstOrCreate(['name' => 'Report', 'parent_id' => null], ['icon' => 'fa-solid fa-chart-pie', 'order' => 8]);

        Menu::firstOrCreate(
            ['route_name' => 'reports.outstanding'],
            ['name' => 'Laporan Outstanding Tukar Faktur', 'parent_id' => $parent->id, 'icon' => 'fa-solid fa-file-invoice-dollar', 'order' => 1]
        );
    }
}
