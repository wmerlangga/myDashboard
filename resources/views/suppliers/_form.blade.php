@csrf
@php
    $inp = 'bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white';
    $lbl = 'block mb-1.5 text-sm font-medium text-gray-900 dark:text-white';
    $rl  = 'lg:hidden block mb-1 text-xs font-medium text-gray-500 dark:text-gray-400';
    $rekRows = old('rekening', $supplier->exists ? $supplier->rekenings->toArray() : []);
@endphp

@if(session('error'))
    <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm dark:bg-gray-700 dark:text-red-400">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm dark:bg-gray-700 dark:text-red-400">
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="{{ $lbl }}">Kode</label>
            <input type="text" value="{{ $supplier->kode }}" readonly class="{{ $inp }} opacity-70">
        </div>
        <div class="md:col-span-2">
            <label class="{{ $lbl }}">Nama <x-required /></label>
            <input type="text" name="nama" value="{{ old('nama', $supplier->nama) }}" placeholder="Nama" class="{{ $inp }}">
        </div>
    </div>

    @include('suppliers._radio', ['name' => 'klasifikasi', 'title' => 'Klasifikasi', 'required' => true, 'options' => ['dalam_negeri' => 'Dalam Negeri', 'luar_negeri' => 'Luar Negeri']])

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @include('suppliers._alamat', ['prefix' => 'domisili', 'title' => 'Alamat Domisili'])
        @include('suppliers._alamat', ['prefix' => 'surat', 'title' => 'Alamat Surat Menyurat', 'sameToggle' => true])
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div><label class="{{ $lbl }}">Kontak</label><input type="text" name="kontak" value="{{ old('kontak', $supplier->kontak) }}" placeholder="Kontak" class="{{ $inp }}"></div>
        <div><label class="{{ $lbl }}">Telpon</label><input type="text" name="telpon" value="{{ old('telpon', $supplier->telpon) }}" placeholder="Telpon" class="{{ $inp }}"></div>
        <div><label class="{{ $lbl }}">Fax</label><input type="text" name="fax" value="{{ old('fax', $supplier->fax) }}" placeholder="Fax" class="{{ $inp }}"></div>
        <div><label class="{{ $lbl }}">Email</label><input type="email" name="email" value="{{ old('email', $supplier->email) }}" placeholder="Email" class="{{ $inp }}"></div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @include('suppliers._radio', ['name' => 'pajak', 'title' => 'Pajak', 'required' => true, 'options' => ['pkp' => 'PKP', 'non_pkp' => 'Non-PKP']])
        @include('suppliers._radio', ['name' => 'jenis', 'title' => 'Jenis', 'required' => true, 'options' => ['ho' => 'HO', 'ho_co' => 'HO & CO', 'co' => 'CO']])
        @include('suppliers._radio', ['name' => 'bisa_ubah_pajak', 'title' => 'Bisa ubah pajak setelah realisasi?', 'required' => true, 'options' => ['0' => 'Tidak', '1' => 'Ya']])
        @include('suppliers._radio', ['name' => 'is_active', 'title' => 'Status', 'required' => true, 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']])
    </div>

    <div>
        <label class="{{ $lbl }}">Keterangan</label>
        <textarea name="keterangan" rows="2" placeholder="Keterangan" class="{{ $inp }}">{{ old('keterangan', $supplier->keterangan) }}</textarea>
    </div>

    

    {{-- ============ DETAIL REKENING ============ --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                Detail Rekening
                <span id="rek-count" class="ml-1 px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700 dark:text-white">0</span>
            </h3>
            <span class="hidden md:block text-xs text-gray-500 dark:text-gray-400">Tab pindah kolom. Enter di kolom Mata Uang menambah rekening baru.</span>
        </div>

        <div class="hidden lg:grid lg:grid-cols-12 gap-3 px-3 mb-1 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">
            <div class="col-span-3">Nama Bank <x-required /></div>
            <div class="col-span-2">Nomor Rekening <x-required /></div>
            <div class="col-span-2">Nama Pemilik <x-required /></div>
            <div class="col-span-2">Jenis <x-required /></div>
            <div class="col-span-1">Mata Uang <x-required /></div>
            <div class="col-span-1">Status</div>
            <div class="col-span-1"></div>
        </div>

        <div id="rek-list" class="space-y-2"></div>

        <button type="button" id="rek-add"
                class="mt-3 w-full py-3 rounded-lg border-2 border-dashed border-primary-300 text-sm font-semibold text-primary-700 dark:text-primary-400 hover:bg-primary-50 dark:hover:bg-gray-700">
            <i class="fa-solid fa-plus"></i> Tambah rekening
        </button>
    </div>
    @if(! $supplier->exists && $canManageAccounts)
        <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
            <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-900 dark:text-white cursor-pointer">
                <input type="checkbox" id="create-account" name="create_account" value="1" {{ old('create_account') ? 'checked' : '' }}
                    class="rounded border-gray-300 text-primary-500">
                Buat akun login untuk supplier ini
            </label>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">ID login memakai kode supplier. Password awal dibuat otomatis dan ditampilkan sekali setelah disimpan.</p>

            <div id="account-fields" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4 mt-3">
                <div>
                    <label class="{{ $lbl }}">Nama pengguna <x-required /></label>
                    <input type="text" name="account_name" value="{{ old('account_name') }}" placeholder="Nama pemilik akun" class="{{ $inp }}">
                </div>
                <div>
                    <label class="{{ $lbl }}">Email (untuk lupa password)</label>
                    <input type="email" name="account_email" value="{{ old('account_email') }}" placeholder="Email" class="{{ $inp }}">
                </div>
            </div>
        </div>
    @endif
    <div class="flex items-center gap-3 pt-2">
        <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">Simpan</button>
        <a href="{{ route('suppliers.index') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:underline">Batal</a>
    </div>
</div>

<datalist id="mata-uang-list">
    @foreach(['IDR', 'USD', 'EUR', 'SGD', 'JPY', 'CNY', 'AUD', 'MYR'] as $cur)<option value="{{ $cur }}">@endforeach
</datalist>

{{-- Template 1 baris rekening. __i__ diganti nomor urut oleh JS. --}}
<template id="rek-template">
    <div data-rek-row class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 bg-white dark:bg-gray-800">
        <input type="hidden" data-f="id" name="rekening[__i__][id]">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-3">
                <span class="{{ $rl }}"><span class="js-no"></span>. Nama Bank <x-required /></span>
                <input type="text" data-f="nama_bank" name="rekening[__i__][nama_bank]" placeholder="Nama Bank" aria-label="Nama Bank" class="{{ $inp }}">
            </div>
            <div class="lg:col-span-2">
                <span class="{{ $rl }}">Nomor Rekening <x-required /></span>
                <input type="text" data-f="nomor_rekening" name="rekening[__i__][nomor_rekening]" placeholder="Nomor Rekening" aria-label="Nomor Rekening" class="{{ $inp }}">
            </div>
            <div class="lg:col-span-2">
                <span class="{{ $rl }}">Nama Pemilik Rek. <x-required /></span>
                <input type="text" data-f="nama_pemilik" name="rekening[__i__][nama_pemilik]" placeholder="Nama Pemilik" aria-label="Nama Pemilik Rek." class="{{ $inp }}">
            </div>
            <div class="lg:col-span-2">
                <span class="{{ $rl }}">Jenis Rekening <x-required /></span>
                <div class="flex h-[42px] rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm font-medium">
                    <label class="flex-1">
                        <input type="radio" class="sr-only peer" data-f="jenis_rekening" name="rekening[__i__][jenis_rekening]" value="lokal">
                        <span class="flex h-full items-center justify-center cursor-pointer bg-gray-50 text-gray-700 dark:bg-gray-700 dark:text-gray-300 peer-checked:bg-primary-500 peer-checked:text-on-primary">Lokal</span>
                    </label>
                    <label class="flex-1">
                        <input type="radio" class="sr-only peer" data-f="jenis_rekening" name="rekening[__i__][jenis_rekening]" value="luar_negeri">
                        <span class="flex h-full items-center justify-center cursor-pointer bg-gray-50 text-gray-700 dark:bg-gray-700 dark:text-gray-300 peer-checked:bg-primary-500 peer-checked:text-on-primary">Luar Negeri</span>
                    </label>
                </div>
            </div>
            <div class="lg:col-span-1">
                <span class="{{ $rl }}">Mata Uang <x-required /></span>
                <input type="text" list="mata-uang-list" data-f="mata_uang" name="rekening[__i__][mata_uang]" aria-label="Mata Uang" class="{{ $inp }}">
            </div>
            <div class="lg:col-span-1">
                <span class="{{ $rl }}">Status</span>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="rekening[__i__][is_active]" value="0">
                    <input type="checkbox" class="sr-only peer" data-f="is_active" name="rekening[__i__][is_active]" value="1">
                    <span class="relative w-9 h-5 rounded-full bg-gray-300 dark:bg-gray-600 peer-checked:bg-primary-500 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-4"></span>
                    <span class="text-xs text-gray-600 dark:text-gray-300 lg:sr-only">Aktif</span>
                </label>
            </div>
            <div class="lg:col-span-1 flex justify-end">
                <button type="button" class="js-toggle w-10 h-10 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="Detail lainnya"><i class="fa-solid fa-chevron-down"></i></button>
                <button type="button" class="js-remove w-10 h-10 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="Hapus rekening"><i class="fa-solid fa-trash"></i></button>
            </div>
        </div>

        <div class="js-panel hidden grid mt-3 p-3 rounded-lg border border-primary-200 bg-primary-50 dark:bg-gray-700 dark:border-gray-600 grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-3">
                <label class="{{ $lbl }}">Kode Bank</label>
                <input type="text" data-f="kode_bank" name="rekening[__i__][kode_bank]" placeholder="Kode Bank" class="{{ $inp }}">
            </div>
            <div class="md:col-span-3">
                {{-- Kode SWIFT cuma wajib kalau Jenis Rekening = Luar Negeri (bintang & badge muncul otomatis) --}}
                <label class="{{ $lbl }}">Kode SWIFT <span class="js-swift-star hidden"><x-required /></span> <span class="js-swift-req hidden ml-1 px-1.5 py-0.5 rounded text-[11px] font-semibold bg-primary-100 text-primary-800">Wajib untuk Luar Negeri</span></label>
                <input type="text" data-f="kode_swift" name="rekening[__i__][kode_swift]" placeholder="Kode SWIFT" class="{{ $inp }}">
            </div>
            <div class="md:col-span-6">
                <label class="{{ $lbl }}">Keterangan Lain</label>
                <input type="text" data-f="keterangan" name="rekening[__i__][keterangan]" placeholder="Keterangan Lain" class="{{ $inp }}">
            </div>
            <div class="md:col-span-6">
                <label class="{{ $lbl }}">Alamat Bank</label>
                <textarea rows="2" data-f="alamat_bank" name="rekening[__i__][alamat_bank]" placeholder="Alamat Bank" class="{{ $inp }}"></textarea>
            </div>
            <div class="md:col-span-6">
                <label class="{{ $lbl }}">Alamat Pemilik Rek.</label>
                <textarea rows="2" data-f="alamat_pemilik" name="rekening[__i__][alamat_pemilik]" placeholder="Alamat Pemilik Rek." class="{{ $inp }}"></textarea>
            </div>
        </div>
    </div>
</template>

<script>
(function () {
    var WILAYAH_URL = @json(route('wilayah.index'));
    var LEVELS = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];

    /* ============ Alamat bertingkat ============ */
    function fill(select, rows, selected) {
        select.innerHTML = '';
        var first = document.createElement('option');
        first.value = '';
        first.textContent = '— Pilih —';
        select.appendChild(first);
        rows.forEach(function (r) {
            var o = document.createElement('option');
            o.value = r.kode;
            o.textContent = r.nama;
            select.appendChild(o);
        });
        select.value = selected || '';
        select.disabled = rows.length === 0;
    }

    function load(select, level, parent, selected) {
        if (!parent) { fill(select, [], ''); return Promise.resolve(); }
        return fetch(WILAYAH_URL + '?level=' + level + '&parent=' + encodeURIComponent(parent), {
            headers: { 'Accept': 'application/json' }
        })
            .then(function (r) { return r.json(); })
            .then(function (rows) { fill(select, rows, selected); });
    }

    function initWilayah(group) {
        var s = {};
        LEVELS.forEach(function (l) { s[l] = group.querySelector('[data-level="' + l + '"]'); });

        function resetFrom(i) {
            for (; i < LEVELS.length; i++) { fill(s[LEVELS[i]], [], ''); }
        }
        s.provinsi.addEventListener('change', function () { resetFrom(1); load(s.kabupaten, 'kabupaten', s.provinsi.value); });
        s.kabupaten.addEventListener('change', function () { resetFrom(2); load(s.kecamatan, 'kecamatan', s.kabupaten.value); });
        s.kecamatan.addEventListener('change', function () { resetFrom(3); load(s.kelurahan, 'kelurahan', s.kecamatan.value); });

        // Mode edit / validasi gagal: isi ulang pilihan bertingkat dari nilai tersimpan
        load(s.kabupaten, 'kabupaten', s.provinsi.value, s.kabupaten.dataset.selected)
            .then(function () { return load(s.kecamatan, 'kecamatan', s.kabupaten.value, s.kecamatan.dataset.selected); })
            .then(function () { return load(s.kelurahan, 'kelurahan', s.kecamatan.value, s.kelurahan.dataset.selected); });
    }
    document.querySelectorAll('[data-wilayah]').forEach(initWilayah);

    var same = document.getElementById('surat-sama');
    if (same) {
        same.addEventListener('change', function () {
            if (!same.checked) return;
            var d = document.querySelector('[data-wilayah="domisili"]');
            var t = document.querySelector('[data-wilayah="surat"]');
            LEVELS.forEach(function (l) {
                var a = d.querySelector('[data-level="' + l + '"]');
                var b = t.querySelector('[data-level="' + l + '"]');
                b.innerHTML = a.innerHTML;
                b.value = a.value;
                b.disabled = a.disabled;
            });
            t.querySelector('textarea').value = d.querySelector('textarea').value;
            t.querySelector('input[name="surat_kode_pos"]').value = d.querySelector('input[name="domisili_kode_pos"]').value;
        });
    }

    // Supplier luar negeri: pilihan wilayah Indonesia disembunyikan
    function syncKlasifikasi() {
        var c = document.querySelector('input[name="klasifikasi"]:checked');
        var hide = !!c && c.value === 'luar_negeri';
        document.querySelectorAll('[data-wilayah-wrap]').forEach(function (el) { el.classList.toggle('hidden', hide); });
    }
    document.querySelectorAll('input[name="klasifikasi"]').forEach(function (r) { r.addEventListener('change', syncKlasifikasi); });
    syncKlasifikasi();

    /* ============ Detail rekening ============ */
    var list = document.getElementById('rek-list');
    var tpl = document.getElementById('rek-template').innerHTML;
    var initial = @json($rekRows);
    var counter = 0;

    function truthy(v) { return v === true || v === 1 || v === '1'; }

    function numberRows() {
        var rows = list.querySelectorAll('[data-rek-row]');
        rows.forEach(function (row, i) { row.querySelector('.js-no').textContent = i + 1; });
        document.getElementById('rek-count').textContent = rows.length;
    }

    function setOpen(row, open) {
        row.querySelector('.js-panel').classList.toggle('hidden', !open);
        var icon = row.querySelector('.js-toggle i');
        icon.classList.toggle('fa-chevron-down', !open);
        icon.classList.toggle('fa-chevron-up', open);
    }

    function syncJenis(row) {
        var luar = row.querySelector('input[data-f="jenis_rekening"]:checked').value === 'luar_negeri';
        row.querySelector('.js-swift-req').classList.toggle('hidden', !luar);
        row.querySelector('.js-swift-star').classList.toggle('hidden', !luar);
        // Luar negeri butuh SWIFT: buka panel detail otomatis kalau masih kosong
        if (luar && !row.querySelector('[data-f="kode_swift"]').value) setOpen(row, true);
    }

    function addRow(data, focus) {
        data = data || {};
        var box = document.createElement('div');
        box.innerHTML = tpl.replace(/__i__/g, counter++).trim();
        var row = box.firstElementChild;

        row.querySelectorAll('[data-f]').forEach(function (f) {
            var key = f.dataset.f, v = data[key];
            if (f.type === 'radio') {
                f.checked = f.value === (v || 'lokal');
            } else if (f.type === 'checkbox') {
                f.checked = data.is_active === undefined ? true : truthy(v);
            } else {
                f.value = (v === undefined || v === null) ? (key === 'mata_uang' ? 'IDR' : '') : v;
            }
        });

        row.querySelector('.js-toggle').addEventListener('click', function () {
            setOpen(row, row.querySelector('.js-panel').classList.contains('hidden'));
        });
        row.querySelector('.js-remove').addEventListener('click', function () {
            row.remove();
            numberRows();
        });
        row.querySelectorAll('input[data-f="jenis_rekening"]').forEach(function (r) {
            r.addEventListener('change', function () { syncJenis(row); });
        });

        list.appendChild(row);
        syncJenis(row);
        numberRows();
        if (focus) row.querySelector('[data-f="nama_bank"]').focus();
    }

    // Enter di kolom Mata Uang baris terakhir = tambah baris baru (Enter di input lain gak submit form)
    list.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
        e.preventDefault();
        var row = e.target.closest('[data-rek-row]');
        if (e.target.dataset.f === 'mata_uang' && row === list.lastElementChild) addRow({}, true);
    });
    document.getElementById('rek-add').addEventListener('click', function () { addRow({}, true); });

    (initial.length ? initial : [{}]).forEach(function (d) { addRow(d, false); });

    // Create-account checkbox: show the account fields only when it is ticked
    var createAccount = document.getElementById('create-account');
    if (createAccount) {
        var accountFields = document.getElementById('account-fields');
        var syncAccount = function () { accountFields.classList.toggle('hidden', !createAccount.checked); };
        createAccount.addEventListener('change', syncAccount);
        syncAccount();
    }
})();
</script>
