@extends('layouts.app')
@section('title', 'Edit Departemen')
@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-lg">
        <form action="{{ route('admin.departments.update', $department) }}" method="POST">
            @include('admin.departments._form')
        </form>
    </div>
@endsection
