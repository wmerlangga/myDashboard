<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run()
    {
        // name => is_company_level (true = sits in the company department SATARA)
        $positions = [
            'Regular' => false,
            'Admin' => false,
            'Supervisor' => false,
            'Manager' => false,
            'General Manager' => true,
            'Direktur' => true,
        ];

        foreach ($positions as $name => $isCompanyLevel) {
            Position::updateOrCreate(['name' => $name], ['is_company_level' => $isCompanyLevel]);
        }
    }
}
