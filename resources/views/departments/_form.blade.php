@csrf
@if(isset($department)) @method('PUT') @endif

<div>
    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nama Departemen <x-required /></label>
    <input type="text" name="name" value="{{ old('name', $department->name ?? '') }}" required
           class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
</div>

<div class="mt-6">
    <div class="flex justify-between items-center mb-4">
        <a href="{{ route('admin.departments.index') }}" class="inline-flex items-center text-white bg-gray-500 hover:bg-gray-600 font-medium rounded-lg text-sm px-5 py-2.5 transition-colors">Batal</a>
        <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">Simpan</button>
    </div>
</div>
