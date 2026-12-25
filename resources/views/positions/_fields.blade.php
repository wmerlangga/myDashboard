<label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nama Jabatan <x-required /></label>
<input type="text" name="name" value="{{ old('name', $position->name ?? '') }}" required maxlength="255"
       class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

@unless(isset($position) && $position->is_supplier)
    <label class="flex items-start gap-2 mt-4 text-sm text-gray-700 dark:text-gray-300">
        <input type="checkbox" name="is_company_level" value="1" class="mt-1" @if(old('is_company_level', $position->is_company_level ?? false)) checked @endif>
        <span>Level perusahaan (tanpa departemen biasa, otomatis masuk departemen perusahaan)</span>
    </label>
@endunless
