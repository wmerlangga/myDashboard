@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="p-4 border-2 border-gray-200 border-dashed rounded-lg dark:border-gray-700">
        <div class="grid grid-cols-3 gap-4 mb-4">
            @for($i = 0; $i < 3; $i++)
                <div class="flex items-center justify-center h-24 rounded bg-gray-50 dark:bg-gray-800">
                    <p class="text-2xl text-gray-400 dark:text-gray-500">
                        <i class="fa-solid fa-plus"></i>
                    </p>
                </div>
            @endfor
        </div>

        <div class="flex items-center justify-center h-48 mb-4 rounded bg-gray-50 dark:bg-gray-800">
            <p class="text-2xl text-gray-400 dark:text-gray-500">
                <i class="fa-solid fa-plus"></i>
            </p>
        </div>

        <div class="grid grid-cols-2 gap-4 mb-4">
            @for($i = 0; $i < 4; $i++)
                <div class="flex items-center justify-center h-24 rounded bg-gray-50 dark:bg-gray-800">
                    <p class="text-2xl text-gray-400 dark:text-gray-500">
                        <i class="fa-solid fa-plus"></i>
                    </p>
                </div>
            @endfor
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Selamat datang, <strong>{{ auth()->user()->name }}</strong>! Ini adalah halaman dashboard contoh.
            Konten di atas hanya placeholder &mdash; silakan ganti sesuai kebutuhan. Sidebar di samping sepenuhnya
            dinamis, diambil dari tabel <code>menus</code> di database (lihat <code>MenuSeeder</code>).
        </p>
    </div>
@endsection
