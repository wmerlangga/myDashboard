@php
    $v = function ($field) use ($prefix, $supplier) {
        return old($prefix.'_'.$field, $supplier->{$prefix.'_'.$field});
    };
    $sel = 'bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white disabled:opacity-60';
    $lbl = 'block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300';
@endphp
<div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg" data-wilayah="{{ $prefix }}">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $title }}</h3>
        @if(!empty($sameToggle))
            <label class="inline-flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                <input type="checkbox" id="surat-sama" class="rounded border-gray-300 text-primary-500"> Sama dengan domisili
            </label>
        @endif
    </div>

    <div data-wilayah-wrap class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
        <div>
            <label class="{{ $lbl }}">Provinsi</label>
            <select name="{{ $prefix }}_provinsi" data-level="provinsi" class="{{ $sel }}">
                <option value="">— Pilih Provinsi —</option>
                @foreach($provinsi as $p)
                    <option value="{{ $p->kode }}" {{ (string) $v('provinsi') === $p->kode ? 'selected' : '' }}>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        @foreach(['kabupaten' => 'Kabupaten / Kota', 'kecamatan' => 'Kecamatan', 'kelurahan' => 'Kelurahan / Desa'] as $level => $text)
            <div>
                <label class="{{ $lbl }}">{{ $text }}</label>
                <select name="{{ $prefix }}_{{ $level }}" data-level="{{ $level }}" data-selected="{{ $v($level) }}" class="{{ $sel }}" disabled>
                    <option value="">— Pilih —</option>
                </select>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="sm:col-span-2">
            <label class="{{ $lbl }}">Alamat (jalan, nomor, RT/RW)</label>
            <textarea name="{{ $prefix }}_alamat" rows="2" placeholder="Alamat" class="{{ $sel }}">{{ $v('alamat') }}</textarea>
        </div>
        <div>
            <label class="{{ $lbl }}">Kode Pos</label>
            <input type="text" name="{{ $prefix }}_kode_pos" value="{{ $v('kode_pos') }}" maxlength="10" class="{{ $sel }}">
        </div>
    </div>
</div>