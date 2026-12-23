@if($search !== '')
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
        Hasil pencarian "<span class="font-medium">{{ $search }}</span>" -- {{ $users->total() }} user ditemukan.
        <a href="{{ route('admin.users.index') }}" data-ajax-reset class="text-primary-700 dark:text-primary-400 hover:underline">Reset</a>
    </p>
@endif

<div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
    <table id="table-users" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-left">
        <thead class="bg-gray-50 dark:bg-gray-700 text-xs font-semibold uppercase text-gray-700 dark:text-gray-400">
            <tr>
                <th scope="col" data-sort class="sticky left-0 z-20 bg-gray-50 dark:bg-gray-700 px-6 py-3 shadow-[1px_0_0_0_rgba(0,0,0,0.1)] select-none">NIK</th>
                <th scope="col" data-sort class="px-6 py-3 select-none">Nama</th>
                <th scope="col" data-sort class="px-6 py-3 select-none">Departemen</th>
                <th scope="col" data-sort class="px-6 py-3 select-none">Jabatan</th>
                <th scope="col" class="px-6 py-3">Role Akses</th>
                <th scope="col" class="px-6 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
            @forelse($users as $user)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                    <td class="sticky left-0 z-10 bg-white dark:text-white dark:bg-gray-800 px-6 py-4 whitespace-nowrap">{{ $user->nik }}</td>
                    <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-900 dark:text-white">
                        {{ $user->name }}
                        @if($user->isSupplier())
                            <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">Supplier: {{ optional($user->supplier)->nama }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $user->department->name ?? '-' }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $user->position->name ?? '-' }}</td>
                    <td class="whitespace-nowrap px-6 py-4">
                        @if($user->role)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700 dark:text-white">{{ $user->role->name }}</span>
                        @else
                            <span class="text-xs text-gray-400">Belum ada role</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 text-right space-x-2">
                        @if($user->isSupplier())
                            {{-- Akun supplier dikelola di halaman Supplier (reset password, nonaktifkan) --}}
                            @canmenu('suppliers.index', 'edit', true)
                                <a href="{{ route('suppliers.edit', $user->supplier_id) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Kelola di Supplier</a>
                            @endcanmenu
                        @else
                            {{-- Non-admin gak boleh mengelola akun Administrator (lihat UserController) --}}
                            @if(auth()->user()->isAdministrator() || ! $user->isAdministrator())
                                @canmenu('admin.users.index', 'edit', true)
                                    <a href="{{ route('admin.users.edit', $user) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                                @endcanmenu
                                @if($user->id !== auth()->id())
                                    @canmenu('admin.users.index', 'delete', true)
                                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus user ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="font-medium text-red-600 dark:text-red-500 hover:underline">Hapus</button>
                                        </form>
                                    @endcanmenu
                                @endif
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-400">Gak ada user yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $users->links() }}</div>