<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Department;
use App\Models\Message;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\WilayahProvinsi;
use App\Services\FtpAttachmentService;
use RuntimeException;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function __construct()
    {
        // Akses dicek lewat menu "Karyawan" (route_name admin.users.index), mode strict.
        $this->middleware('permission:admin.users.index,view,strict')->only(['index', 'showPhoto']);
        $this->middleware('permission:admin.users.index,add,strict')->only(['create', 'store']);
        $this->middleware('permission:admin.users.index,edit,strict')->only(['edit', 'update']);
        $this->middleware('permission:admin.users.index,delete,strict')->only('destroy');
    }

    /**
     * Cuma Administrator yang boleh menentukan role. Non-admin yang punya akses Karyawan
     * gak boleh menaikkan role (dirinya atau orang lain) jadi Administrator.
     */
    private function canAssignRole(): bool
    {
        return auth()->user()->isAdministrator();
    }

    /**
     * Non-admin gak boleh menyentuh akun Administrator (edit/ganti password/hapus).
     */
    private function guardAdministratorTarget(User $user): void
    {  
        abort_if($user->isSupplier(), 404); // supplier accounts are managed on the Supplier page (reset password, deactivate)
        if (! auth()->user()->isAdministrator() && $user->isAdministrator()) {
            abort(403, 'Hanya Administrator yang boleh mengelola akun Administrator.');
        }
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));

        // Eager-load relasi lewat kode (Eloquent), bukan raw SQL join.
        $users = User::with(['role', 'department', 'position', 'supplier'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->appends(['search' => $search]); // link nomor halaman

        // Request AJAX (dari live search / klik pagination lewat JS) cuma butuh
        // HTML tabel+pagination-nya doang, gak perlu render ulang seluruh halaman
        // (navbar, sidebar, dst) -- makanya lebih smooth & lebih ringan.
        if ($request->ajax()) {
            return response()->json([
                'html' => view('users._table', compact('users', 'search'))->render(),
            ]);
        }

        return view('users.index', compact('users', 'search'));
    }

    public function create()
    {
        // Supplier role / department / position are system-managed (set when a supplier account is created)
        $roles = Role::where('slug', '!=', 'supplier')->orderBy('name')->get();
        $departments = Department::where('is_supplier', false)->orderBy('name')->get();
        $positions = Position::where('is_supplier', false)->orderBy('name')->get();

        $provinces = WilayahProvinsi::orderBy('nama')->get(['kode', 'nama']);

        return view('users.create', compact('roles', 'departments', 'positions', 'provinces'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $photo = $this->uploadPhoto($request);

        $this->saveOrRemovePhoto($photo, function () use ($request, $data, $photo) {
            $user = User::create($this->getProfileData($data) + [
            'photo' => $photo,
            'name' => $data['name'],
            'nik' => $data['nik'],
            'email' => $data['email'] ?? null,
            'password' => Hash::make($data['password']),
            'role_id' => $this->canAssignRole()
                ? ($data['role_id'] ?? null)
                : optional(Role::where('slug', 'guest')->first())->id,
            'department_id' => $data['department_id'] ?? null,
            'position_id' => $data['position_id'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'birth_date' => $data['birth_date'] ?? null,
            ]);
            app(FtpAttachmentService::class)->nameUpload($user, 'photo', 'karyawan');
        });

        return redirect()->route('admin.users.index')->with('status', 'User berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $this->guardAdministratorTarget($user);

        // Supplier role / department / position are system-managed (set when a supplier account is created)
        $roles = Role::where('slug', '!=', 'supplier')->orderBy('name')->get();
        $departments = Department::where('is_supplier', false)->orderBy('name')->get();
        $positions = Position::where('is_supplier', false)->orderBy('name')->get();

        $provinces = WilayahProvinsi::orderBy('nama')->get(['kode', 'nama']);

        return view('users.edit', compact('user', 'roles', 'departments', 'positions', 'provinces'));
    }

    public function update(Request $request, User $user)
    {
        $this->guardAdministratorTarget($user);

        $data = $this->validated($request, $user->id);

        $user->fill($this->getProfileData($data));
        $user->name = $data['name'];
        $user->nik = $data['nik'];
        $user->email = $data['email'] ?? null;
        if ($this->canAssignRole()) {
            $user->role_id = $data['role_id'] ?? null;
        }
        $user->department_id = $data['department_id'] ?? null;
        $user->position_id = $data['position_id'] ?? null;
        $user->phone = $data['phone'] ?? null;
        $user->address = $data['address'] ?? null;
        $user->birth_date = $data['birth_date'] ?? null;

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $oldPhoto = $user->photo;
        $photo = $this->uploadPhoto($request);

        if ($photo) {
            $user->photo = $photo;
        } elseif ($request->boolean('remove_photo')) {
            $user->photo = null;
        }

        $this->saveOrRemovePhoto($photo, function () use ($user) {
            $user->save();
            app(FtpAttachmentService::class)->nameUpload($user, 'photo', 'karyawan');
        });

        // Only after the database is saved
        if ($oldPhoto && $oldPhoto !== $user->photo) {
            app(FtpAttachmentService::class)->delete([$oldPhoto]);
        }

        return redirect()->route('admin.users.index')->with('status', 'User berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        $this->guardAdministratorTarget($user);

        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Kamu tidak bisa menghapus akun kamu sendiri.');
        }

        // Bersihin juga percakapan & pesan yang melibatkan user ini, biar gak
        // nyisain data "yatim" yang bikin halaman Live Chat error pas dibuka lagi.
        $conversationIds = \App\Models\Conversation::where('user_one_id', $user->id)
            ->orWhere('user_two_id', $user->id)
            ->pluck('id');

        \App\Models\Message::whereIn('conversation_id', $conversationIds)->delete();
        \App\Models\Conversation::whereIn('id', $conversationIds)->delete();

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'User berhasil dihapus.');
    }

    private function getProfileData(array $data): array
    {
        $fields = ['gender', 'religion', 'marital_status', 'province_code', 'regency_code', 'district_code', 'village_code', 'postal_code'];
        $profile = [];

        foreach ($fields as $field) {
            $profile[$field] = $data[$field] ?? null;
        }

        return $profile;
    }

    public function showOwnPhoto(Request $request)
    {
        // Cached by the browser so the FTP server is not called on every page
        return $this->showPhoto($request->user())->setMaxAge(86400);
    }

    public function showPhoto(User $user)
    {
        abort_unless($user->photo, 404);

        try {
            $temp = app(FtpAttachmentService::class)->downloadToTemp($user->photo);
        } catch (RuntimeException $e) {
            abort(404, $e->getMessage());
        }

        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $type = $types[pathinfo($user->photo, PATHINFO_EXTENSION)] ?? 'application/octet-stream';

        return response()->file($temp, ['Content-Type' => $type])->deleteFileAfterSend(true)->setPrivate();
    }

    private function uploadPhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        try {
            return app(FtpAttachmentService::class)->upload($request->file('photo'));
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['photo' => $e->getMessage().' Data tidak disimpan.']);
        }
    }

    // Removes the uploaded photo again when the database transaction fails
    private function saveOrRemovePhoto(?string $photo, callable $save): void
    {
        app(FtpAttachmentService::class)->transaction($save, [$photo]);
    }

    private function validated(Request $request, $ignoreId = null): array
    {
        $passwordRule = $ignoreId ? ['nullable', 'confirmed', Rules\Password::defaults()]
                                  : ['required', 'confirmed', Rules\Password::defaults()];

        $position = $request->filled('position_id') ? Position::find($request->input('position_id')) : null;

        // A department is required for department-bound positions only.
        $employeeDepartment = Rule::exists('departments', 'id')->whereNull('deleted_at')->where(function ($query) {
            $query->where('is_supplier', false);
        });

        $departmentRule = ($position && ! $position->is_company_level)
            ? ['required', $employeeDepartment]
            : ['nullable', $employeeDepartment];

        // Datepicker sends dd/mm/yyyy, the database uses yyyy-mm-dd
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) $request->input('birth_date'), $parts)
            && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
            $request->merge(['birth_date' => "$parts[3]-$parts[2]-$parts[1]"]);
        }

        $data = $request->validate([
            'gender' => ['nullable', Rule::in(array_keys(User::GENDERS))],
            'religion' => ['nullable', Rule::in(array_keys(User::RELIGIONS))],
            'marital_status' => ['nullable', Rule::in(array_keys(User::MARITAL_STATUSES))],
            'province_code' => ['nullable', 'exists:wilayah_provinsi,kode'],
            'regency_code' => ['nullable', Rule::exists('wilayah_kabupaten', 'kode')->where('kode_provinsi', (string) $request->input('province_code'))],
            'district_code' => ['nullable', Rule::exists('wilayah_kecamatan', 'kode')->where('kode_kabupaten', (string) $request->input('regency_code'))],
            'village_code' => ['nullable', Rule::exists('wilayah_kelurahan', 'kode')->where('kode_kecamatan', (string) $request->input('district_code'))],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'max:50', Rule::unique('users', 'nik')->ignore($ignoreId)],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'password' => $passwordRule,
            'role_id' => ['nullable', Rule::exists('roles', 'id')->whereNull('deleted_at')->where(function ($query) {
                $query->where('slug', '!=', 'supplier');
            })],
            'department_id' => $departmentRule,
            'position_id' => ['nullable', Rule::exists('positions', 'id')->whereNull('deleted_at')->where(function ($query) {
                $query->where('is_supplier', false);
            })],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before:today'],
        ], [
            'birth_date.date_format' => 'Tanggal lahir harus format dd/mm/yyyy.',
            'nik.unique' => 'NIK sudah dipakai (termasuk oleh user yang sudah dihapus).',
            'email.unique' => 'Email sudah dipakai (termasuk oleh user yang sudah dihapus).',
        ]);

        // Company-wide positions (General Manager, Director) never belong to a department.
        $companyDepartment = Department::where('is_company_level', true)->first();
        if ($position && $position->is_company_level) {
            // General Manager / Director always sit in SATARA, whatever the form says.
            $data['department_id'] = optional($companyDepartment)->id;
        } elseif ($companyDepartment && (int) ($data['department_id'] ?? 0) === (int) $companyDepartment->id) {
            // SATARA is reserved for company-level positions.
            throw ValidationException::withMessages([
                'department_id' => 'Departemen '.$companyDepartment->name.' hanya untuk jabatan General Manager atau Direktur.',
            ]);
        }

        return $data;
    }
}