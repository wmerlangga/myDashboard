<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMenuRoleTable extends Migration
{
    public function up()
    {
        Schema::create('menu_role', function (Blueprint $table) {
            $table->id();

            // Tanpa foreign key constraint (->constrained()) secara sengaja -
            // relasinya ditangani di Eloquent (Menu::roles / Role::menus), bukan di level DB.
            $table->unsignedBigInteger('menu_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();

            $table->unique(['menu_id', 'role_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('menu_role');
    }
}
