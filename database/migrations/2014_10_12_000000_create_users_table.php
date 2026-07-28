<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            // Relasi ke roles & departments SENGAJA tanpa foreign key constraint di DB
            // (->constrained()), biar gak muncul garis relasi otomatis di database designer.
            // Relasinya sepenuhnya ditangani lewat Eloquent di App\Models\User (belongsTo).
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();

            // Login sekarang pakai NIK, bukan email
            $table->string('nik')->unique(); // NIK / NIP karyawan, dipakai buat login

            $table->string('name');
            $table->string('email')->nullable()->unique(); // opsional, cuma dipakai buat lupa password
            // $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // Jabatan struktural (data organisasi, BUKAN hak akses sistem - itu di role_id)
            // sekarang jadi tabel sendiri (lihat positions table), bukan enum lagi.

            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->date('birth_date')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
}
