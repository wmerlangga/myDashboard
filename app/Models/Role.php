<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use SoftDeletes;

    use HasFactory;

    protected $fillable = ['name', 'slug'];

    /**
     * User yang punya role ini.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Menu yang boleh diakses role ini (many-to-many lewat tabel menu_role).
     */
    public function menus()
    {
        return $this->belongsToMany(Menu::class, 'menu_role');
    }
}
