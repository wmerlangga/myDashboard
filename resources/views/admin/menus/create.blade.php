@extends('layouts.app')

@section('title', 'Tambah Menu')

@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-3xl">
        <form action="{{ route('admin.menus.store') }}" method="POST">
            @include('admin.menus._form')
        </form>
    </div>
@endsection
