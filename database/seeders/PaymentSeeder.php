<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\Currency;
use App\Models\Menu;
use App\Models\NumberSetup;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    public function run()
    {
        $banks = [
            ['B001', 'KAS', 'Z', 'REFF'], ['B002', 'BCA - HOMREKA', 'Y', '288-3332733'],
            ['B003', 'BCA - IDR', 'X', '288-3031733'], ['B005', 'Mandiri', 'W', '098'],
            ['B006', 'BCA', 'V', '2883041313'], ['B007', 'BCA - BOP', 'U', '288-3935-888'],
            ['B008', 'BCA - HORECA', 'T', '288-8778808'],
        ];
        foreach ($banks as [$code, $name, $letter, $account]) {
            Bank::withTrashed()->firstOrCreate(['code' => $code], ['name' => $name, 'letter' => $letter, 'account_number' => $account]);
        }

        $currencies = [
            'CNY' => ['Yuan', '¥'], 'EUR' => ['Euro', '€'], 'IDR' => ['Rupiah', 'Rp'],
            'JPY' => ['Yen', '¥'], 'SGD' => ['Singapore Dollar', '$'], 'USD' => ['Dolar', '$'],
        ];
        foreach ($currencies as $code => [$name, $symbol]) {
            Currency::withTrashed()->firstOrCreate(['code' => $code], ['name' => $name, 'symbol' => $symbol]);
        }

        // Only used for the monthly running number, the prefix is built by the system
        NumberSetup::withTrashed()->firstOrCreate(
            ['code' => 'PAYMENT_VOUCHER'],
            ['name' => 'Urutan No. Voucher', 'format' => '{MONTH}{YEAR}{NUMBER}', 'digits' => 3, 'reset_period' => 'monthly']
        );

        $parameter = Menu::firstOrCreate(['name' => 'Parameter', 'parent_id' => null], ['icon' => 'fa-solid fa-gear', 'order' => 5]);
        foreach ([['Bank', 'banks.index', 'fa-solid fa-building-columns', 50], ['Kurs', 'currencies.index', 'fa-solid fa-money-bill-transfer', 51]] as [$name, $route, $icon, $order]) {
            Menu::firstOrCreate(['route_name' => $route], ['name' => $name, 'parent_id' => $parameter->id, 'icon' => $icon, 'order' => $order]);
        }

        $parent = Menu::firstOrCreate(['name' => 'Cash & Bank Payment', 'parent_id' => null], ['icon' => 'fa-solid fa-cash-register', 'order' => 12]);
        $order = 1;
        foreach (['low' => '<= 50 Jt', 'high' => '> 50 Jt'] as $tier => $name) {
            Menu::firstOrCreate(['route_name' => "payments.$tier.index"], ['name' => $name, 'parent_id' => $parent->id, 'icon' => 'fa-solid fa-receipt', 'order' => $order++]);
        }
    }
}
