@csrf
@if(isset($user)) @method('PUT') @endif

@php
    $currentDepartment = old('department_id', $user->department_id ?? '');
    $currentPosition = old('position_id', $user->position_id ?? '');
    $currentRole = old('role_id', $user->role_id ?? '');
    $currentBirthDate = old('birth_date', isset($user) && $user->birth_date ? $user->birth_date->format('Y-m-d') : '');
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nama <x-required /></label>
        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">NIK (dipakai buat login) <x-required /></label>
        <input type="text" name="nik" value="{{ old('nik', $user->nik ?? '') }}" required
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Email (opsional, buat lupa password)</label>
        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Tanggal Lahir (opsional)</label>
        <input type="text" name="birth_date" value="{{ $currentBirthDate }}"
               datepicker datepicker-format="yyyy-mm-dd" datepicker-autohide autocomplete="off"
               placeholder="Pilih tanggal"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div id="department-field">
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Departemen <span id="department-required" class="hidden"><x-required /></span></label>
        <select name="department_id" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <option value="">— Pilih Departemen —</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}" data-company-level="{{ $department->is_company_level ? 1 : 0 }}" {{ $currentDepartment == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Jabatan</label>
        <select name="position_id" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <option value="">— Pilih Jabatan —</option>
            @foreach($positions as $position)
                <option value="{{ $position->id }}" data-company-level="{{ $position->is_company_level ? 1 : 0 }}" {{ $currentPosition == $position->id ? 'selected' : '' }}>{{ $position->name }}</option>
            @endforeach
        </select>
        <p id="position-hint" class="hidden mt-1.5 text-xs text-gray-500 dark:text-gray-400">Jabatan ini otomatis masuk departemen perusahaan (SATARA) dan departemennya tidak bisa diubah.</p>
    </div>

    {{-- Role cuma boleh diatur Administrator --}}
    @if(auth()->user()->isAdministrator())
    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Role Akses Sistem</label>
        <select name="role_id" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <option value="">— Tanpa Role —</option>
            @foreach($roles as $role)
                <option value="{{ $role->id }}" {{ $currentRole == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
            @endforeach
        </select>
    </div>
    @endif

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">No. HP (opsional)</label>
        <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Alamat (opsional)</label>
        <input type="text" name="address" value="{{ old('address', $user->address ?? '') }}"
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
            Password @unless(isset($user)) <x-required /> @endunless @if(isset($user)) <span class="text-xs text-gray-400">(kosongkan kalau tidak ingin ganti)</span> @endif
        </label>
        <input type="password" name="password" {{ isset($user) ? '' : 'required' }}
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Konfirmasi Password @unless(isset($user)) <x-required /> @endunless</label>
        <input type="password" name="password_confirmation" {{ isset($user) ? '' : 'required' }}
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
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
