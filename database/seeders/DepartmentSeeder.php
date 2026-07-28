<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run()
    {
        foreach (['IT', 'HRD', 'Finance', 'Marketing', 'Operasional'] as $name) {
            Department::updateOrCreate(['name' => $name]);
        }
    }
}
