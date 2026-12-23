<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Menu;
use App\Models\MenuPermission;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuPermissionController extends Controller
{
    public function edit(Request $request, Menu $menu)
    {
        $groups = $this->permissionGroups();

        // ?copy_from=ID -> isi checkbox dari menu lain (belum disimpan, tinggal klik Simpan)
        $source = $menu;
        $copiedFrom = null;
        if ($request->filled('copy_from')) {
            $other = Menu::find($request->query('copy_from'));
            if ($other && $other->id !== $menu->id) {
                $source = $other;
                $copiedFrom = $other;
            }
        }

        $current = MenuPermission::where('menu_id', $source->id)->get()->keyBy(function ($p) {
            return $p->department_id.'-'.$p->position_id;
        });

        $isConfigured = MenuPermission::where('menu_id', $menu->id)->exists();

        $copyOptions = Menu::whereIn('id', MenuPermission::select('menu_id')->distinct())
            ->where('id', '!=', $menu->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('menus.permissions', compact(
            'menu', 'groups', 'current', 'isConfigured', 'copyOptions', 'copiedFrom'
        ));
    }

    /**
     * Rows of the permission matrix: one group per department.
     * - normal departments list the normal positions
     * - SATARA (company level) lists General Manager / Director
     * - Supplier lists the single Supplier position
     */
    private function permissionGroups()
    {
        $positions = Position::orderBy('id')->get();
        $normal = $positions->where('is_company_level', false)->where('is_supplier', false)->values();
        $companyLevel = $positions->where('is_company_level', true)->values();
        $supplier = $positions->where('is_supplier', true)->values();

        return Department::orderByDesc('is_company_level')
            ->orderBy('is_supplier')
            ->orderBy('name')
            ->get()
            ->map(function ($department) use ($normal, $companyLevel, $supplier) {
                if ($department->is_company_level) {
                    $list = $companyLevel;
                } elseif ($department->is_supplier) {
                    $list = $supplier;
                } else {
                    $list = $normal;
                }

                return ['id' => $department->id, 'name' => $department->name, 'positions' => $list];
            });
    }

    public function update(Request $request, Menu $menu)
    {
        $request->validate(['permissions' => ['nullable', 'array']]);

        $input = (array) $request->input('permissions', []);
        $now = now();
        $rows = [];

        // Selalu simpan 1 baris per kombinasi departemen x jabatan (walau semua aksi off),
        // supaya menu tetap dianggap "sudah diatur" dan gak balik terbuka buat semua orang.
        foreach ($this->permissionGroups() as $group) {
            $departmentId = $group['id'];

            foreach ($group['positions'] as $position) {
                $positionId = $position->id;

                $flags = (isset($input[$departmentId][$positionId]) && is_array($input[$departmentId][$positionId]))
                    ? $input[$departmentId][$positionId]
                    : [];

                $add = ! empty($flags['add']);
                $edit = ! empty($flags['edit']);
                $delete = ! empty($flags['delete']);
                // Aturan: boleh add/edit/delete berarti otomatis boleh lihat.
                $view = $add || $edit || $delete || ! empty($flags['view']);

                $rows[] = [
                    'menu_id' => $menu->id,
                    'department_id' => $departmentId,
                    'position_id' => $positionId,
                    'can_add' => $add,
                    'can_edit' => $edit,
                    'can_view' => $view,
                    'can_delete' => $delete,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::transaction(function () use ($menu, $rows) {
            MenuPermission::where('menu_id', $menu->id)->delete();

            if ($rows) {
                MenuPermission::insert($rows);
            }
        });

        return redirect()
            ->route('admin.menus.permissions.edit', $menu)
            ->with('status', 'Permission menu "'.$menu->name.'" berhasil disimpan.');
    }

    /**
     * Hapus semua aturan permission -> menu balik ke perilaku lama (cuma dibatasi role).
     */
    public function destroy(Menu $menu)
    {
        MenuPermission::where('menu_id', $menu->id)->delete();

        return redirect()
            ->route('admin.menus.permissions.edit', $menu)
            ->with('status', 'Aturan permission dihapus. Menu ini kembali terbuka sesuai role.');
    }
}
