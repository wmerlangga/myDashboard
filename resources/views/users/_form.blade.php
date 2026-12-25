@csrf
@if(isset($user)) @method('PUT') @endif

@php
    $currentDepartment = old('department_id', $user->department_id ?? '');
    $currentPosition = old('position_id', $user->position_id ?? '');
    $currentRole = old('role_id', $user->role_id ?? '');
    $currentBirthDate = old('birth_date', isset($user) && $user->birth_date ? $user->birth_date->format('d/m/Y') : '');
    $input = 'bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white disabled:opacity-60';
    $lbl = 'block mb-2 text-sm font-medium text-gray-900 dark:text-white';
@endphp

<div class="flex flex-col md:flex-row md:items-start gap-6">
    @php
        $photoUrl = isset($user) && $user->photo ? route('admin.users.photo', $user) . '?v=' . $user->updated_at->timestamp : null;
    @endphp
    <div class="w-full md:w-48 shrink-0 text-center">
        <div class="mb-2 text-sm font-medium text-gray-900 dark:text-white">Foto Karyawan</div>
        <label class="flex items-center justify-center w-40 h-52 mx-auto overflow-hidden border-2 border-dashed border-gray-300 rounded-lg cursor-pointer bg-gray-50 dark:bg-gray-700 dark:border-gray-600">
            <img id="photo-preview" src="{{ $photoUrl }}" alt="Foto karyawan" class="w-full h-full object-cover {{ $photoUrl ? '' : 'hidden' }}">
            <i id="photo-placeholder" class="fa-solid fa-user text-5xl text-gray-400 {{ $photoUrl ? 'hidden' : '' }}"></i>
            <input type="file" id="photo-input" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
        </label>
        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Klik untuk pilih. JPG, PNG, WEBP, maks 1 MB.</p>
        <input type="hidden" id="remove-photo" name="remove_photo" value="0">
        <button type="button" id="photo-remove" class="mt-1 text-sm text-red-600 hover:underline {{ $photoUrl ? '' : 'hidden' }}">Hapus foto</button>
    </div>

    <div class="flex-1 min-w-0 grid grid-cols-1 md:grid-cols-12 gap-4 content-start">
        <div class="md:col-span-3">
            <label class="{{ $lbl }}">NIK (untuk login) <x-required /></label>
            <input type="text" name="nik" value="{{ old('nik', $user->nik ?? '') }}" required maxlength="50" class="{{ $input }}">
        </div>
        <div class="md:col-span-6">
            <label class="{{ $lbl }}">Nama <x-required /></label>
            <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="255" class="{{ $input }}">
        </div>
        <div class="md:col-span-3">
            <label class="{{ $lbl }}">Tanggal Lahir</label>
            <input type="text" name="birth_date" value="{{ $currentBirthDate }}" datepicker datepicker-format="dd/mm/yyyy" autocomplete="off" placeholder="dd/mm/yyyy" class="{{ $input }}">
        </div>

        <div class="md:col-span-12 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4" data-region>
            <div>
                <label class="{{ $lbl }}">Provinsi</label>
                <select name="province_code" data-level="provinsi" class="{{ $input }}">
                    <option value="">— Pilih —</option>
                    @foreach($provinces as $province)
                        <option value="{{ $province->kode }}" @if((string) old('province_code', $user->province_code ?? '') === (string) $province->kode) selected @endif>{{ $province->nama }}</option>
                    @endforeach
                </select>
            </div>
            @foreach(['kabupaten' => ['regency_code', 'Kabupaten / Kota'], 'kecamatan' => ['district_code', 'Kecamatan'], 'kelurahan' => ['village_code', 'Kelurahan / Desa']] as $level => [$field, $title])
                <div>
                    <label class="{{ $lbl }}">{{ $title }}</label>
                    <select name="{{ $field }}" data-level="{{ $level }}" data-selected="{{ old($field, $user->{$field} ?? '') }}" class="{{ $input }}" disabled>
                        <option value="">— Pilih —</option>
                    </select>
                </div>
            @endforeach
        </div>
        <div class="md:col-span-9">
            <label class="{{ $lbl }}">Alamat (jalan, nomor, RT/RW)</label>
            <textarea name="address" rows="2" maxlength="500" class="{{ $input }}">{{ old('address', $user->address ?? '') }}</textarea>
        </div>
        <div class="md:col-span-3">
            <label class="{{ $lbl }}">Kode Pos</label>
            <input type="text" name="postal_code" value="{{ old('postal_code', $user->postal_code ?? '') }}" maxlength="10" inputmode="numeric" class="{{ $input }}">
        </div>

        <div class="md:col-span-4">
            <span class="{{ $lbl }}">Jenis Kelamin</span>
            <div class="flex flex-wrap gap-4 py-2.5 text-sm text-gray-900 dark:text-white">
                @foreach(\App\Models\User::GENDERS as $value => $text)
                    <label><input type="radio" name="gender" value="{{ $value }}" @if(old('gender', $user->gender ?? '') === $value) checked @endif> {{ $text }}</label>
                @endforeach
            </div>
        </div>
        <div class="md:col-span-4">
            <label class="{{ $lbl }}">Agama</label>
            <select name="religion" class="{{ $input }}">
                <option value="">— Pilih —</option>
                @foreach(\App\Models\User::RELIGIONS as $value => $text)
                    <option value="{{ $value }}" @if((string) old('religion', $user->religion ?? '') === (string) $value) selected @endif>{{ $text }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4">
            <label class="{{ $lbl }}">Status Pernikahan</label>
            <select name="marital_status" class="{{ $input }}">
                <option value="">— Pilih —</option>
                @foreach(\App\Models\User::MARITAL_STATUSES as $value => $text)
                    <option value="{{ $value }}" @if((string) old('marital_status', $user->marital_status ?? '') === (string) $value) selected @endif>{{ $text }}</option>
                @endforeach
            </select>
        </div>

        <div id="department-field" class="md:col-span-4">
            <label class="{{ $lbl }}">Departemen <span id="department-required" class="hidden"><x-required /></span></label>
            <select name="department_id" class="{{ $input }}">
                <option value="">— Pilih Departemen —</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}" data-company-level="{{ $department->is_company_level ? 1 : 0 }}" {{ $currentDepartment == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4">
            <label class="{{ $lbl }}">Jabatan</label>
            <select name="position_id" class="{{ $input }}">
                <option value="">— Pilih Jabatan —</option>
                @foreach($positions as $position)
                    <option value="{{ $position->id }}" data-company-level="{{ $position->is_company_level ? 1 : 0 }}" {{ $currentPosition == $position->id ? 'selected' : '' }}>{{ $position->name }}</option>
                @endforeach
            </select>
            <p id="position-hint" class="hidden mt-1.5 text-xs text-gray-500 dark:text-gray-400">Otomatis masuk departemen perusahaan.</p>
        </div>
        {{-- Role cuma boleh diatur Administrator --}}
        @if(auth()->user()->isAdministrator())
        <div class="md:col-span-4">
            <label class="{{ $lbl }}">Role Akses Sistem</label>
            <select name="role_id" class="{{ $input }}">
                <option value="">— Tanpa Role —</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ $currentRole == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
        @endif

        <div class="md:col-span-8">
            <label class="{{ $lbl }}">Email (buat lupa password)</label>
            <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" maxlength="255" class="{{ $input }}">
        </div>
        <div class="md:col-span-4">
            <label class="{{ $lbl }}">No. HP</label>
            <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}" maxlength="30" inputmode="tel" class="{{ $input }}">
        </div>
        <div class="md:col-span-6">
            <label class="{{ $lbl }}">Password @unless(isset($user)) <x-required /> @endunless @if(isset($user)) <span class="text-xs text-gray-400">(kosongkan kalau tidak diganti)</span> @endif</label>
            <input type="password" name="password" {{ isset($user) ? '' : 'required' }} class="{{ $input }}">
        </div>
        <div class="md:col-span-6">
            <label class="{{ $lbl }}">Konfirmasi Password @unless(isset($user)) <x-required /> @endunless</label>
            <input type="password" name="password_confirmation" {{ isset($user) ? '' : 'required' }} class="{{ $input }}">
        </div>
    </div>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center text-white bg-gray-500 hover:bg-gray-600 font-medium rounded-lg text-sm px-5 py-2.5 transition-colors">Batal</a>
    <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">
        Simpan
    </button>
</div>

<script>
    (function () {
        var input = document.getElementById('photo-input');
        var preview = document.getElementById('photo-preview');
        var placeholder = document.getElementById('photo-placeholder');
        var remove = document.getElementById('photo-remove');
        var flag = document.getElementById('remove-photo');

        function show(url) {
            if (url) preview.src = url;
            preview.classList.toggle('hidden', !url);
            placeholder.classList.toggle('hidden', !!url);
            remove.classList.toggle('hidden', !url);
        }

        input.addEventListener('change', function () {
            var file = input.files[0];
            if (!file) return;
            if (file.size > 1024 * 1024) {
                input.value = '';
                alert('Ukuran foto maksimal 1 MB.');
                return;
            }
            flag.value = '0';
            show(URL.createObjectURL(file));
        });
        remove.addEventListener('click', function () {
            input.value = '';
            flag.value = '1';
            show(null);
        });
    })();

    (function () {
        var position = document.querySelector('select[name="position_id"]');
        var department = document.querySelector('select[name="department_id"]');
        var hint = document.getElementById('position-hint');
        if (!position || !department) return;

        function isCompany(option) { return !!option && option.dataset.companyLevel === '1'; }
        var companyDepartment = Array.prototype.filter.call(department.options, isCompany)[0];

        // General Manager / Director <-> SATARA (the company department), in both directions.
        function sync() {
            var pos = position.options[position.selectedIndex];
            var posCompany = isCompany(pos);

            // 1) Company-level position: department is SATARA and locked
            if (posCompany && companyDepartment) {
                department.value = companyDepartment.value;
            }
            department.disabled = posCompany;

            // 2) A normal position can never be in SATARA
            if (position.value && !posCompany && isCompany(department.options[department.selectedIndex])) {
                department.value = '';
            }

            var depCompany = isCompany(department.options[department.selectedIndex]);

            // 3) Positions list: SATARA -> only company-level positions; another department -> hide them.
            //    When the department is locked by the position, keep all positions so it can be changed back.
            Array.prototype.forEach.call(position.options, function (o) {
                if (!o.value) return;
                var hide = false;
                if (!posCompany) {
                    if (depCompany) hide = !isCompany(o);
                    else if (department.value) hide = isCompany(o);
                }
                o.hidden = hide;
                o.disabled = hide;
            });

            // 4) SATARA is only selectable while no normal position is chosen
            if (companyDepartment) {
                var blocked = !!position.value && !posCompany;
                companyDepartment.hidden = blocked;
                companyDepartment.disabled = blocked;
            }

            // Department is required for every normal (department-bound) position
            var departmentStar = document.getElementById('department-required');
            if (departmentStar) departmentStar.classList.toggle('hidden', !(position.value && !posCompany));

            if (hint) hint.classList.toggle('hidden', !posCompany);
        }

        position.addEventListener('change', sync);
        department.addEventListener('change', sync);
        sync();
    })();
</script>

<script>
    (function () {
        var url = @json(route('wilayah.index'));
        var group = document.querySelector('[data-region]');
        var levels = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];
        var selects = levels.map(function (level) { return group.querySelector('[data-level="' + level + '"]'); });

        function fill(select, rows, selected) {
            select.innerHTML = '';
            select.add(new Option('— Pilih —', ''));
            rows.forEach(function (row) { select.add(new Option(row.nama, row.kode)); });
            select.value = selected || '';
            select.disabled = rows.length === 0;
        }

        function load(index, selected) {
            var parent = selects[index - 1].value;
            if (!parent) { fill(selects[index], [], ''); return Promise.resolve(); }
            return fetch(url + '?level=' + levels[index] + '&parent=' + encodeURIComponent(parent), { headers: { Accept: 'application/json' } })
                .then(function (response) { return response.json(); })
                .then(function (rows) { fill(selects[index], rows, selected); });
        }

        selects.slice(0, 3).forEach(function (select, index) {
            select.addEventListener('change', function () {
                for (var i = index + 1; i < 4; i++) fill(selects[i], [], '');
                load(index + 1);
            });
        });

        load(1, selects[1].dataset.selected)
            .then(function () { return load(2, selects[2].dataset.selected); })
            .then(function () { return load(3, selects[3].dataset.selected); });
    })();
</script>
