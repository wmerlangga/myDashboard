<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSuppliersRekeningTable extends Migration
{
    public function up()
    {
        Schema::create('suppliers_rekening', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_id')->index();
            $table->string('nama_bank', 100);
            $table->string('kode_bank', 20)->nullable();
            $table->text('alamat_bank')->nullable();
            $table->string('nomor_rekening', 50);
            $table->string('nama_pemilik');
            $table->text('alamat_pemilik')->nullable();
            $table->enum('jenis_rekening', ['lokal', 'luar_negeri'])->default('lokal');
            $table->string('mata_uang', 10)->default('IDR');
            $table->string('kode_swift', 20)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('suppliers_rekening');
    }
}