<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Currency;
use App\Models\Payment;
use App\Models\Supplier;
use App\Services\PaymentService;
use App\Services\TransactionNumberService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    private $payments;

    public function __construct(PaymentService $payments)
    {
        $this->payments = $payments;
    }

    public function index(Request $request)
    {
        [$tier, $settings] = $this->resolveTier($request);
        $search = trim((string) $request->query('search'));

        $records = Payment::with('supplier')
            ->where('tier', $tier)
            ->when($search !== '', function ($query) use ($search) {
                $query->where('voucher_number', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10)
            ->appends(['search' => $search]);

        return view('payments.index', compact('tier', 'settings', 'records', 'search'));
    }

    public function create(Request $request)
    {
        return $this->showForm($request, new Payment(['payment_date' => today(), 'currency_code' => 'IDR']));
    }

    public function edit(Request $request, Payment $payment)
    {
        $this->ensureDraft($request, $payment);

        return $this->showForm($request, $payment);
    }

    public function store(Request $request, TransactionNumberService $numberService)
    {
        [$tier] = $this->resolveTier($request);
        $data = $this->validateInput($request);

        $record = DB::transaction(function () use ($request, $numberService, $tier, $data) {
            [$attributes, $items] = $this->buildVoucher($tier, $data);
            $date = Carbon::parse($data['payment_date']);
            $sequence = $numberService->generateSequence('PAYMENT_VOUCHER', $date);

            $record = Payment::create($attributes + [
                'tier' => $tier,
                'created_by' => $request->user()->id,
                // Example KKTL26001: method, bank letter, month letter (A-L), year, running number
                'voucher_number' => $this->buildPrefix($data).chr(64 + $date->month).$date->format('y').str_pad($sequence, 3, '0', STR_PAD_LEFT),
            ]);
            $record->items()->createMany($items);

            return $record;
        });

        return redirect()->route("payments.$tier.show", $record)->with('status', 'Tersimpan dengan nomor '.$record->voucher_number.'.');
    }

    public function update(Request $request, Payment $payment)
    {
        [$tier] = $this->ensureDraft($request, $payment);
        $data = $this->validateInput($request, $payment);

        DB::transaction(function () use ($tier, $payment, $data) {
            $record = Payment::lockForUpdate()->findOrFail($payment->id);
            abort_if($record->current_step, 409, 'Voucher sudah diproses.');

            [$attributes, $items] = $this->buildVoucher($tier, $data, $record->id);
            // Cash/bank or the bank may change, the date and running number stay
            $record->update($attributes + ['voucher_number' => $this->buildPrefix($data).substr($record->voucher_number, 3)]);
            $record->items()->delete();
            $record->items()->createMany($items);
        });

        return redirect()->route("payments.$tier.show", $payment)->with('status', 'Perubahan disimpan.');
    }

    public function show(Request $request, Payment $payment)
    {
        [$tier, $settings] = $this->resolveTier($request, $payment);
        $payment->load('items.invoiceExchange.purchaseOrders', 'items.invoiceExchange.deliveryNotes', 'supplier', 'supplierRekening', 'bank', 'approvals.user');

        return view('payments.show', ['tier' => $tier, 'settings' => $settings, 'record' => $payment]);
    }

    public function destroy(Request $request, Payment $payment)
    {
        [$tier] = $this->ensureDraft($request, $payment);

        DB::transaction(function () use ($payment) {
            $record = Payment::lockForUpdate()->findOrFail($payment->id);
            abort_if($record->current_step, 409, 'Voucher sudah diproses.');
            $record->items()->delete();
            $record->delete();
        });

        return redirect()->route("payments.$tier.index")->with('status', 'Voucher dihapus.');
    }

    public function approve(Request $request, Payment $payment)
    {
        $this->resolveTier($request, $payment);
        $data = $request->validate(['step' => ['required', 'string']]);
        $this->payments->approve($payment, $data['step'], $request->user());

        return back()->with('status', 'Tahapan dicentang.');
    }

    public function cancelApproval(Request $request, Payment $payment)
    {
        $this->resolveTier($request, $payment);
        $this->payments->cancelLastStep($payment, $request->user());

        return back()->with('status', 'Tahapan terakhir dibatalkan.');
    }

    private function resolveTier(Request $request, ?Payment $record = null): array
    {
        $tier = $request->route()->defaults['tier'];
        abort_if($record && $record->tier !== $tier, 404);

        return [$tier, config("payment.tiers.$tier")];
    }

    private function ensureDraft(Request $request, Payment $record): array
    {
        $resolved = $this->resolveTier($request, $record);
        abort_if($record->current_step, 403, 'Voucher sudah diproses, batalkan tahapannya dulu.');

        return $resolved;
    }

    private function showForm(Request $request, Payment $record)
    {
        [$tier, $settings] = $this->resolveTier($request, $record->exists ? $record : null);

        $transactions = $this->payments->getAvailableTransactions($record->id)->map(function ($item) {
            return [
                'id' => $item->id,
                'supplier' => (string) $item->supplier_id,
                'currency' => $item->currency ?: 'IDR',
                'number' => $item->transaction_number,
                'tax' => $item->tax_type === 'pkp' ? 'PKP' : ($item->tax_type ? 'NON-PKP' : '-'),
                'taxNumber' => $item->tax_invoice_number,
                'receipt' => $item->receipt_number,
                'invoice' => $item->invoice_number,
                'po' => $item->purchaseOrders->pluck('po_number')->implode(', '),
                'delivery' => $item->deliveryNotes->pluck('delivery_note_number')->implode(', '),
                'amount' => (float) $item->invoice_amount,
                'pph' => (float) $item->pph_amount,
            ];
        })->values();

        $suppliers = Supplier::with('rekenings')->orderBy('nama')->get();
        $banks = Bank::orderBy('code')->get();
        $currencies = Currency::getCodes();
        $selected = array_map('intval', (array) old('transactions', $record->exists ? $record->items->pluck('invoice_exchange_id')->all() : []));

        return view('payments.form', compact('tier', 'settings', 'record', 'transactions', 'suppliers', 'banks', 'currencies', 'selected'));
    }

    private function validateInput(Request $request, ?Payment $record = null): array
    {
        foreach (['payment_date', 'estimate_date'] as $field) {
            if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) $request->input($field), $parts)
                && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
                $request->merge([$field => "$parts[3]-$parts[2]-$parts[1]"]);
            }
        }
        // The date is part of the voucher number
        if ($record) {
            $request->merge(['payment_date' => $record->payment_date->toDateString()]);
        }

        $data = $request->validate([
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'method' => ['required', 'in:cash,bank'],
            'bank_id' => ['required', Rule::exists('banks', 'id')->whereNull('deleted_at')],
            'currency_code' => ['required', Rule::in(Currency::getCodes())],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'supplier_rekening_id' => ['nullable', Rule::exists('suppliers_rekening', 'id')->where('supplier_id', (int) $request->input('supplier_id'))],
            'payment_type' => ['exclude_if:method,cash', 'required', Rule::in(array_keys(config('payment.payment_types')))],
            'estimate_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['required', 'string', 'max:2000'],
            'transactions' => ['required', 'array', 'min:1', 'max:100'],
            'transactions.*' => ['integer', 'distinct'],
        ], ['transactions.required' => 'Tambahkan minimal satu transaksi.']);

        $data['transactions'] = array_map('intval', $data['transactions']);
        $data['payment_type'] = $data['payment_type'] ?? null;
        $data['supplier_rekening_id'] = $data['supplier_rekening_id'] ?? null;

        return $data;
    }

    // Returns the voucher attributes and its item rows, and checks the 50 Jt limit
    private function buildVoucher(string $tier, array $data, ?int $exceptId = null): array
    {
        $records = $this->payments->getLockedTransactions($data['transactions'], (int) $data['supplier_id'], $data['currency_code'], $exceptId);

        $items = $records->map(function ($record) {
            return [
                'invoice_exchange_id' => $record->id,
                'invoice_amount' => $record->invoice_amount,
                'pph_amount' => $record->pph_amount ?: 0,
                'amount' => $record->invoice_amount - $record->pph_amount,
            ];
        })->all();
        $total = array_sum(array_column($items, 'amount'));

        $rate = Currency::getSellRate($data['currency_code'], $data['payment_date']);
        if ($rate === null) {
            throw ValidationException::withMessages(['currency_code' => 'Kurs '.$data['currency_code'].' sampai tanggal voucher belum diisi.']);
        }
        $totalIdr = round($total * $rate, 2);

        if (($totalIdr <= config('payment.threshold_idr') ? 'low' : 'high') !== $tier) {
            throw ValidationException::withMessages(['transactions' => 'Total Rp '.number_format($totalIdr, 2).' harus dibuat di menu '.($tier === 'low' ? '> 50 Jt' : '<= 50 Jt').'.']);
        }

        $attributes = collect($data)->except('transactions')->all() + ['total_amount' => $total, 'total_idr' => $totalIdr];

        return [$attributes, $items];
    }

    private function buildPrefix(array $data): string
    {
        return ($data['method'] === 'cash' ? 'KK' : 'BK').Bank::findOrFail($data['bank_id'])->letter;
    }
}
