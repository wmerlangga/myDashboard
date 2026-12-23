<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use SoftDeletes;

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
     * Aturan permission per departemen x jabatan untuk menu ini (add/edit/view/delete).
     * Kalau kosong = menu belum diatur, perilakunya sama seperti dulu (cuma dibatasi role).
     */
    public function permissions()
    {
        return $this->hasMany(MenuPermission::class);
    }

    /**
     * Filter menu yang boleh dilihat oleh $user tertentu:
     * - Menu tanpa role ditandai -> boleh dilihat siapa aja yang login
     * - Menu dengan role ditandai -> hanya boleh dilihat user dengan role yang cocok
     * - Menu yang sudah diatur permission-nya -> user harus punya hak Preview di departemen + jabatannya
     */
    public function scopeVisibleTo($query, $user)
    {
        // Supplier accounts only see menus that explicitly list the Supplier role
        // (the "no role = everyone" rule is for employees only).
        if ($user && $user->isSupplier()) {
            return $query->whereHas('roles', function ($q) use ($user) {
                $q->where('roles.id', $user->role_id);
            });
        }
        // 1) Filter role (perilaku lama)
        $query->where(function ($q) use ($user) {
            $q->whereDoesntHave('roles');

            if ($user && $user->role_id) {
                $q->orWhereHas('roles', function ($q2) use ($user) {
                    $q2->where('roles.id', $user->role_id);
                });
            }
        });

        // 2) Filter permission departemen + jabatan. Administrator bypass.
        //    Berlaku sama untuk karyawan dan supplier:
        //    - Menu yang belum punya aturan permission -> lolos
        //    - Menu yang sudah punya aturan -> user harus punya can_view di departemen + jabatannya
        //    Menu khusus karyawan: cukup centang grup karyawan saja di halaman Permission.
        if (! ($user && $user->isAdministrator())) {
            $query->where(function ($q) use ($user) {
                $q->whereDoesntHave('permissions');

                if ($user && $user->department_id && $user->position_id) {
                    $q->orWhereHas('permissions', function ($q2) use ($user) {
                        $q2->where('department_id', $user->department_id)
                            ->where('position_id', $user->position_id)
                            ->where('can_view', true);
                    });
                }
            });
        }

        return $query;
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
