<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReplaceRequiresDepartmentWithCompanyLevel extends Migration
{
    public function up()
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->boolean('is_company_level')->default(false)->after('name');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->boolean('is_company_level')->default(false)->after('name');
        });

        // Replaces the earlier requires_department flag (when that migration was already run).
        if (Schema::hasColumn('positions', 'requires_department')) {
            Schema::table('positions', function (Blueprint $table) {
                $table->dropColumn('requires_department');
            });
        }

        // SATARA = the company itself. It is the department of company-level positions.
        $now = now();
        $companyId = DB::table('departments')->where('name', 'SATARA')->value('id');

        if ($companyId) {
            DB::table('departments')->where('id', $companyId)->update(['is_company_level' => true]);
        } else {
            $companyId = DB::table('departments')->insertGetId([
                'name' => 'SATARA',
                'is_company_level' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('positions')
            ->whereIn('name', ['General Manager', 'Direktur'])
            ->update(['is_company_level' => true]);

        $companyPositionIds = DB::table('positions')->where('is_company_level', true)->pluck('id');

        // General Manager / Director always sit in SATARA.
        DB::table('users')->whereIn('position_id', $companyPositionIds)->update(['department_id' => $companyId]);

        // Clean up permission rows that no longer make sense (old company-wide group id 0,
        // SATARA with a normal position, or a normal department with a company-level position).
        if (Schema::hasTable('menu_permissions')) {
            DB::table('menu_permissions')->where('department_id', 0)->delete();

            DB::table('menu_permissions')
                ->where('department_id', $companyId)
                ->whereNotIn('position_id', $companyPositionIds)
                ->delete();

            DB::table('menu_permissions')
                ->where('department_id', '!=', $companyId)
                ->whereIn('position_id', $companyPositionIds)
                ->delete();
        }
    }

    public function down()
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('is_company_level');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('is_company_level');
        });
    }
}