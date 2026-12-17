<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Position extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'is_company_level'];

    protected $casts = ['is_company_level' => 'boolean'];

    /**
     * User yang punya jabatan ini.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }
}
