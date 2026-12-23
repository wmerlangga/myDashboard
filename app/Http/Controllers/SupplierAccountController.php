<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\User;
use App\Services\SupplierAccountService;
use Illuminate\Http\Request;

class SupplierAccountController extends Controller
{
    private $accounts;

    public function __construct(SupplierAccountService $accounts)
    {
        $this->accounts = $accounts;

        // Same gate as editing a supplier; canManage() is checked again in each action.
        $this->middleware('permission:suppliers.index,edit,strict');
    }

    public function store(Request $request, Supplier $supplier)
    {
        $this->authorizeManage();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ]);

        [$user, $password] = $this->accounts->createAccount($supplier, $data['name'], $data['email'] ?? null);

        return $this->backWithCredentials($supplier, $user, $password);
    }

    public function resetPassword(Supplier $supplier, User $user)
    {
        $this->authorizeManage();
        $this->ensureBelongsTo($supplier, $user);

        $password = $this->accounts->resetPassword($user);

        return $this->backWithCredentials($supplier, $user, $password);
    }

    public function toggle(Supplier $supplier, User $user)
    {
        $this->authorizeManage();
        $this->ensureBelongsTo($supplier, $user);

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->route('suppliers.edit', $supplier)
            ->with('status', 'Akun '.$user->nik.($user->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function authorizeManage(): void
    {
        abort_unless($this->accounts->canManage(auth()->user()), 403);
    }

    private function ensureBelongsTo(Supplier $supplier, User $user): void
    {
        abort_unless((int) $user->supplier_id === (int) $supplier->id, 404);
    }

    private function backWithCredentials(Supplier $supplier, User $user, string $password)
    {
        // Flashed: shown once on the edit page, never stored in plain text
        return redirect()->route('suppliers.edit', $supplier)
            ->with('status', 'Akun login siap dipakai.')
            ->with('new_account', ['login_id' => $user->nik, 'password' => $password]);
    }
}