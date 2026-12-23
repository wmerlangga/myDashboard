@extends('layouts.app')
@section('title', $setup->exists ? 'Edit Format Nomor' : 'Tambah Format Nomor')
@section('content')
    @php($input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 mb-4 dark:bg-gray-700 dark:border-gray-600 dark:text-white')
    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-lg text-sm text-gray-900 dark:text-white">
        @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700">{{ $errors->first() }}</div>
        @endif

        <form action="{{ $setup->exists ? route('number-setups.update', $setup) : route('number-setups.store') }}" method="POST">
            @csrf
            @if($setup->exists) @method('PUT') @endif

            <label>Kode <x-required /></label>
            <input name="code" value="{{ old('code', $setup->code) }}" required placeholder="ADJK_RTL" class="{{ $input }}">

            <label>Nama <x-required /></label>
            <input name="name" value="{{ old('name', $setup->name) }}" required placeholder="Adjustment Keluar Retail" class="{{ $input }}">

            <label>Format <x-required /></label>
            <input id="format" name="format" value="{{ old('format', $setup->format) }}" required placeholder="ADJK/RTL/{NUMBER}/{ROMAN_MONTH}/{YEAR}" class="{{ $input }}">
            <p class="mb-4 text-gray-500">Kode: {NUMBER} {DAY} {MONTH} {ROMAN_MONTH} {YEAR} {YEAR2}<br>Contoh: <strong id="preview"></strong></p>

            <label>Digit Nomor <x-required /></label>
            <input id="digits" type="number" name="digits" min="1" max="10" value="{{ old('digits', $setup->digits) }}" required class="{{ $input }}">

            <label>Reset Nomor</label>
            <select name="reset_period" class="{{ $input }}">
                @foreach(['monthly' => 'Tiap bulan', 'yearly' => 'Tiap tahun', 'never' => 'Tidak pernah'] as $value => $label)
                    <option value="{{ $value }}" @if(old('reset_period', $setup->reset_period) === $value) selected @endif>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan</button>
            <a href="{{ route('number-setups.index') }}" class="ml-2 hover:underline">Batal</a>
        </form>
    </div>

    <script>
        (function () {
            const format = document.getElementById('format');
            const digits = document.getElementById('digits');

            function updatePreview() {
                const now = new Date();
                const month = now.getMonth();
                const values = {
                    NUMBER: '1'.padStart(Math.min(Number(digits.value) || 1, 10), '0'),
                    DAY: String(now.getDate()).padStart(2, '0'),
                    MONTH: String(month + 1).padStart(2, '0'),
                    ROMAN_MONTH: ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'][month],
                    YEAR: String(now.getFullYear()),
                    YEAR2: String(now.getFullYear()).slice(-2),
                };
                document.getElementById('preview').textContent =
                    format.value.replace(/\{(\w+)\}/g, (match, key) => values[key] ?? match);
            }

            format.addEventListener('input', updatePreview);
            digits.addEventListener('input', updatePreview);
            updatePreview();
        })();
    </script>
@endsection
