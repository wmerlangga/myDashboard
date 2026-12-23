<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIsSupplierToDepartmentsAndPositions extends Migration
{
    public function up()
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->boolean('is_supplier')->default(false)->after('is_company_level');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->boolean('is_supplier')->default(false)->after('is_company_level');
        });

        $now = now();

        // One system-managed department + position shared by every supplier login account,
        // so suppliers use the same permission matrix as employees.
        $departmentId = DB::table('departments')->where('name', 'Supplier')->value('id');

        if ($departmentId) {
            DB::table('departments')->where('id', $departmentId)->update(['is_supplier' => true]);
        } else {
            $departmentId = DB::table('departments')->insertGetId([
                'name' => 'Supplier',
                'is_company_level' => false,
                'is_supplier' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $positionId = DB::table('positions')->where('name', 'Supplier')->value('id');

        if ($positionId) {
            DB::table('positions')->where('id', $positionId)->update(['is_supplier' => true]);
        } else {
            $positionId = DB::table('positions')->insertGetId([
                'name' => 'Supplier',
                'is_company_level' => false,
                'is_supplier' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Existing supplier accounts join that department + position
        DB::table('users')->whereNotNull('supplier_id')->update([
            'department_id' => $departmentId,
            'position_id' => $positionId,
        ]);

        // Supplier portal home: every supplier may preview it
        $menuId = DB::table('menus')->where('route_name', 'portal.home')->value('id');

        if ($menuId) {
            DB::table('menu_permissions')->updateOrInsert(
                ['menu_id' => $menuId, 'department_id' => $departmentId, 'position_id' => $positionId],
                ['can_add' => false, 'can_edit' => false, 'can_view' => true, 'can_delete' => false, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down()
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('is_supplier');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('is_supplier');
        });
    }
}
