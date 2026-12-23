<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NumberSetup extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'format', 'digits', 'reset_period'];
}
