@extends('layouts.app')

@section('title', 'Manajemen Karyawan / User')

@section('content')
    <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">Data karyawan sekaligus akun login-nya. Cuma dari sini user baru bisa didaftarkan.</p>
    </div>

    @if(session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm dark:bg-gray-700 dark:text-red-400">{{ session('error') }}</div>
    @endif

    <div class="mb-3">
        <div class="flex justify-between items-center mb-4 gap-4">
            <div class="relative max-w-xs">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-gray-400 text-sm"></i>
                </div>
                <input type="text" data-table-search="table-users" placeholder="Cari user..."
                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full ps-9 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 text-white bg-indigo-600 hover:bg-indigo-700 font-medium rounded-lg text-sm px-4 py-2 whitespace-nowrap">
                <i class="fa-solid fa-plus"></i> Tambah User
            </a>
        </div>
    </div>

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
                @foreach($users as $user)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="sticky left-0 z-10 bg-white dark:bg-gray-800 px-6 py-4 dark:text-white shadow-[1px_0_0_0_rgba(0,0,0,0.1)] whitespace-nowrap">{{ $user->nik }}</td>
                        <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-900 dark:text-white">{{ $user->name }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $user->department->name ?? '-' }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-gray-500 dark:text-gray-400">{{ $user->position->name ?? '-' }}</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($user->role)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700">{{ $user->role->name }}</span>
                            @else
                                <span class="text-xs text-gray-400">Belum ada role</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right space-x-2">
                            <a href="{{ route('admin.users.edit', $user) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">Edit</a>
                            @if($user->id !== auth()->id())
                                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus user ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="font-medium text-red-600 dark:text-red-400 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
