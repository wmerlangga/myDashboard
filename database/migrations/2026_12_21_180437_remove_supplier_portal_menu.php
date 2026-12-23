<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class RemoveSupplierPortalMenu extends Migration
{
    public function up()
    {
        // The separate supplier home (portal.home) is gone: everyone uses the dashboard,
        // and access is controlled from the Permission page.
        $menuId = DB::table('menus')->where('route_name', 'portal.home')->value('id');

        if ($menuId) {
            DB::table('menu_permissions')->where('menu_id', $menuId)->delete();
            DB::table('menu_role')->where('menu_id', $menuId)->delete();
            DB::table('menus')->where('id', $menuId)->delete();
        }
    }

    public function down()
    {
        // nothing to restore
    }
}