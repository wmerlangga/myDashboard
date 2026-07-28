<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    /**
     * User/karyawan yang berada di departemen ini.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }
}
