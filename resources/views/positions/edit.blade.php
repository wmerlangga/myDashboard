@extends('layouts.app')
@section('title', 'Edit Jabatan')
@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-lg">
        <form action="{{ route('admin.positions.update', $position) }}" method="POST">
            @csrf @method('PUT')
            @include('positions._fields')
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="location.href='{{ route('admin.positions.index') }}'" class="text-white bg-gray-500 hover:bg-gray-600 font-medium rounded-lg text-sm px-5 py-2.5">Batal</button>
                <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">Simpan</button>
            </div>
        </form>
    </div>
@endsection
