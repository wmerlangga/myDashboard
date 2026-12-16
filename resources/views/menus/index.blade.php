@extends('layouts.app')

@section('title', 'Manajemen Menu')

@section('content')
    <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Atur menu sidebar di sini. Menu tanpa role ditandai akan tampil untuk semua user yang login.
        </p>
    </div>

    @if(session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm dark:bg-gray-700 dark:text-red-400">{{ session('error') }}</div>
    @endif
    <div class="flex items-center justify-between gap-3 mb-4">
        <div class="relative w-80">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400 text-sm"></i>
            </div>
            <input type="text" data-table-search="table-menus" placeholder="Cari menu..."
                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full ps-9 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        </div>
        <a href="{{ route('admin.menus.create') }}" class="inline-flex items-center gap-2 text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-4 py-2 whitespace-nowrap">
            <i class="fa-solid fa-plus"></i> Tambah Menu
        </a>
    </div>

    <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
        <table id="table-menus" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-700 text-xs font-semibold uppercase text-gray-700 dark:text-gray-400">
                <tr>
                    <th scope="col" data-sort class="sticky left-0 z-20 bg-gray-50 dark:bg-gray-700 px-6 py-3 shadow-[1px_0_0_0_rgba(0,0,0,0.1)] select-none">Nama</th>
                    <th scope="col" class="px-6 py-3">Icon</th>
                    <th scope="col" data-sort class="px-6 py-3 select-none">Route / URL</th>
                    <th scope="col" class="px-6 py-3">Role</th>
                    <th scope="col" data-sort class="px-6 py-3 select-none">Urutan</th>
                    <th scope="col" class="px-6 py-3">Aktif</th>
                    <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                @foreach($parents as $parent)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="sticky left-0 z-10 bg-white dark:bg-gray-800 px-6 py-4 font-medium text-gray-900 dark:text-white shadow-[1px_0_0_0_rgba(0,0,0,0.1)] whitespace-nowrap">{{ $parent->name }}</td>
                        <td class="whitespace-nowrap px-6 py-4 dark:text-gray-400"><i class="{{ $parent->icon }}"></i></td>
                        <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $parent->route_name ?: $parent->url ?: '-' }}</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @forelse($parent->roles as $role)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700">{{ $role->name }}</span>
                            @empty
                                <span class="text-xs text-gray-400">Semua user</span>
                            @endforelse
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $parent->order }}</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($parent->is_active)
                                <span class="text-green-600 dark:text-green-400"><i class="fa-solid fa-circle-check"></i></span>
                            @else
                                <span class="text-gray-400"><i class="fa-solid fa-circle-xmark"></i></span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right space-x-2">
                            <a href="{{ route('admin.menus.permissions.edit', $parent) }}" class="font-medium text-gray-700 dark:text-gray-300 hover:underline"><i class="fa-solid fa-user-shield"></i> Permission</a>
                            <a href="{{ route('admin.menus.edit', $parent) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                            <form action="{{ route('admin.menus.destroy', $parent) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus menu ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="font-medium text-red-600 dark:text-red-500 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @foreach($parent->children as $child)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="sticky left-0 z-10 bg-white dark:bg-gray-800 px-6 py-4 pl-10 text-gray-700 dark:text-gray-300 shadow-[1px_0_0_0_rgba(0,0,0,0.1)] whitespace-nowrap">
                                <i class="fa-solid fa-turn-up fa-rotate-90 text-xs text-gray-400 mr-1"></i>{{ $child->name }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 dark:text-gray-400"><i class="{{ $child->icon }}"></i></td>
                            <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $child->route_name ?: $child->url ?: '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @forelse($child->roles as $role)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700">{{ $role->name }}</span>
                                @empty
                                    <span class="text-xs text-gray-400">Semua user</span>
                                @endforelse
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $child->order }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if($child->is_active)
                                    <span class="text-green-600 dark:text-green-400"><i class="fa-solid fa-circle-check"></i></span>
                                @else
                                    <span class="text-gray-400"><i class="fa-solid fa-circle-xmark"></i></span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right space-x-2">
<<<<<<< HEAD:resources/views/menus/index.blade.php
                                <a href="{{ route('admin.menus.permissions.edit', $child) }}" class="font-medium text-gray-700 dark:text-gray-300 hover:underline"><i class="fa-solid fa-user-shield"></i> Permission</a>
=======
>>>>>>> 3843cf51a8b2be7b4799d6c7de1acc7b4b693bc1:resources/views/admin/menus/index.blade.php
                                <a href="{{ route('admin.menus.edit', $child) }}" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Edit</a>
                                <form action="{{ route('admin.menus.destroy', $child) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus menu ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="font-medium text-red-600 dark:text-red-500 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
@endsection