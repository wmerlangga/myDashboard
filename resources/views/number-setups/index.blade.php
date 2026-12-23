@extends('layouts.app')
@section('title', 'Number Setup')
@section('content')
    @canmenu('number-setups.index', 'add', true)
        <a href="{{ route('number-setups.create') }}" class="inline-block mb-4 text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-4 py-2">+ Format Nomor</a>
    @endcanmenu

    <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="min-w-full text-sm text-left text-gray-900 dark:text-white">
            <thead class="bg-gray-50 dark:bg-gray-700 text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Kode</th>
                    <th class="px-6 py-3">Nama</th>
                    <th class="px-6 py-3">Format</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                @forelse($setups as $setup)
                    <tr>
                        <td class="px-6 py-4">{{ $setup->code }}</td>
                        <td class="px-6 py-4">{{ $setup->name }}</td>
                        <td class="px-6 py-4">{{ $setup->format }}</td>
                        <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                            @canmenu('number-setups.index', 'edit', true)
                                <a href="{{ route('number-setups.edit', $setup) }}" class="text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                            @endcanmenu
                            @canmenu('number-setups.index', 'delete', true)
                                <form action="{{ route('number-setups.destroy', $setup) }}" method="POST" class="inline" data-confirm="Yakin hapus format ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endcanmenu
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-gray-400">Belum ada format nomor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $setups->links() }}</div>
    <x-confirm-modal />
@endsection
