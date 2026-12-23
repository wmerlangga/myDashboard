<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function __construct()
    {
        // Akses dicek lewat menu "Departemen" (route_name admin.departments.index), mode strict.
        $this->middleware('permission:admin.departments.index,view,strict')->only('index');
        $this->middleware('permission:admin.departments.index,add,strict')->only('store');
        $this->middleware('permission:admin.departments.index,edit,strict')->only(['edit', 'update']);
        $this->middleware('permission:admin.departments.index,delete,strict')->only('destroy');
    }

    // public function index()
    // {
    //     $departments = Department::withCount('users')->orderBy('name')->paginate(15);

    //     return view('departments.index', compact('departments'));
    // }
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
 
        $departments = Department::withCount('users')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(15)
            ->appends(['search' => $search]);
 
        if ($request->ajax()) {
            return response()->json([
                'html' => view('departments._table', compact('departments', 'search'))->render(),
            ]);
        }
 
        return view('departments.index', compact('departments', 'search'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->whereNull('deleted_at')],
        ]);

        // The name is still unique in the DB, so bring back a soft-deleted department instead of inserting.
        $deletedDepartment = Department::onlyTrashed()->where('name', $data['name'])->first();

        if ($deletedDepartment) {
            $deletedDepartment->restore();
            $deletedDepartment->update($data);
        } else {
            Department::create($data);
        }

        return redirect()->route('admin.departments.index')->with('status', 'Departemen berhasil ditambahkan.');
    }

    public function edit(Department $department)
    {
        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department->id)],
        ], [
            'name.unique' => 'Nama sudah dipakai (termasuk oleh departemen yang sudah dihapus).',
        ]);

        $department->update($data);

        return redirect()->route('admin.departments.index')->with('status', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Department $department)
    {  
        if ($department->is_company_level || $department->is_supplier) {
            return back()->with('error', 'Departemen ini dipakai sistem (nama perusahaan / grup Supplier), tidak bisa dihapus.');
        }
        if ($department->users()->exists()) {
            return back()->with('error', 'Departemen ini masih punya user/karyawan. Pindahkan dulu.');
        }

        $department->delete();

        return redirect()->route('admin.departments.index')->with('status', 'Departemen berhasil dihapus.');
    }
}
