<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'nik',
        'email',
        'password',
        'role_id',
        'department_id',
        'position_id',
        'phone',
        'address',
        'birth_date',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /**
     * Field yang dipakai buat login. Ganti di sini kalau nanti mau balik ke email.
     */
    public static function loginField(): string
    {
        return 'nik';
    }

    /**
     * Role akses sistem milik user ini (Administrator, Guest, dll).
     * Join lewat kode (Eloquent), bukan raw SQL / FK constraint di DB.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Departemen tempat user/karyawan ini bertugas.
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Jabatan struktural user ini (Regular/Supervisor/Manager/dst).
     */
    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * Helper cepat buat cek di Blade/Controller: apakah user ini Administrator.
     */
    public function isAdministrator(): bool
    {
        return $this->role && $this->role->slug === 'administrator';
    }

    /**
     * Helper generik: cek role berdasarkan slug, mis. $user->hasRole('guest').
     */
    public function hasRole(string $slug): bool
    {
        return $this->role && $this->role->slug === $slug;
    }
}
