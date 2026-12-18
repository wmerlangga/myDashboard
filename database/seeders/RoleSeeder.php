<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        Role::updateOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        Role::updateOrCreate(['slug' => 'guest'], ['name' => 'Guest']);
        Role::updateOrCreate(['slug' => 'supplier'], ['name' => 'Supplier']);
    }
}
