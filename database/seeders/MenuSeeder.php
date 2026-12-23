<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Menu;
use App\Models\MenuPermission;
use App\Models\Position;
use App\Models\Role;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run()
    {
        // Kosongkan dulu supaya seeder aman dijalankan berulang kali
        Menu::query()->forceDelete();

        $administrator = Role::where('slug', 'administrator')->first();

        $dashboard = Menu::create([
            'name' => 'Dashboard',
            'icon' => 'fa-solid fa-gauge',
            'route_name' => 'dashboard',
            'order' => 1,
        ]);

        $kanban = Menu::create([
            'name' => 'Kanban',
            'icon' => 'fa-solid fa-table-columns',
            'url' => '#',
            'order' => 2,
            'badge_text' => 'Pro',
            'badge_color' => 'default',
        ]);

        $inbox = Menu::create([
            'name' => 'Inbox',
            'icon' => 'fa-solid fa-inbox',
            'url' => '#',
            'order' => 3,
            'badge_text' => '2',
            'badge_color' => 'danger',
        ]);

        // Menu "Manajemen" -- KHUSUS role Administrator
        $manajemen = Menu::create([
            'name' => 'Manajemen',
            'icon' => 'fa-solid fa-gear',
            'order' => 4,
        ]);

        $menuMenu = Menu::create([
            'parent_id' => $manajemen->id,
            'name' => 'Menu',
            'icon' => 'fa-solid fa-bars',
            'route_name' => 'admin.menus.index',
            'order' => 1,
        ]);

        $menuUser = Menu::create([
            'parent_id' => $manajemen->id,
            'name' => 'Karyawan',
            'icon' => 'fa-solid fa-users',
            'route_name' => 'admin.users.index',
            'order' => 2,
        ]);

        $menuDepartemen = Menu::create([
            'parent_id' => $manajemen->id,
            'name' => 'Departemen',
            'icon' => 'fa-solid fa-building',
            'route_name' => 'admin.departments.index',
            'order' => 3,
        ]);
        $portal = Menu::create(['name' => 'Beranda Supplier', 'icon' => 'fa-solid fa-house', 'route_name' => 'portal.home', 'order' => 1]);
        $supplierRole = Role::where('slug', 'supplier')->first();
        if ($supplierRole) {
            $portal->roles()->sync([$supplierRole->id]);
        }

        // Every supplier may preview the portal home (more actions can be set on the Permission page)
        $supplierDepartment = Department::where('is_supplier', true)->first();
        $supplierPosition = Position::where('is_supplier', true)->first();
        if ($supplierDepartment && $supplierPosition) {
            MenuPermission::create([
                'menu_id' => $portal->id,
                'department_id' => $supplierDepartment->id,
                'position_id' => $supplierPosition->id,
                'can_add' => false,
                'can_edit' => false,
                'can_view' => true,
                'can_delete' => false,
            ]);
        }
        if ($administrator) {
            // Tandai parent "Manajemen" + semua submenu-nya cuma boleh dilihat Administrator.
            foreach ([$manajemen, $menuMenu, $menuUser, $menuDepartemen] as $menu) {
                $menu->roles()->sync([$administrator->id]);
            }
        }

        $products = Menu::create([
            'name' => 'Products',
            'icon' => 'fa-solid fa-box',
            'order' => 5,
        ]);

        Menu::create(['parent_id' => $products->id, 'name' => 'Semua Produk', 'icon' => 'fa-solid fa-box-open', 'url' => '#', 'order' => 1]);
        Menu::create(['parent_id' => $products->id, 'name' => 'Kategori', 'icon' => 'fa-solid fa-tags', 'url' => '#', 'order' => 2]);
        Menu::create(['parent_id' => $products->id, 'name' => 'Stok Gudang', 'icon' => 'fa-solid fa-warehouse', 'url' => '#', 'order' => 3]);

        Menu::create([
            'name' => 'Sign In',
            'icon' => 'fa-solid fa-right-to-bracket',
            'url' => '#',
            'order' => 6,
        ]);
    }
}
