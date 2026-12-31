<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\InvoiceExchange;
use App\Models\Payment;
use App\Services\BankIndonesiaRateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CurrencyController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:currencies.index,view,strict')->only('index');
        $this->middleware('permission:currencies.index,add,strict')->only(['create', 'store']);
        $this->middleware('permission:currencies.index,edit,strict')->only(['edit', 'update', 'fetchRates']);
        $this->middleware('permission:currencies.index,delete,strict')->only('destroy');
    }

    public function index()
    {
        return view('currencies.index', ['currencies' => Currency::orderBy('code')->paginate(15)]);
    }

    public function create()
    {
        return view('currencies.form', ['currency' => new Currency()]);
    }

    public function store(Request $request)
    {
        $this->save($request, new Currency());

        return redirect()->route('currencies.index')->with('status', 'Mata uang ditambahkan.');
    }

    public function edit(Currency $currency)
    {
        return view('currencies.form', compact('currency'));
    }

    public function update(Request $request, Currency $currency)
    {
        $this->save($request, $currency);

        return redirect()->route('currencies.index')->with('status', 'Kurs diperbarui.');
    }

    public function fetchRates(BankIndonesiaRateService $rates)
    {
        $result = $rates->importRates();
        $response = back()->with('status', $result['added'].' kurs baru diambil dari Bank Indonesia.');

        return $result['failed']
            ? $response->withErrors(['currency' => 'Gagal mengambil kurs: '.implode(', ', $result['failed']).'.'])
            : $response;
    }

    public function destroy(Currency $currency)
    {
        $isUsed = Payment::where('currency_code', $currency->code)->exists()
            || InvoiceExchange::where('currency', $currency->code)->exists();

        if ($isUsed || $currency->code === 'IDR') {
            return back()->withErrors(['currency' => 'Mata uang sedang dipakai, tidak bisa dihapus.']);
        }
        $currency->delete();

        return redirect()->route('currencies.index')->with('status', 'Mata uang dihapus.');
    }

    private function save(Request $request, Currency $currency): void
    {
        // Empty rows are ignored; dd/mm/yyyy and thousands separators are normalised
        $rates = [];
        foreach ((array) $request->input('rates') as $row) {
            if (! filled($row['sell_rate'] ?? null) && ! filled($row['buy_rate'] ?? null)) {
                continue;
            }
            if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) ($row['rate_date'] ?? ''), $parts)) {
                $row['rate_date'] = "$parts[3]-$parts[2]-$parts[1]";
            }
            $row['sell_rate'] = str_replace(',', '', (string) ($row['sell_rate'] ?? ''));
            $row['buy_rate'] = str_replace(',', '', (string) ($row['buy_rate'] ?? ''));
            $rates[] = $row;
        }
        $request->merge(['rates' => $rates, 'code' => $currency->exists ? $currency->code : strtoupper((string) $request->input('code'))]);

        $data = $request->validate([
            'code' => ['required', 'alpha', 'size:3', Rule::unique('currencies', 'code')->ignore($currency->id)],
            'name' => ['required', 'string', 'max:255'],
            'symbol' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rates' => ['array'],
            'rates.*.rate_date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'rates.*.sell_rate' => ['required', 'numeric', 'gt:0'],
            'rates.*.buy_rate' => ['required', 'numeric', 'gt:0'],
        ]);

        DB::transaction(function () use ($currency, $data) {
            $currency->fill(collect($data)->except('rates')->all())->save();
            // Only the rows shown in the form are replaced, older history stays
            $currency->rates()->whereIn('id', (array) request('shown_ids'))->delete();
            foreach ($data['rates'] ?? [] as $rate) {
                $currency->rates()->whereDate('rate_date', $rate['rate_date'])->delete();
                $currency->rates()->create($rate);
            }
        });
    }
}
