@extends('layouts.app')

@section('title', 'Tambah Supplier')

@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-6xl">
        <form action="{{ route('suppliers.store') }}" method="POST">
            @include('suppliers._form')
        </form>
    </div>
@endsection