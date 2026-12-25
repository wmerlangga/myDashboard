@extends('layouts.app')

@section('title', 'Manajemen Jabatan')

@section('content')
    @if(session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm dark:bg-gray-700 dark:text-red-400">{{ session('error') }}</div>
    @endif

    <div class="flex items-center justify-between gap-3 mb-4">
        <input type="text" value="{{ $search }}" data-ajax-table-search="position-table-wrapper" placeholder="Cari jabatan..."
               class="w-80 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        @canmenu('admin.positions.index', 'add', true)
            <button data-modal-target="modal-add-position" data-modal-toggle="modal-add-position" type="button"
                    class="inline-flex items-center gap-2 text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-4 py-2">
                <i class="fa-solid fa-plus"></i> Jabatan
            </button>
        @endcanmenu
    </div>

    <div id="position-table-wrapper" data-ajax-table>
        @include('positions._table')
    </div>

    @canmenu('admin.positions.index', 'add', true)
        <div id="modal-add-position" tabindex="-1" aria-hidden="true"
             class="{{ $errors->any() ? 'flex' : 'hidden' }} overflow-y-auto fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-full">
            <div class="relative p-4 w-full max-w-md">
                <div class="relative bg-white rounded-lg shadow dark:bg-gray-700 p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Tambah Jabatan</h3>
                        <button type="button" data-modal-hide="modal-add-position" class="text-gray-400 hover:text-gray-900 dark:hover:text-white" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <form action="{{ route('admin.positions.store') }}" method="POST">
                        @csrf
                        @include('positions._fields')
                        <button type="submit" class="mt-5 w-full text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    @endcanmenu

    <x-confirm-modal />
@endsection
