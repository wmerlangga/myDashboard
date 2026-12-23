<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\NumberSetup;
use Illuminate\Database\Seeder;

class InvoiceExchangeSeeder extends Seeder
{
    public function run()
    {
        $formats = [
            'TF_HO' => '{YEAR2}{MONTH}H{NUMBER}BJR',
            'TF_KETAPANG' => '{YEAR2}{MONTH}P{NUMBER}BJR',
            'TF_NON_PO' => '{YEAR2}{MONTH}N{NUMBER}BJR',
            'TF_QUEUE_PO' => 'P{NUMBER}/{MONTH}/{YEAR2}',
            'TF_QUEUE_NON_PO' => 'N{NUMBER}/{MONTH}/{YEAR2}',
            'TF_IMPORT' => 'I{NUMBER}/{MONTH}/{YEAR2}',
            'TF_CBD' => 'C{NUMBER}/{MONTH}/{YEAR2}',
        ];

        foreach ($formats as $code => $format) {
            NumberSetup::withTrashed()->firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'format' => $format, 'digits' => 3, 'reset_period' => 'monthly']
            );
        }

        Menu::firstOrCreate(
            ['route_name' => 'number-setups.index'],
            ['name' => 'Number Setup', 'icon' => 'fa-solid fa-hashtag', 'order' => 20]
        );

        $parent = Menu::firstOrCreate(
            ['name' => 'Tukar Faktur', 'parent_id' => null],
            ['icon' => 'fa-solid fa-file-invoice', 'order' => 10]
        );

        $order = 1;
        foreach (config('invoice_exchange.types') as $type => $settings) {
            Menu::firstOrCreate(
                ['route_name' => "invoice-exchanges.$type.index"],
                ['name' => $settings['label'], 'parent_id' => $parent->id, 'icon' => 'fa-solid fa-file-lines', 'order' => $order++]
            );
        }
    }
}
