<?php

namespace App\Http\Controllers;

use App\Models\NumberSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NumberSetupController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:number-setups.index,view,strict')->only('index');
        $this->middleware('permission:number-setups.index,add,strict')->only(['create', 'store']);
        $this->middleware('permission:number-setups.index,edit,strict')->only(['edit', 'update']);
        $this->middleware('permission:number-setups.index,delete,strict')->only('destroy');
    }

    public function index()
    {
        return view('number-setups.index', ['setups' => NumberSetup::orderBy('code')->paginate(15)]);
    }

    public function create()
    {
        return view('number-setups.form', ['setup' => new NumberSetup(['digits' => 5, 'reset_period' => 'monthly'])]);
    }

    public function store(Request $request)
    {
        NumberSetup::create($this->validateSetup($request));

        return redirect()->route('number-setups.index')->with('status', 'Format nomor berhasil ditambahkan.');
    }

    public function edit(NumberSetup $numberSetup)
    {
        return view('number-setups.form', ['setup' => $numberSetup]);
    }

    public function update(Request $request, NumberSetup $numberSetup)
    {
        $data = $this->validateSetup($request, $numberSetup);
        $isUsed = DB::table('number_counters')->where('number_setup_id', $numberSetup->id)->exists();

        if ($isUsed && ($data['code'] !== $numberSetup->code || $data['reset_period'] !== $numberSetup->reset_period)) {
            throw ValidationException::withMessages(['code' => 'Format sudah dipakai, kode dan reset nomor tidak bisa diubah.']);
        }

        $numberSetup->update($data);

        return redirect()->route('number-setups.index')->with('status', 'Format nomor berhasil diperbarui.');
    }

    public function destroy(NumberSetup $numberSetup)
    {
        $numberSetup->delete();

        return redirect()->route('number-setups.index')->with('status', 'Format nomor berhasil dihapus.');
    }

    private function validateSetup(Request $request, ?NumberSetup $setup = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('number_setups', 'code')->ignore(optional($setup)->id)],
            'name' => ['required', 'string', 'max:255'],
            'format' => ['required', 'string', 'max:100'],
            'digits' => ['required', 'integer', 'between:1,10'],
            'reset_period' => ['required', Rule::in(['monthly', 'yearly', 'never'])],
        ], ['code.unique' => 'Kode sudah dipakai (termasuk oleh data yang sudah dihapus).']);

        $format = $data['format'];
        $hasMonth = preg_match('/\{(ROMAN_)?MONTH\}/', $format);
        $hasYear = preg_match('/\{YEAR2?\}/', $format);
        $rest = preg_replace('/\{(NUMBER|DAY|MONTH|ROMAN_MONTH|YEAR|YEAR2)\}/', '', $format);
        $error = null;

        if (strpos($format, '{NUMBER}') === false) {
            $error = 'Format wajib mengandung {NUMBER}.';
        } elseif (strpbrk($rest, '{}') !== false) {
            $error = 'Ada kode yang tidak dikenal di format.';
        } elseif ($data['reset_period'] === 'monthly' && ! ($hasMonth && $hasYear)) {
            $error = 'Reset bulanan butuh bulan dan tahun di format, supaya nomor tidak kembar.';
        } elseif ($data['reset_period'] === 'yearly' && ! $hasYear) {
            $error = 'Reset tahunan butuh tahun di format, supaya nomor tidak kembar.';
        }

        if ($error) {
            throw ValidationException::withMessages(['format' => $error]);
        }

        return $data;
    }
}
