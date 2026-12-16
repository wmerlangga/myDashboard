@extends('layouts.app')

@section('title', 'Manajemen Karyawan / User')

@section('content')
    <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">Data karyawan sekaligus akun login-nya. Cuma dari sini user baru bisa didaftarkan.</p>
    </div>

    @if(session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm dark:bg-gray-700 dark:text-red-400">{{ session('error') }}</div>
    @endif

    <div class="flex items-center justify-between gap-3 mb-4">
        <div class="relative w-80">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400 text-sm"></i>
            </div>
            <input type="text" value="{{ $search }}" data-ajax-table-search="user-table-wrapper"
                placeholder="Cari nama, NIK, atau email..."
                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full ps-9 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        </div>

        @canmenu('admin.users.index', 'add', true)
        <a href="{{ route('admin.users.create') }}"
        class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-400 text-on-primary font-medium rounded-lg text-sm px-4 py-2.5 whitespace-nowrap shrink-0">
            <i class="fa-solid fa-plus"></i>
            <span class="hidden sm:inline">Tambah User</span>
            <span class="sm:hidden">User</span>
        </a>
        @endcanmenu
    </div>

    {{-- data-ajax-table: diurus otomatis lewat logic generic di resources/js/app.js --}}
    <div id="user-table-wrapper" data-ajax-table>
        @include('users._table', ['users' => $users, 'search' => $search])
    </div>
@endsection