<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BankController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:banks.index,view,strict')->only('index');
        $this->middleware('permission:banks.index,add,strict')->only(['create', 'store']);
        $this->middleware('permission:banks.index,edit,strict')->only(['edit', 'update']);
        $this->middleware('permission:banks.index,delete,strict')->only('destroy');
    }

    public function index()
    {
        return view('banks.index', ['banks' => Bank::orderBy('code')->paginate(15)]);
    }

    public function create()
    {
        return view('banks.form', ['bank' => new Bank()]);
    }

    public function store(Request $request)
    {
        Bank::create($this->validateBank($request));

        return redirect()->route('banks.index')->with('status', 'Bank ditambahkan.');
    }

    public function edit(Bank $bank)
    {
        return view('banks.form', compact('bank'));
    }

    public function update(Request $request, Bank $bank)
    {
        $bank->update($this->validateBank($request, $bank));

        return redirect()->route('banks.index')->with('status', 'Bank diperbarui.');
    }

    public function destroy(Bank $bank)
    {
        if (Payment::where('bank_id', $bank->id)->exists()) {
            return back()->withErrors(['bank' => 'Bank sudah dipakai voucher, tidak bisa dihapus.']);
        }
        $bank->delete();

        return redirect()->route('banks.index')->with('status', 'Bank dihapus.');
    }

    private function validateBank(Request $request, ?Bank $bank = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('banks', 'code')->ignore(optional($bank)->id)],
            'name' => ['required', 'string', 'max:255'],
            'letter' => ['required', 'alpha', 'size:1'],
            'account_number' => ['required', 'string', 'max:50'],
        ]);
        $data['letter'] = strtoupper($data['letter']);

        return $data;
    }
}
