<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'name',
        'icon',
        'route_name',
        'url',
        'order',
        'badge_text',
        'badge_color',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Menu induk (parent).
     */
    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    /**
     * Submenu (children), diurutkan berdasarkan kolom `order`.
     */
    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('order');
    }

    /**
     * Role yang ditandai boleh akses menu ini (many-to-many lewat tabel menu_role).
     * Kalau kosong (gak ada role ditandai) = menu ini terbuka buat semua user yang login.
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'menu_role');
    }

    /**
     * Filter menu yang boleh dilihat oleh $user tertentu:
     * - Menu tanpa role ditandai -> boleh dilihat siapa aja yang login
     * - Menu dengan role ditandai -> hanya boleh dilihat user dengan role yang cocok
     */
    public function scopeVisibleTo($query, $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->whereDoesntHave('roles');

            if ($user && $user->role_id) {
                $q->orWhereHas('roles', function ($q2) use ($user) {
                    $q2->where('roles.id', $user->role_id);
                });
            }
        });
    }

    /**
     * Hanya menu yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Hanya menu tingkat teratas (tanpa parent).
     */
    public function scopeParents($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Cek apakah menu INI SENDIRI (bukan submenu-nya) yang cocok dengan halaman saat ini.
     */
    public function isSelfCurrent(): bool
    {
        if ($this->route_name && request()->routeIs($this->route_name)) {
            return true;
        }

        if ($this->url && $this->url !== '#' && request()->is(ltrim($this->url, '/'))) {
            return true;
        }

        return false;
    }

    /**
     * Menentukan apakah menu ini sedang aktif berdasarkan URL saat ini.
     * Dipakai di Blade untuk memberi highlight pada menu yang sedang dibuka.
     */
    public function isCurrent(): bool
    {
        if ($this->isSelfCurrent()) {
            return true;
        }

        foreach ($this->children as $child) {
            if ($child->isCurrent()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mengambil URL final menu (prioritas: route_name, lalu url mentah).
     */
    public function resolvedUrl(): string
    {
        if ($this->route_name && \Illuminate\Support\Facades\Route::has($this->route_name)) {
            return route($this->route_name);
        }

        return $this->url ?: '#';
    }
}
