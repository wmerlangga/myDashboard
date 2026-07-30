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
            ['nik' => 'akbar'],
            [
                'name' => 'Akbar Hossam Delmiro',
                'email' => 'akbar@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'erlangga'],
            [
                'name' => 'Erlangga Wahyu Murti',
                'email' => 'wmerlangga@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'wahyu'],
            [
                'name' => 'wahyu',
                'email' => 'wahyu@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'murti'],
            [
                'name' => 'murti',
                'email' => 'murti@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'yusuf'],
            [
                'name' => 'Yusuf Maulana',
                'email' => 'ymaulana@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'bagus'],
            [
                'name' => 'Muhamad Bagus Pratama',
                'email' => 'bagus@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'opik'],
            [
                'name' => 'Taufik Miladi',
                'email' => 'opik@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'azam'],
            [
                'name' => 'Rifqi Azam',
                'email' => 'azam@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'farid'],
            [
                'name' => 'Farid Nur Afrizal',
                'email' => 'farid@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'amin'],
            [
                'name' => 'Fitter Thia Armando',
                'email' => 'amin@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy1'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy1@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy2'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy2@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy3'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy3@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy4'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy4@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy5'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy5@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy6'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy6@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy7'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy7@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy8'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy8@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy9'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy9@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy10'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy10@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy11'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy11@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy12'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy12@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy13'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy13@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy14'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy14@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy15'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy15@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
        User::updateOrCreate(
            ['nik' => 'fredy16'],
            [
                'name' => 'Fredy Kusuma Nugraha',
                'email' => 'fredy16@example.com',
                'password' => Hash::make('qwe'),
                'role_id' => $administrator ? $administrator->id : null,
                'department_id' => $it ? $it->id : null,
                'position_id' => $generalManager ? $generalManager->id : null,
            ]
        );
    }
}
