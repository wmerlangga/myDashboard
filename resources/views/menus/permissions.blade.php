@extends('layouts.app')

@section('title', 'Permission Menu: '.$menu->name)

@section('content')
    @php
        $actions = ['add' => 'Add', 'edit' => 'Edit / Update', 'view' => 'Preview', 'delete' => 'Delete'];
        $cbClass = 'w-4 h-4 rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 cursor-pointer';
    @endphp

    @if(session('status'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 text-green-700 text-sm dark:bg-gray-700 dark:text-green-400">{{ session('status') }}</div>
    @endif

    <div class="mb-4 p-3 rounded-lg bg-gray-50 border border-gray-200 text-sm text-gray-600 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">
        <p>Administrator selalu punya semua akses dan tidak perlu diatur di sini.</p>
        <p class="mt-1">
            @if($isConfigured)
                Menu ini <span class="font-medium">sudah diatur</span>: kombinasi departemen + jabatan yang tidak dicentang akan <span class="font-medium">ditolak</span>.
            @else
                Menu ini <span class="font-medium">belum diatur</span>, jadi sementara terbuka untuk semua user sesuai role. Begitu kamu simpan, aturan di bawah mulai berlaku.
            @endif
        </p>
    </div>

    @if($copiedFrom)
        <div class="mb-4 p-3 rounded-lg bg-yellow-50 text-yellow-800 text-sm dark:bg-gray-700 dark:text-yellow-400">
            Checkbox diisi dari menu "{{ $copiedFrom->name }}". Belum tersimpan, klik Simpan kalau sudah sesuai.
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.menus.index') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:underline">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            <button type="button" id="btn-expand-all" class="text-sm font-medium text-primary-700 dark:text-primary-400 hover:underline ml-3">Buka semua</button>
            <button type="button" id="btn-collapse-all" class="text-sm font-medium text-primary-700 dark:text-primary-400 hover:underline">Tutup semua</button>
        </div>

        @if($copyOptions->isNotEmpty())
            <form method="GET" action="{{ route('admin.menus.permissions.edit', $menu) }}" class="flex items-center gap-2">
                <select name="copy_from" onchange="this.form.submit()"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">Salin dari menu lain...</option>
                    @foreach($copyOptions as $opt)
                        <option value="{{ $opt->id }}" {{ $copiedFrom && $copiedFrom->id === $opt->id ? 'selected' : '' }}>{{ $opt->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <form id="form-permissions" action="{{ route('admin.menus.permissions.update', $menu) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
            <table id="perm-table" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-700 text-xs font-semibold uppercase text-gray-700 dark:text-gray-400">
                    <tr>
                        <th scope="col" class="px-6 py-3">Departemen / Jabatan</th>
                        @foreach($actions as $key => $label)
                            <th scope="col" class="px-6 py-3 text-center">
                                <label class="inline-flex flex-col items-center gap-1 cursor-pointer">
                                    <span>{{ $label }}</span>
                                    <input type="checkbox" class="cb-all {{ $cbClass }}" data-action="{{ $key }}" title="Pilih semua {{ $label }}">
                                </label>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                    @forelse($groups as $group)
                        @php $dept = (object) ['id' => $group['id'], 'name' => $group['name']]; @endphp
                        <tr class="bg-gray-50 dark:bg-gray-700">
                            <td class="px-6 py-3 font-medium text-gray-900 dark:text-white whitespace-nowrap">
                                <button type="button" data-toggle-dept="{{ $dept->id }}" class="inline-flex items-center gap-2">
                                    <i class="fa-solid fa-chevron-down text-xs text-gray-400 w-3"></i>
                                    {{ $dept->name }}
                                </button>
                            </td>
                            @foreach($actions as $key => $label)
                                <td class="px-6 py-3 text-center">
                                    <input type="checkbox" class="cb-dept {{ $cbClass }}" data-dept="{{ $dept->id }}" data-action="{{ $key }}">
                                </td>
                            @endforeach
                        </tr>
                        @foreach($group['positions'] as $pos)
                            @php $perm = $current->get($dept->id.'-'.$pos->id); @endphp
                            <tr data-pos-row="{{ $dept->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-2 pl-14 text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $pos->name }}</td>
                                @foreach($actions as $key => $label)
                                    <td class="px-6 py-2 text-center">
                                        <input type="checkbox"
                                               class="cb-pos {{ $cbClass }}"
                                               name="permissions[{{ $dept->id }}][{{ $pos->id }}][{{ $key }}]"
                                               value="1"
                                               data-dept="{{ $dept->id }}"
                                               data-action="{{ $key }}"
                                               {{ $perm && $perm->{'can_'.$key} ? 'checked' : '' }}>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-400">Belum ada departemen. Tambahkan dulu di menu Departemen.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="text-xs text-gray-400 mt-2">
            Mencentang Add / Edit / Delete otomatis mencentang Preview. Menghapus centang Preview menghapus semua aksi di baris itu.
        </p>

        <div class="flex items-center gap-3 mt-4">
            <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">Simpan</button>
            <a href="{{ route('admin.menus.index') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:underline">Batal</a>
            @if($isConfigured)
                <button type="submit" form="form-reset-permissions"
                        onclick="return confirm('Hapus semua aturan permission menu ini? Menu akan terbuka lagi sesuai role.')"
                        class="ml-auto text-sm font-medium text-red-600 dark:text-red-500 hover:underline">
                    Reset (buka untuk semua)
                </button>
            @endif
        </div>
    </form>

    @if($isConfigured)
        <form id="form-reset-permissions" action="{{ route('admin.menus.permissions.destroy', $menu) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif

    <script>
        (function () {
            var root = document.getElementById('perm-table');
            if (!root) return;

            function q(sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }

            // Set 1 checkbox baris jabatan + terapkan aturan "Preview"
            function setPos(cb, checked) {
                cb.checked = checked;
                var tr = cb.closest('tr');
                var action = cb.dataset.action;
                if (action === 'view' && !checked) {
                    Array.prototype.forEach.call(tr.querySelectorAll('.cb-pos'), function (x) { x.checked = false; });
                } else if (action !== 'view' && checked) {
                    tr.querySelector('.cb-pos[data-action="view"]').checked = true;
                }
            }

            function sync(master, list) {
                var n = 0;
                list.forEach(function (x) { if (x.checked) n++; });
                master.checked = list.length > 0 && n === list.length;
                master.indeterminate = n > 0 && n < list.length;
            }

            function refresh() {
                q('.cb-dept').forEach(function (d) {
                    sync(d, q('.cb-pos[data-dept="' + d.dataset.dept + '"][data-action="' + d.dataset.action + '"]'));
                });
                q('.cb-all').forEach(function (h) {
                    sync(h, q('.cb-pos[data-action="' + h.dataset.action + '"]'));
                });
            }

            root.addEventListener('change', function (e) {
                var t = e.target;
                if (t.classList.contains('cb-pos')) {
                    setPos(t, t.checked);
                } else if (t.classList.contains('cb-dept')) {
                    q('.cb-pos[data-dept="' + t.dataset.dept + '"][data-action="' + t.dataset.action + '"]')
                        .forEach(function (x) { setPos(x, t.checked); });
                } else if (t.classList.contains('cb-all')) {
                    q('.cb-pos[data-action="' + t.dataset.action + '"]')
                        .forEach(function (x) { setPos(x, t.checked); });
                } else {
                    return;
                }
                refresh();
            });

            function toggleDept(id, show) {
                var rows = q('tr[data-pos-row="' + id + '"]');
                var btn = root.querySelector('[data-toggle-dept="' + id + '"] i');
                var open = show === undefined ? rows[0] && rows[0].classList.contains('hidden') : show;
                rows.forEach(function (r) { r.classList.toggle('hidden', !open); });
                if (btn) {
                    btn.classList.toggle('fa-chevron-down', !!open);
                    btn.classList.toggle('fa-chevron-right', !open);
                }
            }

            root.addEventListener('click', function (e) {
                var b = e.target.closest('[data-toggle-dept]');
                if (b) toggleDept(b.dataset.toggleDept);
            });

            function all(show) {
                q('[data-toggle-dept]').forEach(function (b) { toggleDept(b.dataset.toggleDept, show); });
            }
            document.getElementById('btn-expand-all').addEventListener('click', function () { all(true); });
            document.getElementById('btn-collapse-all').addEventListener('click', function () { all(false); });

            refresh();
        })();
    </script>
@endsection
