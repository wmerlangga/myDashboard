<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        Role::withTrashed()->updateOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        Role::withTrashed()->updateOrCreate(['slug' => 'guest'], ['name' => 'Guest']);
        Role::withTrashed()->updateOrCreate(['slug' => 'supplier'], ['name' => 'Supplier']);
    }
}
