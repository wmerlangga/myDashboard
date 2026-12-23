@if($search !== '')
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
        Hasil pencarian "<span class="font-medium">{{ $search }}</span>" -- {{ $departments->total() }} departemen ditemukan.
        <a href="{{ route('admin.departments.index') }}" data-ajax-reset class="text-primary-700 dark:text-primary-400 hover:underline">Reset</a>
    </p>
@endif

<div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
    <table id="table-departments" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-left">
        <thead class="bg-gray-50 dark:bg-gray-700 text-xs font-semibold uppercase text-gray-700 dark:text-gray-400">
            <tr>
                <th scope="col" data-sort class="sticky left-0 z-20 bg-gray-50 dark:bg-gray-700 px-6 py-3 shadow-[1px_0_0_0_rgba(0,0,0,0.1)] select-none">Nama Departemen</th>
                <th scope="col" data-sort class="px-6 py-3 select-none">Jumlah User/Karyawan</th>
                <th scope="col" class="px-6 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
            @forelse($departments as $department)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                    <td class="sticky left-0 z-10 bg-white dark:bg-gray-800 px-6 py-4 font-medium text-gray-900 dark:text-white shadow-[1px_0_0_0_rgba(0,0,0,0.1)] whitespace-nowrap">{{ $department->name }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $department->users_count }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-right space-x-2">
                        @canmenu('admin.departments.index', 'edit', true)
                            <a href="{{ route('admin.departments.edit', $department) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                        @endcanmenu
                        @canmenu('admin.departments.index', 'delete', true)
                            {{-- Departemen sistem (SATARA, Supplier) gak boleh dihapus --}}
                            @if(! $department->is_company_level && ! $department->is_supplier)
                            <form action="{{ route('admin.departments.destroy', $department) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus departemen ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="font-medium text-red-600 dark:text-red-500 hover:underline">Hapus</button>
                            </form>
                            @endif
                        @endcanmenu
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="px-6 py-8 text-center text-gray-400">Gak ada departemen yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $departments->links() }}</div>