@if($canManageAccounts)
<div class="mt-6 p-4 bg-white dark:bg-gray-800 rounded-lg shadow max-w-6xl">
    <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-3">Akun Login Supplier</h3>

    @if(session('new_account'))
        @php $new = session('new_account'); @endphp
        <div class="mb-4 p-4 rounded-lg border border-primary-200 bg-primary-50 dark:bg-gray-700 dark:border-gray-600">
            <p class="mb-3 text-sm font-medium text-gray-900 dark:text-white">Berikan data ini ke supplier. Password hanya ditampilkan sekali ini.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach(['ID login' => $new['login_id'], 'Password sementara' => $new['password']] as $label => $value)
                    <div>
                        <label class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
                        <div class="flex gap-2">
                            <input type="text" readonly value="{{ $value }}"
                                   class="flex-1 font-mono bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                            <button type="button" data-copy="{{ $value }}"
                                    class="px-3 text-sm font-medium rounded-lg border border-gray-300 text-gray-700 dark:border-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Salin</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="w-full overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-700 text-xs font-semibold uppercase text-gray-700 dark:text-gray-400">
                <tr>
                    <th class="px-6 py-3">ID Login</th>
                    <th class="px-6 py-3">Nama</th>
                    <th class="px-6 py-3">Email</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                @forelse($supplier->users as $account)
                    <tr>
                        <td class="whitespace-nowrap px-6 py-3 font-mono dark:text-white">{{ $account->nik }}</td>
                        <td class="whitespace-nowrap px-6 py-3 text-gray-900 dark:text-white">{{ $account->name }}</td>
                        <td class="whitespace-nowrap px-6 py-3 text-gray-500 dark:text-gray-400">{{ $account->email ?? '-' }}</td>
                        <td class="whitespace-nowrap px-6 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700 dark:text-white">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            @if($account->must_change_password)
                                <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">belum ganti password</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-3 text-right space-x-3">
                            <form action="{{ route('suppliers.accounts.reset-password', [$supplier, $account]) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Reset password akun {{ $account->nik }}? Password lama gak berlaku lagi.')">
                                @csrf
                                <button type="submit" class="font-medium text-primary-700 dark:text-primary-400 hover:underline">Reset password</button>
                            </form>
                            <form action="{{ route('suppliers.accounts.toggle', [$supplier, $account]) }}" method="POST" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="font-medium text-red-600 dark:text-red-500 hover:underline">{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-6 text-center text-gray-400">Belum ada akun login.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form action="{{ route('suppliers.accounts.store', $supplier) }}" method="POST" class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
        @csrf
        <div>
            <label class="block mb-1.5 text-sm font-medium text-gray-900 dark:text-white">Nama pengguna <x-required /></label>
            <input type="text" name="name" placeholder="Nama pemilik akun"
                   class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        </div>
        <div>
            <label class="block mb-1.5 text-sm font-medium text-gray-900 dark:text-white">Email (untuk lupa password)</label>
            <input type="email" name="email" placeholder="Email"
                   class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
        </div>
        <div>
            <button type="submit" class="text-on-primary bg-primary-500 hover:bg-primary-400 font-medium rounded-lg text-sm px-5 py-2.5">Tambah akun</button>
        </div>
    </form>
</div>

<script>
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            navigator.clipboard.writeText(button.dataset.copy).then(function () {
                button.textContent = 'Tersalin';
            });
        });
    });
</script>
@endif