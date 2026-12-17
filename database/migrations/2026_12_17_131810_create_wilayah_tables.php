<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWilayahTables extends Migration
{
    public function up()
    {
        Schema::create('wilayah_provinsi', function (Blueprint $table) {
            $table->string('kode', 2)->primary();
            $table->string('nama', 100);
        });

        Schema::create('wilayah_kabupaten', function (Blueprint $table) {
            $table->string('kode', 5)->primary();
            $table->string('kode_provinsi', 2)->index();
            $table->string('nama', 100);
        });

        Schema::create('wilayah_kecamatan', function (Blueprint $table) {
            $table->string('kode', 8)->primary();
            $table->string('kode_kabupaten', 5)->index();
            $table->string('nama', 100);
        });

        Schema::create('wilayah_kelurahan', function (Blueprint $table) {
            $table->string('kode', 13)->primary();
            $table->string('kode_kecamatan', 8)->index();
            $table->string('nama', 100);
        });
    }

    public function down()
    {
        Schema::dropIfExists('wilayah_kelurahan');
        Schema::dropIfExists('wilayah_kecamatan');
        Schema::dropIfExists('wilayah_kabupaten');
        Schema::dropIfExists('wilayah_provinsi');
    }
}