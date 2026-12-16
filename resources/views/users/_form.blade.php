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
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nama</label>
        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">NIK (dipakai buat login)</label>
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

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Departemen</label>
        <select name="department_id" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <option value="">— Pilih Departemen —</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}" {{ $currentDepartment == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Jabatan</label>
        <select name="position_id" class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <option value="">— Pilih Jabatan —</option>
            @foreach($positions as $position)
                <option value="{{ $position->id }}" {{ $currentPosition == $position->id ? 'selected' : '' }}>{{ $position->name }}</option>
            @endforeach
        </select>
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
            Password @if(isset($user)) <span class="text-xs text-gray-400">(kosongkan kalau tidak ingin ganti)</span> @endif
        </label>
        <input type="password" name="password" {{ isset($user) ? '' : 'required' }}
               class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
    </div>

    <div>
        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Konfirmasi Password</label>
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
