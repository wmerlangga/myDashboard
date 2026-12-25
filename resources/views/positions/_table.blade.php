<div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-left">
        <thead class="bg-gray-50 dark:bg-gray-700 text-xs font-semibold uppercase text-gray-700 dark:text-gray-400">
            <tr>
                <th data-sort class="px-6 py-3 select-none">Nama Jabatan</th>
                <th data-sort class="px-6 py-3 select-none">Level</th>
                <th data-sort class="px-6 py-3 select-none">Jumlah User/Karyawan</th>
                <th class="px-6 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
            @forelse($positions as $position)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                    <td class="px-6 py-4 font-medium text-gray-900 dark:text-white whitespace-nowrap">{{ $position->name }}</td>
                    <td class="px-6 py-4 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $position->is_supplier ? 'Supplier' : ($position->is_company_level ? 'Perusahaan' : 'Departemen') }}</td>
                    <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $userCounts[$position->id] ?? 0 }}</td>
                    <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                        @canmenu('admin.positions.index', 'edit', true)
                            <a href="{{ route('admin.positions.edit', $position) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                        @endcanmenu
                        @canmenu('admin.positions.index', 'delete', true)
                            @unless($position->is_supplier)
                                <form action="{{ route('admin.positions.destroy', $position) }}" method="POST" class="inline" data-confirm="Yakin hapus jabatan ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="font-medium text-red-600 dark:text-red-500 hover:underline">Hapus</button>
                                </form>
                            @endunless
                        @endcanmenu
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-6 py-8 text-center text-gray-400">Gak ada jabatan yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $positions->links() }}</div>
