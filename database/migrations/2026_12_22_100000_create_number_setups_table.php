<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNumberSetupsTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('number_setups')) {
            Schema::create('number_setups', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->string('format', 100);
                $table->unsignedTinyInteger('digits')->default(5);
                $table->string('reset_period', 10)->default('monthly');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('number_counters')) {
            Schema::create('number_counters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('number_setup_id');
                $table->string('period', 10);
                $table->unsignedBigInteger('last_number')->default(0);
                $table->unique(['number_setup_id', 'period']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('number_counters');
        Schema::dropIfExists('number_setups');
    }
}
