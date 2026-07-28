@extends('layouts.app')

@section('title', 'Edit Menu')

@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-3xl">
        <form action="{{ route('admin.menus.update', $menu) }}" method="POST">
            @include('admin.menus._form')
        </form>
    </div>
@endsection
