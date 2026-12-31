@extends('layouts.app')
@section('title', $bank->exists ? 'Edit Bank' : 'Tambah Bank')
@section('content')
    <form method="POST" action="{{ $bank->exists ? route('banks.update', $bank) : route('banks.store') }}" class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-lg space-y-4 text-sm text-gray-900 dark:text-white">
        @csrf
        @if($bank->exists) @method('PUT') @endif
        @foreach(['code' => ['Kode', 20], 'name' => ['Nama', 255], 'letter' => ['ID (1 huruf, dipakai di No. Voucher)', 1], 'account_number' => ['No. Rekening', 50]] as $field => [$label, $max])
            <label class="block">{{ $label }} <x-required />
                <input name="{{ $field }}" value="{{ old($field, $bank->{$field}) }}" maxlength="{{ $max }}" required class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            </label>
        @endforeach
        <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan</button>
        <button type="button" onclick="location.href='{{ route('banks.index') }}'" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Batal</button>
    </form>
@endsection
