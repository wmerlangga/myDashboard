@extends('layouts.app')

@section('title', 'Manajemen Departemen')

@section('content')
    <div class="flex justify-between items-center mb-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">Daftar departemen untuk pengelompokan data karyawan.</p>
        
    </div>

    @if(session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm dark:bg-gray-700 dark:text-red-400">{{ session('error') }}</div>
    @endif

    <div class="flex items-center justify-between gap-3 mb-4">
        <div class="relative w-80">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-gray-400 text-sm"></i>
            </div>
            <input type="text" value="{{ $search }}" data-ajax-table-search="department-table-wrapper" placeholder="Cari departemen..."
                   class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full ps-9 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        </div>
        @canmenu('admin.departments.index', 'add', true)
        <button data-modal-target="modal-tambah-departemen" data-modal-toggle="modal-tambah-departemen" type="button"
                class="inline-flex items-center gap-2 text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-4 py-2">
            <i class="fa-solid fa-plus"></i> Departemen
        </button>
        @endcanmenu
    </div>
    

    <div id="department-table-wrapper" data-ajax-table>
        @include('departments._table', ['departments' => $departments, 'search' => $search])
    </div>

    @canmenu('admin.departments.index', 'add', true)
    {{-- Modal Flowbite: Tambah Departemen --}}
    <div id="modal-tambah-departemen" tabindex="-1" aria-hidden="true"
         class="{{ $errors->any() ? 'flex' : 'hidden' }} overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-md max-h-full">
            <div class="relative bg-white rounded-lg shadow dark:bg-gray-700">
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t dark:border-gray-600">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Tambah Departemen</h3>
                    <button type="button" class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center dark:hover:bg-gray-600 dark:hover:text-white"
                            data-modal-hide="modal-tambah-departemen">
                        <i class="fa-solid fa-xmark"></i>
                        <span class="sr-only">Tutup modal</span>
                    </button>
                </div>
                <form action="{{ route('admin.departments.store') }}" method="POST">
                    @csrf
                    <div class="p-4 md:p-5">
                        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nama Departemen <x-required /></label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="mis. Marketing"
                               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-600 dark:border-gray-500 dark:text-white">
                    </div>
                    <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b dark:border-gray-600">
                        <button type="submit" class="text-on-primary w-full bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcanmenu
@endsection