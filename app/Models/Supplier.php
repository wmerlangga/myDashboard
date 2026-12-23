<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'bisa_ubah_pajak' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function rekenings()
    {
        return $this->hasMany(SupplierRekening::class);
    }

    public function domisiliProvinsi()
    {
        return $this->belongsTo(WilayahProvinsi::class, 'domisili_provinsi', 'kode');
    }

    public function domisiliKabupaten()
    {
        return $this->belongsTo(WilayahKabupaten::class, 'domisili_kabupaten', 'kode');
    }
    public function users()
    {
        return $this->hasMany(User::class);
    }
}