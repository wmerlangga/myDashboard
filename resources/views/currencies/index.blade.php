@extends('layouts.app')
@section('title', 'Kurs')
@section('content')
    @canmenu('currencies.index', 'add', true)
        <button type="button" onclick="location.href='{{ route('currencies.create') }}'" class="mb-4 text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-4 py-2">+ Tambah</button>
    @endcanmenu
    @canmenu('currencies.index', 'edit', true)
        <form method="POST" action="{{ route('currencies.fetch-rates') }}" class="inline-block mb-4">
            @csrf
            <button class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 text-gray-700 dark:text-gray-300 dark:border-gray-600">
                <i class="fa-solid fa-rotate"></i> Ambil Kurs BI
            </button>
        </form>
    @endcanmenu
    <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="min-w-full text-sm text-left text-gray-900 dark:text-white">
            <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase"><tr><th class="px-4 py-3">Mata Uang</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Simbol</th><th class="px-4 py-3">Aksi</th></tr></thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                @forelse($currencies as $currency)
                    <tr>
                        <td class="px-4 py-3">{{ $currency->code }}</td><td class="px-4 py-3">{{ $currency->name }}</td><td class="px-4 py-3">{{ $currency->symbol }}</td>
                        <td class="px-4 py-3 space-x-2 whitespace-nowrap">
                            @canmenu('currencies.index', 'edit', true)
                                <a href="{{ route('currencies.edit', $currency) }}" class="text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                            @endcanmenu
                            @canmenu('currencies.index', 'delete', true)
                                <form method="POST" action="{{ route('currencies.destroy', $currency) }}" class="inline" data-confirm="Yakin hapus data ini?">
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
    <div class="mt-4">{{ $currencies->links() }}</div>
    <x-confirm-modal />
@endsection
