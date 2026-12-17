<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run()
    {
        $departments = [
            'IT' => false,
            'HRD' => false,
            'Finance' => false,
            'Marketing' => false,
            'Operasional' => false,
            'SATARA' => true,
        ];

        foreach ($departments as $name => $isCompanyLevel) {
            Department::updateOrCreate(['name' => $name], ['is_company_level' => $isCompanyLevel]);
        }
    }
}
