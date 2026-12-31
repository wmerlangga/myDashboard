<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class RealizationSeeder extends Seeder
{
    public function run()
    {
        $parent = Menu::firstOrCreate(['name' => 'Realisasi', 'parent_id' => null], ['icon' => 'fa-solid fa-money-check-dollar', 'order' => 13]);
        $order = 1;

        foreach (['low' => '<= 50 Jt', 'high' => '> 50 Jt'] as $tier => $name) {
            Menu::firstOrCreate(
                ['route_name' => "realizations.$tier.index"],
                ['name' => $name, 'parent_id' => $parent->id, 'icon' => 'fa-solid fa-clipboard-check', 'order' => $order++]
            );
        }
    }
}
