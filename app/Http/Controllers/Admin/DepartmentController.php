<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    // public function index()
    // {
    //     $departments = Department::withCount('users')->orderBy('name')->paginate(15);

    //     return view('admin.departments.index', compact('departments'));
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
                'html' => view('admin.departments._table', compact('departments', 'search'))->render(),
            ]);
        }
 
        return view('admin.departments.index', compact('departments', 'search'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
        ]);

        Department::create($data);

        return redirect()->route('admin.departments.index')->with('status', 'Departemen berhasil ditambahkan.');
    }

    public function edit(Department $department)
    {
        return view('admin.departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department->id)],
        ]);

        $department->update($data);

        return redirect()->route('admin.departments.index')->with('status', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Department $department)
    {
        if ($department->users()->exists()) {
            return back()->with('error', 'Departemen ini masih punya user/karyawan. Pindahkan dulu.');
        }

        $department->delete();

        return redirect()->route('admin.departments.index')->with('status', 'Departemen berhasil dihapus.');
    }
}
