<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class WilayahModel extends Model
{
    protected $primaryKey = 'kode';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;
}