<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMenusTable extends Migration
{
    public function up()
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();

            // Self-referencing untuk menu bertingkat (nested/submenu).
            // Sengaja TANPA foreign key constraint (->constrained()) biar gak muncul
            // garis relasi otomatis di database designer. Relasinya ditangani di Eloquent (Menu::parent/children).
            $table->unsignedBigInteger('parent_id')->nullable();

            $table->string('name');

            // Simpan nama class icon Font Awesome, contoh: "fa-solid fa-gauge"
            $table->text('icon')->nullable();

            // Boleh isi salah satu: route_name (nama route Laravel) atau url (link statis/#)
            $table->string('route_name')->nullable();
            $table->string('url')->nullable();

            $table->unsignedInteger('order')->default(0);

            // Badge kecil di sisi kanan menu, contoh: "Pro", "2"
            $table->string('badge_text')->nullable();
            $table->string('badge_color')->default('default'); // default | danger | success | warning

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('menus');
    }
}
