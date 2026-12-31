@extends('layouts.app')
@section('title', 'Bank')
@section('content')
    @canmenu('banks.index', 'add', true)
        <button type="button" onclick="location.href='{{ route('banks.create') }}'" class="mb-4 text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-4 py-2">+ Tambah</button>
    @endcanmenu
    <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="min-w-full text-sm text-left text-gray-900 dark:text-white">
            <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase"><tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">ID</th><th class="px-4 py-3">No. Rekening</th><th class="px-4 py-3">Aksi</th></tr></thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                @forelse($banks as $bank)
                    <tr>
                        <td class="px-4 py-3">{{ $bank->code }}</td><td class="px-4 py-3">{{ $bank->name }}</td><td class="px-4 py-3">{{ $bank->letter }}</td><td class="px-4 py-3">{{ $bank->account_number }}</td>
                        <td class="px-4 py-3 space-x-2 whitespace-nowrap">
                            @canmenu('banks.index', 'edit', true)
                                <a href="{{ route('banks.edit', $bank) }}" class="text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                            @endcanmenu
                            @canmenu('banks.index', 'delete', true)
                                <form method="POST" action="{{ route('banks.destroy', $bank) }}" class="inline" data-confirm="Yakin hapus data ini?">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endcanmenu
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $banks->links() }}</div>
    <x-confirm-modal />
@endsection
