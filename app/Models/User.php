<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use SoftDeletes;

    /** Cache hasil canMenu() selama 1 request. */
    protected $menuAccessCache = [];

    use HasFactory, Notifiable;

    public const GENDERS = ['male' => 'Laki-laki', 'female' => 'Perempuan'];

    public const RELIGIONS = [
        'islam' => 'Islam', 'protestant' => 'Kristen', 'catholic' => 'Katolik',
        'hindu' => 'Hindu', 'buddhist' => 'Buddha', 'confucian' => 'Konghucu',
    ];

    public const MARITAL_STATUSES = ['single' => 'Belum Menikah', 'married' => 'Menikah'];

    protected $fillable = [
        'name',
        'nik',
        'email',
        'password',
        'role_id',
        'department_id',
        'position_id',
        'photo',
        'gender',
        'religion',
        'marital_status',
        'province_code',
        'regency_code',
        'district_code',
        'village_code',
        'postal_code',
        'phone',
        'address',
        'birth_date',
        'supplier_id', 
        'is_active', 
        'must_change_password'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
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
     * Cek hak akses user ke sebuah menu untuk 1 aksi: add | edit | view | delete.
     * $menu boleh berupa model Menu, id menu, atau route_name menu.
     *
     * - Administrator: selalu boleh.
     * - Menu belum punya aturan permission: boleh (perilaku lama, cuma dibatasi role),
     *   kecuali $strict = true -> ditolak.
     * - Menu sudah punya aturan: dicek berdasarkan departemen + jabatan user.
     *   Tidak ada baris yang cocok, atau user belum punya departemen/jabatan -> ditolak.
     */
    public function canMenu($menu, string $action, bool $strict = false): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        if (! in_array($action, MenuPermission::ACTIONS, true)) {
            return false;
        }

        // Hasil lookup di-cache per request, supaya @canmenu di dalam loop tabel
        // (puluhan baris) gak nembak query berulang-ulang.
        $key = $menu instanceof Menu ? 'id:'.$menu->id : (is_numeric($menu) ? 'id:'.$menu : 'route:'.$menu);

        if (! array_key_exists($key, $this->menuAccessCache)) {
            $this->menuAccessCache[$key] = $this->resolveMenuAccess($menu);
        }

        $info = $this->menuAccessCache[$key];

        // Menu gak ketemu (mis. salah ketik route_name) -> tolak, lebih aman.
        if ($info === null) {
            return false;
        }

        // Menu belum diatur: mode biasa = boleh (perilaku lama), mode strict = ditolak.
        // Strict dipakai untuk modul sensitif (Karyawan, Departemen) supaya non-admin
        // gak bisa masuk sebelum admin sengaja memberi akses lewat halaman Permission.
        // Supplier accounts never get the "open to everyone" fallback: they need an explicit permission.
        // if (! $info['controlled']) {
        //     return ! $strict && ! $this->isSupplier();
        // }

        return $info['perm'] ? (bool) $info['perm']->{'can_'.$action} : false;
    }

    private function resolveMenuAccess($menu): ?array
    {
        if (! $menu instanceof Menu) {
            $menu = is_numeric($menu)
                ? Menu::find($menu)
                : Menu::where('route_name', $menu)->first();
        }

        if (! $menu) {
            return null;
        }

        $controlled = $menu->permissions()->exists();
        $perm = null;

        if ($controlled && $this->department_id && $this->position_id) {
            $perm = $menu->permissions()
                ->where('department_id', $this->department_id)
                ->where('position_id', $this->position_id)
                ->first();
        }

        return ['controlled' => $controlled, 'perm' => $perm];
    }

    /**
     * Helper generik: cek role berdasarkan slug, mis. $user->hasRole('guest').
     */
    public function hasRole(string $slug): bool
    {
        return $this->role && $this->role->slug === $slug;
    }
    
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * A supplier login account (supplier_id filled) as opposed to an employee.
     */
    public function isSupplier(): bool
    {
        return $this->supplier_id !== null;
    }
}
