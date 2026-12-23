@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-6xl">
        <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
            @method('PUT')
            @include('suppliers._form')
        </form>
    </div>
    @include('suppliers._accounts')
@endsection