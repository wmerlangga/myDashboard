<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /** [nik, name, email] */
    private const USERS = [
        ['wm', 'wm', 'admin@example.com'],
        ['akbar', 'Akbar Hossam Delmiro', 'akbar@example.com'],
        ['erlangga', 'Erlangga Wahyu Murti', 'wmerlangga@example.com'],
        ['wahyu', 'wahyu', 'wahyu@example.com'],
        ['murti', 'murti', 'murti@example.com'],
        ['yusuf', 'Yusuf Maulana', 'ymaulana@example.com'],
        ['bagus', 'Muhamad Bagus Pratama', 'bagus@example.com'],
        ['opik', 'Taufik Miladi', 'opik@example.com'],
        ['azam', 'Rifqi Azam', 'azam@example.com'],
        ['farid', 'Farid Nur Afrizal', 'farid@example.com'],
        ['amin', 'Fitter Thia Armando', 'amin@example.com'],
        ['fredy1', 'Fredy Kusuma Nugraha', 'fredy1@example.com'],
        ['fredy2', 'Fredy Kusuma Nugraha', 'fredy2@example.com'],
        ['fredy3', 'Fredy Kusuma Nugraha', 'fredy3@example.com'],
        ['fredy4', 'Fredy Kusuma Nugraha', 'fredy4@example.com'],
        ['fredy5', 'Fredy Kusuma Nugraha', 'fredy5@example.com'],
        ['fredy6', 'Fredy Kusuma Nugraha', 'fredy6@example.com'],
        ['fredy7', 'Fredy Kusuma Nugraha', 'fredy7@example.com'],
        ['fredy8', 'Fredy Kusuma Nugraha', 'fredy8@example.com'],
        ['fredy9', 'Fredy Kusuma Nugraha', 'fredy9@example.com'],
        ['fredy10', 'Fredy Kusuma Nugraha', 'fredy10@example.com'],
        ['fredy11', 'Fredy Kusuma Nugraha', 'fredy11@example.com'],
        ['fredy12', 'Fredy Kusuma Nugraha', 'fredy12@example.com'],
        ['fredy13', 'Fredy Kusuma Nugraha', 'fredy13@example.com'],
        ['fredy14', 'Fredy Kusuma Nugraha', 'fredy14@example.com'],
        ['fredy15', 'Fredy Kusuma Nugraha', 'fredy15@example.com'],
        ['fredy16', 'Fredy Kusuma Nugraha', 'fredy16@example.com'],
    ];

    public function run()
    {
        $administratorRoleId = optional(Role::where('slug', 'administrator')->first())->id;
        $guestRoleId = optional(Role::where('slug', 'guest')->first())->id;

        $departmentIds = Department::where('is_company_level', false)->where('is_supplier', false)->pluck('id')->all();
        $departmentBoundPositionIds = Position::where('is_company_level', false)->where('is_supplier', false)->pluck('id')->all();
        $companyDepartmentId = optional(Department::where('is_company_level', true)->first())->id;
        $password = Hash::make('qwe');

        foreach (self::USERS as [$nik, $name, $email]) {
            // Default: administrator with a random department and a random department-bound position.
            $roleId = $administratorRoleId;
            $departmentId = Arr::random($departmentIds);
            $positionId = Arr::random($departmentBoundPositionIds);

            if ($nik === 'wm') {
                // Company-wide positions never belong to a department.
                $positionId = $this->findPositionId('Direktur');
                $departmentId = $companyDepartmentId;
            } elseif ($nik === 'akbar') {
                $positionId = $this->findPositionId('General Manager');
                $departmentId = $companyDepartmentId;
            } elseif ($nik === 'murti') {
                // Fixed guest account (HRD Admin) for testing the menu permission feature.
                $roleId = $guestRoleId;
                $departmentId = optional(Department::where('name', 'HRD')->first())->id;
                $positionId = $this->findPositionId('Admin');
            }

            User::withTrashed()->updateOrCreate(
                ['nik' => $nik],
                [
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'role_id' => $roleId,
                    'department_id' => $departmentId,
                    'position_id' => $positionId,
                ]
            );
        }
    }

    private function findPositionId(string $name): ?int
    {
        return optional(Position::where('name', $name)->first())->id;
    }
}
