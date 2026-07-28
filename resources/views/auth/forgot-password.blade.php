@extends('layouts.guest')

@section('title', 'Lupa password')

@section('content')
<p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
    Masukkan email Anda, kami akan mengirimkan link untuk membuat password baru.
    <span class="block mt-1 text-xs">Catatan: fitur ini cuma bisa dipakai kalau akun kamu punya email terdaftar. Kalau tidak, minta Administrator ganti password kamu lewat menu User Management.</span>
</p>
<form class="space-y-4 md:space-y-6" action="{{ route('password.email') }}" method="POST">
    @csrf
    <div>
        <label for="email" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg focus:ring-indigo-600 focus:border-indigo-600 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
               placeholder="nama@contoh.com">
    </div>
    <button type="submit" class="w-full text-white bg-indigo-600 hover:bg-indigo-700 focus:ring-4 focus:outline-none focus:ring-indigo-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center dark:bg-indigo-600 dark:hover:bg-indigo-700 dark:focus:ring-indigo-800">
        Kirim Link Reset Password
    </button>
</form>
@endsection
