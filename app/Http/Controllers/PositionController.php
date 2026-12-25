<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\MenuPermission;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PositionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:admin.positions.index,view,strict')->only('index');
        $this->middleware('permission:admin.positions.index,add,strict')->only('store');
        $this->middleware('permission:admin.positions.index,edit,strict')->only(['edit', 'update']);
        $this->middleware('permission:admin.positions.index,delete,strict')->only('destroy');
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));

        $positions = Position::when($search !== '', function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%");
        })
            ->orderBy('name')
            ->paginate(15)
            ->appends(['search' => $search]);

        // Separate count query instead of a SQL join
        $userCounts = User::whereIn('position_id', $positions->pluck('id'))
            ->selectRaw('position_id, COUNT(*) as total')
            ->groupBy('position_id')
            ->pluck('total', 'position_id');

        if ($request->ajax()) {
            return response()->json([
                'html' => view('positions._table', compact('positions', 'userCounts', 'search'))->render(),
            ]);
        }

        return view('positions.index', compact('positions', 'userCounts', 'search'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePosition($request);

        DB::transaction(function () use ($data) {
            // The name stays unique in the DB, so bring back a soft-deleted position
            $deleted = Position::onlyTrashed()->where('name', $data['name'])->lockForUpdate()->first();

            if ($deleted) {
                $deleted->restore();
                $deleted->update($data);
            } else {
                Position::create($data);
            }
        });

        return redirect()->route('admin.positions.index')->with('status', 'Jabatan berhasil ditambahkan.');
    }

    public function edit(Position $position)
    {
        return view('positions.edit', compact('position'));
    }

    public function update(Request $request, Position $position)
    {
        $data = $this->validatePosition($request, $position);

        DB::transaction(function () use ($position, $data) {
            $record = Position::lockForUpdate()->findOrFail($position->id);

            // Supplier position is managed by the system, only its name may change
            if ($record->is_supplier) {
                unset($data['is_company_level']);
            }

            if (! $record->permission_key && $record->name !== $data['name']) {
                $data['permission_key'] = $record->name;
            }

            $record->update($data);

            if ($record->wasChanged('is_company_level')) {
                $this->syncRelatedDepartments($record);
            }
        });

        return redirect()->route('admin.positions.index')->with('status', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Position $position)
    {
        if ($position->is_supplier) {
            return back()->with('error', 'Jabatan ini dipakai sistem, tidak bisa dihapus.');
        }

        $deleted = DB::transaction(function () use ($position) {
            $record = Position::lockForUpdate()->findOrFail($position->id);

            if (User::where('position_id', $record->id)->exists()) {
                return false;
            }

            MenuPermission::where('position_id', $record->id)->delete();
            $record->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Jabatan ini masih dipakai user/karyawan. Pindahkan dulu.');
        }

        return redirect()->route('admin.positions.index')->with('status', 'Jabatan berhasil dihapus.');
    }

    private function validatePosition(Request $request, ?Position $position = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', $position
                ? Rule::unique('positions', 'name')->ignore($position->id)
                : Rule::unique('positions', 'name')->whereNull('deleted_at')],
        ], ['name.unique' => 'Nama sudah dipakai (termasuk oleh jabatan yang sudah dihapus).']);

        $data['is_company_level'] = $request->boolean('is_company_level');

        return $data;
    }

    // Company-level positions live in the company department, the others never do
    private function syncRelatedDepartments(Position $position): void
    {
        $companyDepartmentId = Department::where('is_company_level', true)->value('id');

        if ($position->is_company_level) {
            User::where('position_id', $position->id)->update(['department_id' => $companyDepartmentId]);
        } else {
            User::where('position_id', $position->id)->where('department_id', $companyDepartmentId)->update(['department_id' => null]);
        }

        // Permission rows for combinations that are no longer possible
        MenuPermission::where('position_id', $position->id)
            ->where('department_id', $position->is_company_level ? '!=' : '=', $companyDepartmentId)
            ->delete();
    }
}
