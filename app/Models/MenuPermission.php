<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuPermission extends Model
{
    /**
     * Daftar aksi yang dikenal. Kolom di DB-nya "can_{aksi}".
     */
    public const ACTIONS = ['add', 'edit', 'view', 'delete'];

    protected $fillable = [
        'menu_id',
        'department_id',
        'position_id',
        'can_add',
        'can_edit',
        'can_view',
        'can_delete',
    ];

    protected $casts = [
        'can_add' => 'boolean',
        'can_edit' => 'boolean',
        'can_view' => 'boolean',
        'can_delete' => 'boolean',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }
}
