@if($search !== '')
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
        Hasil pencarian "<span class="font-medium">{{ $search }}</span>": {{ $suppliers->total() }} supplier ditemukan.
        <a href="{{ route('suppliers.index') }}" data-ajax-reset class="text-primary-700 dark:text-primary-400 hover:underline">Reset</a>
    </p>
@endif

<div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
    <table id="table-suppliers" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-left">
        <thead class="bg-gray-50 dark:bg-gray-700 text-xs font-semibold uppercase text-gray-700 dark:text-gray-400">
            <tr>
                <th scope="col" data-sort class="px-6 py-3 select-none">Kode</th>
                <th scope="col" data-sort class="px-6 py-3 select-none">Nama</th>
                <th scope="col" class="px-6 py-3">Klasifikasi</th>
                <th scope="col" class="px-6 py-3">Kota / Kab.</th>
                <th scope="col" class="px-6 py-3">Pajak</th>
                <th scope="col" class="px-6 py-3">Jenis</th>
                <th scope="col" class="px-6 py-3 text-center">Rekening</th>
                <th scope="col" class="px-6 py-3">Status</th>
                <th scope="col" class="px-6 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
            @forelse($suppliers as $s)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                    <td class="whitespace-nowrap px-6 py-4 dark:text-white">{{ $s->kode }}</td>
                    <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-900 dark:text-white">{{ $s->nama }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $s->klasifikasi === 'dalam_negeri' ? 'Dalam Negeri' : 'Luar Negeri' }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $s->domisiliKabupaten->nama ?? '-' }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $s->pajak === 'pkp' ? 'PKP' : 'Non-PKP' }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ str_replace('_', ' & ', strtoupper($s->jenis)) }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-center dark:text-white">{{ $s->rekenings_count }}</td>
                    <td class="whitespace-nowrap px-6 py-4">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700 dark:text-white">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 text-right space-x-3">
                        @canmenu('suppliers.index', 'edit', true)
                            <a href="{{ route('suppliers.edit', $s) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                        @endcanmenu
                        @canmenu('suppliers.index', 'delete', true)
                            <form action="{{ route('suppliers.destroy', $s) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus supplier ini beserta rekeningnya?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="font-medium text-red-600 dark:text-red-500 hover:underline">Hapus</button>
                            </form>
                        @endcanmenu
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-6 py-8 text-center text-gray-400">Belum ada supplier.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $suppliers->links() }}</div>