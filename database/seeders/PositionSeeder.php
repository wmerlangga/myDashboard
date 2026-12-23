<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run()
    {
        // name => [is_company_level, is_supplier]
        // company level = sits in the company department SATARA, supplier = position of supplier accounts
        $positions = [
            'Regular' => [false, false],
            'Admin' => [false, false],
            'Supervisor' => [false, false],
            'Manager' => [false, false],
            'General Manager' => [true, false],
            'Direktur' => [true, false],
            'Supplier' => [false, true],
        ];

        foreach ($positions as $name => [$isCompanyLevel, $isSupplier]) {
            Position::withTrashed()->updateOrCreate(['name' => $name], [
                'is_company_level' => $isCompanyLevel,
                'is_supplier' => $isSupplier,
            ]);
        }
    }
}
