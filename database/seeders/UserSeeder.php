<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        $administrator = Role::where('slug', 'administrator')->first();
        $it = Department::where('name', 'IT')->first();
        $generalManager = Position::where('name', 'General Manager')->first();

        User::updateOrCreate(
            ['nik' => 'wm'],
            [
                'name' => 'wm',
                'email' => 'admin@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'wm1'],
            [
                'name' => 'wm1',
                'email' => 'admin1@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
    }
}
