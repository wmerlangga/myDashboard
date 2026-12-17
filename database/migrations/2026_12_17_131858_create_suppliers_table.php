<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSuppliersTable extends Migration
{
    public function up()
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->enum('klasifikasi', ['dalam_negeri', 'luar_negeri']);

            // Alamat domisili & surat menyurat, dipecah per tingkat wilayah (simpan kode-nya)
            foreach (['domisili', 'surat'] as $p) {
                $table->text($p.'_alamat')->nullable();
                $table->string($p.'_provinsi', 2)->nullable();
                $table->string($p.'_kabupaten', 5)->nullable();
                $table->string($p.'_kecamatan', 8)->nullable();
                $table->string($p.'_kelurahan', 13)->nullable();
                $table->string($p.'_kode_pos', 10)->nullable();
            }

            $table->string('kontak', 100)->nullable();
            $table->string('telpon', 30)->nullable();
            $table->string('fax', 30)->nullable();
            $table->string('email')->nullable();
            $table->enum('pajak', ['pkp', 'non_pkp']);
            $table->enum('jenis', ['ho', 'ho_co', 'co']);
            $table->boolean('bisa_ubah_pajak')->default(false);
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('suppliers');
    }
}