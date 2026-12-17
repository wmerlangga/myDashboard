<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierRekening extends Model
{
    protected $table = 'suppliers_rekening';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}