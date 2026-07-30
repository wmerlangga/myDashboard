<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Role;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $query = Menu::whereNull('parent_id')
            ->with([
                'roles',
                'children' => function ($q) {
                    $q->with('roles')
                    ->orderBy('order');
                }
            ]);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhereHas('children', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            });
        }
        $parents = $query
            ->orderBy('order')
            ->paginate(10)
            ->withQueryString();
        // ===========================
        // Samakan perilaku dengan kode lama
        // ===========================
        if ($search !== '') {
            $parents->getCollection()->transform(function ($parent) use ($search) {
                $parentMatches = mb_stripos($parent->name, $search) !== false;
                // Kalau parent tidak cocok,
                // tampilkan hanya child yang cocok.
                if (! $parentMatches) {
                    $parent->setRelation(
                        'children',
                        $parent->children->filter(function ($child) use ($search) {
                            return mb_stripos($child->name, $search) !== false;
                        })->values()
                    );
                }

                return $parent;
            });
        }
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.menus._table', compact('parents', 'search'))->render(),
            ]);
        }
        return view('admin.menus.index', compact('parents', 'search'));
    }

    public function create()
    {
        $menus = Menu::whereNull('parent_id')->orderBy('order')->get();
        $roles = Role::orderBy('name')->get();

        return view('admin.menus.create', compact('menus', 'roles'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $menu = Menu::create($data);
        $menu->roles()->sync($request->input('roles', []));

        return redirect()->route('admin.menus.index')->with('status', 'Menu berhasil ditambahkan.');
    }

    public function edit(Menu $menu)
    {
        $menus = Menu::whereNull('parent_id')->where('id', '!=', $menu->id)->orderBy('order')->get();
        $roles = Role::orderBy('name')->get();
        $selectedRoles = $menu->roles()->pluck('roles.id')->toArray();

        return view('admin.menus.edit', compact('menu', 'menus', 'roles', 'selectedRoles'));
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $this->validated($request, $menu->id);

        // Cegah menu jadi parent-nya sendiri
        if ((int) ($data['parent_id'] ?? 0) === $menu->id) {
            return back()->withErrors(['parent_id' => 'Menu tidak boleh jadi induk untuk dirinya sendiri.'])->withInput();
        }

        $menu->update($data);
        $menu->roles()->sync($request->input('roles', []));

        return redirect()->route('admin.menus.index')->with('status', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        if ($menu->children()->exists()) {
            return back()->with('error', 'Menu ini masih punya submenu. Hapus/pindahkan submenu-nya dulu.');
        }

        $menu->delete();

        return redirect()->route('admin.menus.index')->with('status', 'Menu berhasil dihapus.');
    }

    private function validated(Request $request, $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:menus,id'],
            'icon' => ['nullable', 'string', 'max:100'],
            'route_name' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255'],
            'order' => ['nullable', 'integer', 'min:0'],
            'badge_text' => ['nullable', 'string', 'max:50'],
            'badge_color' => ['nullable', 'in:default,danger,success,warning'],
            'is_active' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['order'] = $data['order'] ?? 0;
        $data['badge_color'] = $data['badge_color'] ?? 'default';

        return $data;
    }
}
