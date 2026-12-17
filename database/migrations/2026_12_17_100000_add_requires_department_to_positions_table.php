<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddRequiresDepartmentToPositionsTable extends Migration
{
    public function up()
    {
        Schema::table('positions', function (Blueprint $table) {
            // false = the position sits above departments (General Manager, Director)
            $table->boolean('requires_department')->default(true)->after('name');
        });

        // Existing data: company-wide positions no longer belong to a department.
        DB::table('positions')
            ->whereIn('name', ['General Manager', 'Direktur'])
            ->update(['requires_department' => false]);

        $companyWideIds = DB::table('positions')->where('requires_department', false)->pluck('id');

        DB::table('users')->whereIn('position_id', $companyWideIds)->update(['department_id' => null]);

        // Their old permission rows were tied to a department. The Permission page now has
        // one company-wide group for these positions, so the old rows are obsolete.
        DB::table('menu_permissions')->whereIn('position_id', $companyWideIds)->delete();
    }

    public function down()
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('requires_department');
        });
    }
}
