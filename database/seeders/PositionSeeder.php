<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run()
    {
        foreach (['Regular', 'Admin', 'Supervisor', 'Manager', 'General Manager'] as $name) {
            Position::updateOrCreate(['name' => $name]);
        }
    }
}
