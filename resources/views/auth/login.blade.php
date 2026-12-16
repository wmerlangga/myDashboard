@extends('layouts.guest')

@section('title', 'Masuk ke akun Anda')

@section('content')
<form class="space-y-4 md:space-y-6" action="{{ route('login') }}" method="POST">
    @csrf
    <div>
        <label for="nik" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">NIK</label>
        <input type="text" name="nik" id="nik" value="{{ old('nik') }}" required autofocus
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg focus:ring-primary-500 focus:border-primary-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
               placeholder="Masukkan NIK kamu">
    </div>
    <div>
        <label for="password" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Password</label>
        <input type="password" name="password" id="password" required
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg focus:ring-primary-500 focus:border-primary-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
               placeholder="••••••••">
    </div>
    <div class="flex items-center justify-between">
        <div class="flex items-start">
            <input id="remember" name="remember" type="checkbox" class="w-4 h-4 border border-gray-300 rounded bg-gray-50 focus:ring-3 focus:ring-primary-300 dark:bg-gray-700 dark:border-gray-600">
            <label for="remember" class="ms-2 text-sm text-gray-500 dark:text-gray-300">Ingat saya</label>
        </div>
        <a href="{{ route('password.request') }}" class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-400">Lupa password?</a>
    </div>
    <button type="submit" class="w-full text-on-primary bg-primary-500 hover:bg-primary-400 focus:ring-4 focus:outline-none focus:ring-primary-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center dark:bg-primary-500 dark:hover:bg-primary-400 dark:focus:ring-primary-800">
        Masuk
    </button>
</form>
@endsection
