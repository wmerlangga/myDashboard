<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use SoftDeletes;

    use HasFactory;

    protected $fillable = ['name', 'is_company_level', 'is_supplier'];

    protected $casts = ['is_company_level' => 'boolean', 'is_supplier' => 'boolean'];

    /**
     * User/karyawan yang berada di departemen ini.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }
}
