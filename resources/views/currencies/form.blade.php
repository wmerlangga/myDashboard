@extends('layouts.app')
@section('title', $currency->exists ? 'Edit Kurs' : 'Tambah Kurs')
@section('content')
    @php
        $rows = old('rates', $currency->rates->take(30)->map(function ($rate) {
            return ['rate_date' => $rate->rate_date->format('d/m/Y'), 'sell_rate' => (float) $rate->sell_rate, 'buy_rate' => (float) $rate->buy_rate];
        })->all());
        $visible = max(count($rows), 1);
        $input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
    @endphp
    <form method="POST" action="{{ $currency->exists ? route('currencies.update', $currency) : route('currencies.store') }}" class="p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-3xl space-y-4 text-sm text-gray-900 dark:text-white">
        @csrf
        @if($currency->exists) @method('PUT') @endif
        @foreach($currency->rates->take(30) as $shown)
            <input type="hidden" name="shown_ids[]" value="{{ $shown->id }}">
        @endforeach
        <div class="grid gap-4 md:grid-cols-3">
            <label>Mata Uang <x-required /><input name="code" value="{{ old('code', $currency->code) }}" maxlength="3" required @if($currency->exists) readonly @endif class="{{ $input }}"></label>
            <label>Nama <x-required /><input name="name" value="{{ old('name', $currency->name) }}" required class="{{ $input }}"></label>
            <label>Simbol<input name="symbol" value="{{ old('symbol', $currency->symbol) }}" maxlength="10" class="{{ $input }}"></label>
        </div>
        <label class="block">Keterangan<textarea name="notes" rows="2" class="{{ $input }}">{{ old('notes', $currency->notes) }}</textarea></label>

        <div class="font-semibold">Kurs Detail (Tanggal, Jual, Beli)</div>
        @for($i = 0; $i < $visible + 15; $i++)
            <div class="grid gap-3 grid-cols-3 {{ $i >= $visible ? 'hidden' : '' }}" data-rate>
                <x-date-input name="rates[{{ $i }}][rate_date]" :value="$rows[$i]['rate_date'] ?? today()" />
                <input name="rates[{{ $i }}][sell_rate]" value="{{ $rows[$i]['sell_rate'] ?? '' }}" inputmode="decimal" placeholder="Jual" class="{{ $input }}">
                <input name="rates[{{ $i }}][buy_rate]" value="{{ $rows[$i]['buy_rate'] ?? '' }}" inputmode="decimal" placeholder="Beli" class="{{ $input }}">
            </div>
        @endfor
        <button type="button" class="text-primary-700 dark:text-primary-400 hover:underline" onclick="const row = document.querySelector('[data-rate].hidden'); if (row) row.classList.remove('hidden');">+ Tambah Kurs</button>
        <p class="text-xs text-gray-500">Yang ditampilkan 30 kurs terakhir. Baris tanpa nilai Jual dan Beli tidak disimpan. Kosongkan keduanya untuk menghapus.</p>

        <button class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg px-5 py-2.5">Simpan</button>
        <button type="button" onclick="location.href='{{ route('currencies.index') }}'" class="px-5 py-2.5 rounded-lg bg-gray-500 text-white">Batal</button>
    </form>
@endsection
