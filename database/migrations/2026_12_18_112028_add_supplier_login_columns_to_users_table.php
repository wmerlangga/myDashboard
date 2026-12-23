<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSupplierLoginColumnsToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // null = employee, filled = login account of that supplier
            $table->unsignedBigInteger('supplier_id')->nullable()->index()->after('position_id');
            $table->boolean('is_active')->default(true)->after('supplier_id');
            $table->boolean('must_change_password')->default(false)->after('is_active');
        });

        $now = now();

        DB::table('roles')->updateOrInsert(
            ['slug' => 'supplier'],
            ['name' => 'Supplier', 'created_at' => $now, 'updated_at' => $now]
        );
        $roleId = DB::table('roles')->where('slug', 'supplier')->value('id');

        // Sidebar menu for the supplier portal, visible to the Supplier role only
        $menuId = DB::table('menus')->where('route_name', 'portal.home')->value('id');

        if (! $menuId) {
            $menuId = DB::table('menus')->insertGetId([
                'name' => 'Beranda Supplier',
                'icon' => 'fa-solid fa-house',
                'route_name' => 'portal.home',
                'order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('menu_role')->updateOrInsert(
            ['menu_id' => $menuId, 'role_id' => $roleId],
            ['created_at' => $now, 'updated_at' => $now]
        );
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['supplier_id', 'is_active', 'must_change_password']);
        });
    }
}