<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConversationsTable extends Migration
{
    public function up()
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();

            // Tanpa foreign key constraint (->constrained()), konsisten sama tabel lain di project ini.
            // user_one_id SELALU id yang lebih kecil dibanding user_two_id (dinormalisasi di Model),
            // biar percakapan A<->B gak kebuat dobel.
            $table->unsignedBigInteger('user_one_id');
            $table->unsignedBigInteger('user_two_id');

            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['user_one_id', 'user_two_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('conversations');
    }
}
