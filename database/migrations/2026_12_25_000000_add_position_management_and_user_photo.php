<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddPositionManagementAndUserPhoto extends Migration
{
    public function up()
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->string('permission_key')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('photo')->nullable();
        });

        $this->addPositionMenu();
    }

    public function down()
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('permission_key');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }

    // New "Jabatan" menu with the same access as "Departemen"
    private function addPositionMenu()
    {
        $source = Menu::where('route_name', 'admin.departments.index')->first();

        if (! $source || Menu::where('route_name', 'admin.positions.index')->exists()) {
            return;
        }

        DB::transaction(function () use ($source) {
            $menu = Menu::create([
                'parent_id' => $source->parent_id,
                'name' => 'Jabatan',
                'icon' => 'fa-solid fa-id-badge',
                'route_name' => 'admin.positions.index',
                'order' => $source->order,
            ]);

            foreach (['menu_role', 'menu_permissions'] as $table) {
                DB::table($table)->where('menu_id', $source->id)->get()->each(function ($row) use ($table, $menu) {
                    $data = (array) $row;
                    unset($data['id']);
                    DB::table($table)->insert(array_merge($data, ['menu_id' => $menu->id]));
                });
            }
        });
    }
}
