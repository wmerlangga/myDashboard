@csrf
@if(isset($menu)) @method('PUT') @endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nama Menu <x-required /></label>
        <input type="text" name="name" value="{{ old('name', $menu->name ?? '') }}" required
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Menu Induk (opsional)</label>
        <select name="parent_id" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <option value="">— Tidak ada (jadi menu utama) —</option>
            @foreach($menus as $m)
                @php $currentParent = old('parent_id', $menu->parent_id ?? ''); @endphp
                <option value="{{ $m->id }}" {{ $currentParent == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Class Icon Font Awesome</label>
        <input type="text" name="icon" value="{{ old('icon', $menu->icon ?? '') }}" placeholder="fa-solid fa-gauge"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        <p class="text-xs text-gray-400 mt-1">Cari nama class-nya di fontawesome.com/search</p>
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Urutan</label>
        <input type="number" name="order" value="{{ old('order', $menu->order ?? 0) }}" min="0"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Route Name (opsional)</label>
        <input type="text" name="route_name" value="{{ old('route_name', $menu->route_name ?? '') }}" placeholder="dashboard"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">URL statis (opsional, isi salah satu dgn Route Name)</label>
        <input type="text" name="url" value="{{ old('url', $menu->url ?? '') }}" placeholder="#"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Badge Text (opsional)</label>
        <input type="text" name="badge_text" value="{{ old('badge_text', $menu->badge_text ?? '') }}" placeholder="Baru"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Warna Badge</label>
        <select name="badge_color" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            @php $currentBadgeColor = old('badge_color', $menu->badge_color ?? 'default'); @endphp
            @foreach(['default' => 'Abu-abu', 'danger' => 'Merah', 'success' => 'Hijau', 'warning' => 'Kuning'] as $val => $label)
                <option value="{{ $val }}" {{ $currentBadgeColor == $val ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="mt-4">
    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Bisa diakses role (kosongkan = semua user login boleh lihat)</label>
    <div class="flex flex-wrap gap-3">
        @php $currentRoles = old('roles', $selectedRoles ?? []); @endphp
        @foreach($roles as $role)
            <label class="inline-flex items-center gap-2 bg-gray-50 dark:bg-gray-700 px-3 py-2 rounded-lg cursor-pointer">
                <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                       {{ in_array($role->id, $currentRoles) ? 'checked' : '' }}
                       class="rounded text-primary-500 focus:ring-primary-500">
                <span class="text-sm text-gray-900 dark:text-white">{{ $role->name }}</span>
            </label>
           
        @endforeach
    </div>
</div>

<div class="mt-4">
    <label class="inline-flex items-center gap-2 cursor-pointer">
        @php $currentActive = old('is_active', $menu->is_active ?? true); @endphp
        <input type="checkbox" name="is_active" value="1" {{ $currentActive ? 'checked' : '' }} class="rounded text-primary-500 focus:ring-primary-500">
        <span class="text-sm text-gray-900 dark:text-white">Aktif (tampilkan di sidebar)</span>
    </label>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('admin.menus.index') }}" class="inline-flex items-center text-white bg-gray-500 hover:bg-gray-600 font-medium rounded-lg text-sm px-5 py-2.5 transition-colors">Batal</a>
    <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">
        Simpan
    </button>
</div>
