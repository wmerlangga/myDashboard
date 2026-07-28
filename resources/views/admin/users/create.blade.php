@extends('layouts.app')

@section('title', 'Tambah User / Karyawan')

@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-3xl">
        <form action="{{ route('admin.users.store') }}" method="POST">
            @include('admin.users._form')
        </form>
    </div>
@endsection
