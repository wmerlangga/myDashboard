@extends('layouts.app')

@section('title', 'Master Supplier')

@section('content')
    @if(session('status'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 text-green-700 text-sm dark:bg-gray-700 dark:text-green-400">{{ session('status') }}</div>
    @endif

    <div class="flex items-center justify-between gap-3 mb-4">
        <div class="relative w-80">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400 text-sm"></i>
            </div>
            <input type="text" value="{{ $search }}" data-ajax-table-search="supplier-table-wrapper"
                placeholder="Cari kode atau nama..."
                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full ps-9 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        </div>

        @canmenu('suppliers.index', 'add', true)
        <a href="{{ route('suppliers.create') }}"
           class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-400 text-on-primary font-medium rounded-lg text-sm px-4 py-2.5 whitespace-nowrap shrink-0">
            <i class="fa-solid fa-plus"></i> Tambah Supplier
        </a>
        @endcanmenu
    </div>

    <div id="supplier-table-wrapper" data-ajax-table>
        @include('suppliers._table', ['suppliers' => $suppliers, 'search' => $search])
    </div>
@endsection