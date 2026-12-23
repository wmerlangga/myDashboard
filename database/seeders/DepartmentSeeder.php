<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run()
    {
        // name => [is_company_level, is_supplier]
        // SATARA = the company itself (General Manager / Director), Supplier = all supplier login accounts
        $departments = [
            'IT' => [false, false],
            'HRD' => [false, false],
            'Finance' => [false, false],
            'Accounting' => [false, false],
            'Purchasing' => [false, false],
            'Marketing' => [false, false],
            'Operasional' => [false, false],
            'SATARA' => [true, false],
            'Supplier' => [false, true],
        ];

        foreach ($departments as $name => [$isCompanyLevel, $isSupplier]) {
            Department::withTrashed()->updateOrCreate(['name' => $name], [
                'is_company_level' => $isCompanyLevel,
                'is_supplier' => $isSupplier,
            ]);
        }
    }
}
