<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WilayahSeeder extends Seeder
{
    public function run()
    {
        if (! Schema::hasTable('wilayah')) {
            $this->command->error('Tabel "wilayah" belum ada. Import dulu db/wilayah.sql dari github.com/cahyadsn/wilayah.');

            return;
        }

        foreach (['kelurahan', 'kecamatan', 'kabupaten', 'provinsi'] as $level) {
            DB::table('wilayah_'.$level)->truncate();
        }

        DB::statement('INSERT INTO wilayah_provinsi (kode, nama)
            SELECT kode, nama FROM wilayah WHERE CHAR_LENGTH(kode) = 2');

        DB::statement('INSERT INTO wilayah_kabupaten (kode, kode_provinsi, nama)
            SELECT kode, LEFT(kode, 2), nama FROM wilayah WHERE CHAR_LENGTH(kode) = 5');

        DB::statement('INSERT INTO wilayah_kecamatan (kode, kode_kabupaten, nama)
            SELECT kode, LEFT(kode, 5), nama FROM wilayah WHERE CHAR_LENGTH(kode) = 8');

        DB::statement('INSERT INTO wilayah_kelurahan (kode, kode_kecamatan, nama)
            SELECT kode, LEFT(kode, 8), nama FROM wilayah WHERE CHAR_LENGTH(kode) = 13');

        $this->command->info('Wilayah ter-seed: '
            .DB::table('wilayah_provinsi')->count().' provinsi, '
            .DB::table('wilayah_kabupaten')->count().' kab/kota, '
            .DB::table('wilayah_kecamatan')->count().' kecamatan, '
            .DB::table('wilayah_kelurahan')->count().' kelurahan/desa.');
    }
}