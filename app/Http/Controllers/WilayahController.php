<?php

namespace App\Http\Controllers;

use App\Models\WilayahKabupaten;
use App\Models\WilayahKecamatan;
use App\Models\WilayahKelurahan;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    /**
     * GET /wilayah?level=kabupaten&parent=36
     * Mengembalikan anak dari satu tingkat wilayah, buat dropdown bertingkat.
     */
    public function index(Request $request)
    {
        $map = [
            'kabupaten' => [WilayahKabupaten::class, 'kode_provinsi'],
            'kecamatan' => [WilayahKecamatan::class, 'kode_kabupaten'],
            'kelurahan' => [WilayahKelurahan::class, 'kode_kecamatan'],
        ];

        $level = $request->query('level');
        abort_unless(isset($map[$level]), 404);

        [$model, $parentColumn] = $map[$level];

        return response()->json(
            $model::where($parentColumn, (string) $request->query('parent'))
                ->orderBy('nama')
                ->get(['kode', 'nama'])
        );
    }
}