<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMenuPermissionsTable extends Migration
{
    public function up()
    {
        Schema::create('menu_permissions', function (Blueprint $table) {
            $table->id();

            // Tanpa foreign key constraint, sama seperti tabel lain di project ini.
            // Relasi ditangani lewat Eloquent (Menu::permissions, MenuPermission::department/position).
            $table->unsignedBigInteger('menu_id');
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('position_id');

            $table->boolean('can_add')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_view')->default(false); // "Preview"
            $table->boolean('can_delete')->default(false);

            $table->timestamps();

            $table->unique(['menu_id', 'department_id', 'position_id'], 'menu_permissions_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('menu_permissions');
    }
}
