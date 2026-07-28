<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Department;
use App\Models\Message;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index()
    {
        // Eager-load relasi lewat kode (Eloquent), bukan raw SQL join.
        $users = User::with(['role', 'department', 'position'])->orderBy('name')->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $positions = Position::orderBy('name')->get();

        return view('admin.users.create', compact('roles', 'departments', 'positions'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        User::create([
            'name' => $data['name'],
            'nik' => $data['nik'],
            'email' => $data['email'] ?? null,
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'position_id' => $data['position_id'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'birth_date' => $data['birth_date'] ?? null,
        ]);

        return redirect()->route('admin.users.index')->with('status', 'User berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $roles = Role::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $positions = Position::orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'roles', 'departments', 'positions'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user->id);

        $user->name = $data['name'];
        $user->nik = $data['nik'];
        $user->email = $data['email'] ?? null;
        $user->role_id = $data['role_id'] ?? null;
        $user->department_id = $data['department_id'] ?? null;
        $user->position_id = $data['position_id'] ?? null;
        $user->phone = $data['phone'] ?? null;
        $user->address = $data['address'] ?? null;
        $user->birth_date = $data['birth_date'] ?? null;

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()->route('admin.users.index')->with('status', 'User berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Kamu tidak bisa menghapus akun kamu sendiri.');
        }

        $conversationIds = Conversation::where('user_one_id', $user->id)
            ->orWhere('user_two_id', $user->id)
            ->pluck('id');

        Message::whereIn('conversation_id', $conversationIds)->delete();
        Conversation::whereIn('id', $conversationIds)->delete();

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'User berhasil dihapus.');
    }

    private function validated(Request $request, $ignoreId = null): array
    {
        $passwordRule = $ignoreId ? ['nullable', 'confirmed', Rules\Password::defaults()]
                                  : ['required', 'confirmed', Rules\Password::defaults()];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'max:50', Rule::unique('users', 'nik')->ignore($ignoreId)],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'password' => $passwordRule,
            'role_id' => ['nullable', 'exists:roles,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'birth_date' => ['nullable', 'date'],
        ]);
    }
}
