@extends('layouts.app')

@section('title', 'Beranda Supplier')

@section('content')
    <div class="p-6 bg-white dark:bg-gray-800 rounded-lg shadow max-w-3xl">
        <p class="text-sm text-gray-500 dark:text-gray-400">Selamat datang,</p>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ auth()->user()->name }}</h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $supplier->nama }} ({{ $supplier->kode }})</p>
        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Menu transaksi akan muncul di sini setelah modul transaksinya dibuat.</p>
    </div>
@endsection