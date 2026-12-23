<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Position;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SupplierAccountService
{
    /**
     * Who may create / reset / disable supplier login accounts.
     * Now: anyone with the Edit permission on the Supplier menu.
     * Want it stricter (Administrator only)? return $actor->isAdministrator();
     */
    public function canManage(User $actor): bool
    {
        return $actor->canMenu('suppliers.index', 'edit', true);
    }

    /**
     * Create a login account for a supplier.
     * Login ID = supplier code for the first account, then SUP00012-02, SUP00012-03, ...
     *
     * @return array [User $user, string $plainPassword] (show the password once, it is not stored)
     */
    public function createAccount(Supplier $supplier, string $name, ?string $email = null): array
    {
        $password = $this->generatePassword();

        $user = User::create([
            'name' => $name,
            'nik' => $this->nextLoginId($supplier),
            'email' => $email ?: null,
            'password' => Hash::make($password),
            'role_id' => Role::where('slug', 'supplier')->firstOrFail()->id,
            // Same permission matrix as employees: every supplier account is in the Supplier group
            'department_id' => Department::where('is_supplier', true)->firstOrFail()->id,
            'position_id' => Position::where('is_supplier', true)->firstOrFail()->id,
            'supplier_id' => $supplier->id,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        return [$user, $password];
    }

    public function resetPassword(User $user): string
    {
        $password = $this->generatePassword();

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => true,
        ])->save();

        return $password;
    }

    public function nextLoginId(Supplier $supplier): string
    {
        $number = User::withTrashed()->where('supplier_id', $supplier->id)->count() + 1;
        $candidate = $number === 1 ? $supplier->kode : sprintf('%s-%02d', $supplier->kode, $number);

        // Safety net: bump the number until the login ID is free
        while (User::withTrashed()->where('nik', $candidate)->exists()) {
            $number++;
            $candidate = sprintf('%s-%02d', $supplier->kode, $number);
        }

        return $candidate;
    }

    public function generatePassword(int $length = 10): string
    {
        // No look-alike characters (0/O, 1/l/I), so it can be read out over the phone
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }
}