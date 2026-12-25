@extends('layouts.app')

@section('title', 'Edit User / Karyawan')

@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow w-full">
        <form action="{{ route('admin.users.update', $user) }}" method="POST" enctype="multipart/form-data">
            @include('users._form')
        </form>
    </div>
@endsection
