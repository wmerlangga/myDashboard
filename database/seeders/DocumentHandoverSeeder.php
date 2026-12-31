<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\NumberSetup;
use Illuminate\Database\Seeder;

class DocumentHandoverSeeder extends Seeder
{
    public function run()
    {
        $parent = Menu::firstOrCreate(
            ['name' => 'Serah Terima Dokumen', 'parent_id' => null],
            ['icon' => 'fa-solid fa-right-left', 'order' => 11]
        );

        $order = 1;
        foreach (config('document_handover.directions') as $direction => $settings) {
            $code = $settings['number_code'];

            NumberSetup::withTrashed()->firstOrCreate(
                ['code' => $code],
                ['name' => $settings['label'], 'format' => '{NUMBER}/'.$code.'/{MONTH}/{YEAR2}', 'digits' => 4, 'reset_period' => 'monthly']
            );

            Menu::firstOrCreate(
                ['route_name' => "document-handovers.$direction.index"],
                ['name' => $settings['label'], 'parent_id' => $parent->id, 'icon' => 'fa-solid fa-file-circle-check', 'order' => $order++]
            );
        }
    }
}
