<?php

namespace App\Http\Controllers;

use App\Models\InvoiceExchange;
use App\Models\Supplier;
use App\Services\FtpAttachmentService;
use App\Services\TransactionNumberService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InvoiceExchangeController extends Controller
{
    private const FILE_FIELDS = ['invoice_file', 'tax_invoice_file'];

    private $attachments;

    public function __construct(FtpAttachmentService $attachments)
    {
        $this->attachments = $attachments;
    }

    public function index(Request $request)
    {
        [$type, $settings] = $this->resolveType($request);
        $search = trim((string) $request->query('search'));

        $records = InvoiceExchange::with('supplier')
            ->where('type', $type)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_number', 'like', "%{$search}%")
                        ->orWhere('queue_number', 'like', "%{$search}%")
                        ->orWhere('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function ($s) use ($search) {
                            $s->where('nama', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('invoice-exchanges.index', compact('type', 'settings', 'records', 'search'));
    }

    public function create(Request $request)
    {
        return $this->showForm($request, new InvoiceExchange([
            'transaction_date' => today(),
            'payment_estimate_date' => today(),
            'invoice_print_date' => today(),
            'tax_type' => 'pkp',
        ]));
    }

    public function edit(Request $request, InvoiceExchange $invoiceExchange)
    {
        $this->resolveType($request, $invoiceExchange);

        return $this->showForm($request, $invoiceExchange);
    }

    public function show(Request $request, InvoiceExchange $invoiceExchange)
    {
        [$type, $settings] = $this->resolveType($request, $invoiceExchange);
        $invoiceExchange->load('supplier', 'supplierRekening', 'purchaseOrders', 'deliveryNotes', 'approvals.user');

        return view('invoice-exchanges.show', ['type' => $type, 'settings' => $settings, 'record' => $invoiceExchange]);
    }

    public function previewNumber(Request $request, TransactionNumberService $numberService)
    {
        [, $settings] = $this->resolveType($request);
        $data = $request->validate(['date' => ['required', 'date'], 'office' => ['nullable', 'in:ho,ketapang']]);
        $code = $settings['number_codes'][$settings['has_office'] ? ($data['office'] ?? '') : 'default'] ?? null;

        return response()->json([
            'transaction' => $code ? $numberService->previewTransactionNumber($code, $data['date']) : '',
            'queue' => $settings['queue_code'] ? $numberService->previewTransactionNumber($settings['queue_code'], $data['date']) : '',
        ]);
    }

    public function store(Request $request, TransactionNumberService $numberService)
    {
        [$type, $settings] = $this->resolveType($request);
        $data = $this->validateInput($request, $settings);
        // Upload first: if FTP fails, nothing is written to the database
        [$data, $uploaded] = $this->uploadFiles($data);

        $record = $this->saveOrRemoveUploads($uploaded, function () use ($request, $numberService, $type, $settings, $data) {
            $officeKey = $settings['has_office'] ? $data['office'] : 'default';

            $attributes = collect($data)->except('purchase_orders', 'delivery_notes')->all() + [
                'type' => $type,
                'created_by' => $request->user()->id,
                'tax_change_quota' => $settings['has_tax'] && Supplier::find($data['supplier_id'])->bisa_ubah_pajak ? 1 : 0,
                'transaction_number' => $numberService->generateTransactionNumber($settings['number_codes'][$officeKey], $data['transaction_date']),
                'queue_number' => $settings['queue_code']
                    ? $numberService->generateTransactionNumber($settings['queue_code'], $data['transaction_date'])
                    : null,
            ];

            $record = InvoiceExchange::create($attributes);
            $this->syncLines($record, $data);
            $this->nameFiles($record);

            return $record;
        });

        return redirect()->route("invoice-exchanges.$type.show", $record)
            ->with('status', 'Tersimpan dengan nomor '.$record->transaction_number.'.');
    }

    public function update(Request $request, InvoiceExchange $invoiceExchange)
    {
        [$type, $settings] = $this->resolveType($request, $invoiceExchange);
        $this->ensureEditable($request, $invoiceExchange);
        [$data, $uploaded] = $this->uploadFiles($this->validateInput($request, $settings, $invoiceExchange));
        if ($invoiceExchange->current_step === null && $settings['has_tax']) {
            $data['tax_change_quota'] = Supplier::find($data['supplier_id'])->bisa_ubah_pajak ? 1 : 0;
        }

        $oldFiles = $invoiceExchange->only(self::FILE_FIELDS);

        $this->saveOrRemoveUploads($uploaded, function () use ($invoiceExchange, $data) {
            $invoiceExchange->update(collect($data)->except('purchase_orders', 'delivery_notes')->all());
            $this->syncLines($invoiceExchange, $data);
            $this->nameFiles($invoiceExchange);
        });

        // Only after the commit: remove files that were replaced or cleared
        $this->attachments->delete(array_diff(array_values($oldFiles), array_values($invoiceExchange->only(self::FILE_FIELDS))));

        return redirect()->route("invoice-exchanges.$type.show", $invoiceExchange)->with('status', 'Perubahan disimpan.');
    }

    public function destroy(Request $request, InvoiceExchange $invoiceExchange)
    {
        [$type] = $this->resolveType($request, $invoiceExchange);
        // $this->ensureEditable($request, $invoiceExchange);
        $invoiceExchange->delete();

        return redirect()->route("invoice-exchanges.$type.index")->with('status', 'Data dihapus.');
    }

    public function approve(Request $request, InvoiceExchange $invoiceExchange)
    {
        [, $settings] = $this->resolveType($request, $invoiceExchange);
        $step = $request->validate(['step' => ['required', 'string']])['step'];

        DB::transaction(function () use ($request, $invoiceExchange, $settings, $step) {
            $record = InvoiceExchange::lockForUpdate()->findOrFail($invoiceExchange->id);
            abort_unless($record->canApproveStep($settings['steps'], $step, $request->user()), 403);
            abort_if($step === 'accounting_approval' && in_array($record->type, ['po', 'non_po']) && ! $record->pph_type, 422, 'PPh belum diisi oleh Accounting.');

            $record->approvals()->create(['step' => $step, 'user_id' => $request->user()->id, 'approved_at' => now()]);
            $record->update(['current_step' => $step]);
        });

        return back()->with('status', 'Tahapan dicentang.');
    }

    public function cancelApproval(Request $request, InvoiceExchange $invoiceExchange)
    {
        [, $settings] = $this->resolveType($request, $invoiceExchange);

        DB::transaction(function () use ($request, $invoiceExchange, $settings) {
            $record = InvoiceExchange::lockForUpdate()->findOrFail($invoiceExchange->id);
            abort_unless($record->canCancelStep($settings['steps'], $request->user()), 403);

            $steps = array_keys($settings['steps']);
            $current = array_search($record->current_step, $steps);

            $record->approvals()->where('step', $record->current_step)->delete();
            $record->update(['current_step' => $current > 0 ? $steps[$current - 1] : null]);
        });

        return back()->with('status', 'Tahapan terakhir dibatalkan.');
    }

    public function changeTax(Request $request, InvoiceExchange $invoiceExchange)
    {
        $this->resolveType($request, $invoiceExchange);
        abort_unless($invoiceExchange->canChangeTaxBy($request->user()), 403);

        $newType = $invoiceExchange->tax_type === 'pkp' ? 'non_pkp' : 'pkp';
        $data = ['tax_type' => $newType, 'tax_invoice_number' => null, 'tax_invoice_file' => null];

        if ($newType === 'pkp') {
            $data = $request->validate([
                'tax_invoice_number' => ['required', 'string', 'max:100'],
                'tax_invoice_file' => ['required', 'file', 'mimes:pdf', 'max:512'],
            ]) + $data;
        }

        [$data, $uploaded] = $this->uploadFiles($data);

        $this->saveOrRemoveUploads($uploaded, function () use ($request, $invoiceExchange, $data) {
            $record = InvoiceExchange::lockForUpdate()->findOrFail($invoiceExchange->id);
            abort_unless($record->tax_change_quota > 0, 409);

            // Move the old file aside first, so the new one can take its name
            $previousFile = $record->tax_invoice_file
                ? $this->attachments->renameStored($record->tax_invoice_file, $this->getFileModule($record), 'previous_tax_invoice_file', $record->id)
                : null;

            $record->forceFill($data + [
                'tax_change_quota' => 0,
                'tax_changed_by' => $request->user()->id,
                'tax_changed_at' => now(),
                'previous_tax_invoice_number' => $record->tax_invoice_number,
                'previous_tax_invoice_file' => $previousFile,
            ])->save();
            $this->nameFiles($record);
        });

        return back()->with('status', 'Pajak berhasil diubah.');
    }

    public function updatePph(Request $request, InvoiceExchange $invoiceExchange)
    {
        [$type] = $this->resolveType($request, $invoiceExchange);
        $request->merge(['pph_amount' => str_replace(',', '', (string) $request->input('pph_amount'))]);

        $data = $request->validate([
            'pph_type' => ['required', Rule::in(array_keys(config('invoice_exchange.pph_types')))],
            'pph_amount' => ['exclude_if:pph_type,non_pph', 'required', 'numeric', 'min:0.01', 'max:99999999999'],
        ]);

        DB::transaction(function () use ($request, $invoiceExchange, $data) {
            $record = InvoiceExchange::lockForUpdate()->findOrFail($invoiceExchange->id);
            abort_unless($record->canFillPph($request->user()), 403);
            $record->update($data + ['pph_amount' => 0]);
        });

        return redirect()->route("invoice-exchanges.$type.show", $invoiceExchange)->with('status', 'PPh disimpan.');
    }

    public function downloadFile(Request $request, InvoiceExchange $invoiceExchange, string $document)
    {
        $this->resolveType($request, $invoiceExchange);
        $path = $invoiceExchange->{$document === 'tax' ? 'tax_invoice_file' : 'invoice_file'};
        abort_unless($path, 404);

        try {
            $temp = $this->attachments->downloadToTemp($path);
        } catch (RuntimeException $e) {
            return back()->withErrors([$document => $e->getMessage()]);
        }

        return response()->file($temp, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$invoiceExchange->getAttachmentName($document).'"',
        ])->deleteFileAfterSend(true);
    }

    private function resolveType(Request $request, ?InvoiceExchange $record = null): array
    {
        $type = $request->route()->defaults['type'];
        abort_if($record && $record->type !== $type, 404);

        return [$type, config("invoice_exchange.types.$type")];
    }

    private function ensureEditable(Request $request, InvoiceExchange $record): void
    {
        $this->resolveType($request, $record);
        abort_if($record->isLockedFor($request->user()), 403, 'Data sudah diposting, batalkan posting dulu untuk mengubah.');
    }

    private function showForm(Request $request, InvoiceExchange $record)
    {
        [$type, $settings] = $this->resolveType($request, $record->exists ? $record : null);
        $user = $request->user();

        $suppliers = Supplier::with('rekenings')
            ->when($user->isSupplier(), function ($query) use ($user) {
                $query->where('id', $user->supplier_id);
            })
            ->where(function ($query) use ($record) {
                $query->where('is_active', true)->orWhere('id', $record->supplier_id);
            })
            ->orderBy('nama')
            ->get()
            ->map(function ($supplier) use ($record) {
                return [
                    'id' => $supplier->id,
                    'label' => $supplier->kode.' - '.$supplier->nama,
                    'tax' => $supplier->pajak,
                    'canChangeTax' => (bool) $supplier->bisa_ubah_pajak,
                    'accounts' => $supplier->rekenings
                        ->filter(function ($account) use ($record) {
                            return $account->is_active || $account->id == $record->supplier_rekening_id;
                        })
                        ->map(function ($account) {
                            return ['id' => $account->id, 'label' => $account->nama_bank.' - '.$account->nomor_rekening.' ('.$account->mata_uang.')'];
                        })
                        ->values(),
                ];
            });

        return view('invoice-exchanges.form', compact('type', 'settings', 'record', 'suppliers'));
    }

    private function validateInput(Request $request, array $settings, ?InvoiceExchange $record = null): array
    {
        $user = $request->user();

        $this->convertDisplayDates($request);

        // Drop empty rows; supplier accounts always use their own supplier
        $request->merge([
            'purchase_orders' => array_values(array_filter((array) $request->input('purchase_orders'), 'filled')),
            'delivery_notes' => array_values(array_filter((array) $request->input('delivery_notes'), 'filled')),
        ]);
        if ($user->isSupplier()) {
            $request->merge(['supplier_id' => $user->supplier_id]);
        }
        // Date and office decide the number, so they are fixed after saving
        if ($record) {
            $request->merge(['transaction_date' => $record->transaction_date->toDateString(), 'office' => $record->office]);
        }

        if ($settings['has_tax']) {
            $supplier = Supplier::find($request->input('supplier_id'));
            if ($supplier && ! $supplier->bisa_ubah_pajak) {
                $request->merge(['tax_type' => $supplier->pajak]);
            }
        }

        // Past the trigger step, tax may only change through changeTax()
        if ($record && $record->hasReachedTaxChangeStep()) {
            $request->merge(['tax_type' => $record->tax_type]);
        }

        $pdf = ['file', 'mimes:pdf', 'max:512'];
        $rules = [
            'transaction_date' => ['required', 'date'],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'supplier_rekening_id' => ['nullable', Rule::exists('suppliers_rekening', 'id')
                ->where('supplier_id', (int) $request->input('supplier_id'))->whereNull('deleted_at')],
            'invoice_number' => ['required', 'string', 'max:100'],
            'invoice_file' => array_merge([$record ? 'nullable' : 'required'], $pdf),
            'invoice_amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999.999999', 'regex:/^\d+(\.\d{1,6})?$/'],
            'notes' => ['required', 'string', 'max:2000'],
            'delivery_notes' => ['nullable', 'array', 'max:'.config('invoice_exchange.max_delivery_notes')],
            'delivery_notes.*' => ['string', 'max:50', 'distinct'],
        ];

        if ($settings['has_office']) {
            $rules['office'] = ['required', 'in:ho,ketapang'];
        }
        if ($settings['has_purchase_orders']) {
            $rules['purchase_orders'] = ['nullable', 'array', 'max:'.config('invoice_exchange.max_purchase_orders')];
            $rules['purchase_orders.*'] = ['string', 'max:50', 'distinct'];
        }
        if ($settings['has_payment_estimate']) {
            $rules['payment_estimate_date'] = ['required', 'date', 'after_or_equal:transaction_date'];
        } else {
            $rules['invoice_print_date'] = ['required', 'date'];
        }
        if ($settings['has_currency']) {
            $rules['currency'] = ['required', Rule::in(config('invoice_exchange.currencies'))];
        }
        if ($settings['has_tax']) {
            $rules['tax_type'] = ['required', 'in:pkp,non_pkp'];
            $rules['receipt_number'] = ['required', 'string', 'max:100'];
        }

        $data = $request->validate($rules);

        if ($settings['has_tax']) {
            if ($data['tax_type'] === 'pkp') {
                $needsFile = ! ($record && $record->tax_invoice_file);
                $data += $request->validate([
                    'tax_invoice_number' => ['required', 'string', 'max:100'],
                    'tax_invoice_file' => array_merge([$needsFile ? 'required' : 'nullable'], $pdf),
                ]);
            } else {
                $data['tax_invoice_number'] = null;
                $data['tax_invoice_file'] = null;
            }
        }

        if ($settings['has_payment_estimate']) {
            $data['invoice_print_date'] = Carbon::parse($data['transaction_date'])->addDay()->toDateString();
        }
        if ($settings['has_currency']) {
            $data['total_amount'] = $data['invoice_amount'];
        }

        return $data;
    }

    // Datepicker sends dd/mm/yyyy, validation and database use yyyy-mm-dd
    private function convertDisplayDates(Request $request): void
    {
        if (is_string($request->input('invoice_amount'))) {
            $request->merge(['invoice_amount' => str_replace(',', '', $request->input('invoice_amount'))]);
        }

        foreach (['transaction_date', 'invoice_print_date', 'payment_estimate_date'] as $field) {
            if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) $request->input($field), $parts)
                && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
                $request->merge([$field => "$parts[3]-$parts[2]-$parts[1]"]);
            }
        }
    }

    // Returns the data with FTP paths, plus the list of files uploaded in this request
    private function uploadFiles(array $data): array
    {
        $uploaded = [];

        foreach (self::FILE_FIELDS as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            if ($data[$field] === null) {
                // NON-PKP clears the tax file, otherwise the old file is kept
                if (($data['tax_type'] ?? null) !== 'non_pkp') {
                    unset($data[$field]);
                }
                continue;
            }

            try {
                $data[$field] = $this->attachments->upload($data[$field]);
                $uploaded[] = $data[$field];
            } catch (RuntimeException $e) {
                $this->attachments->delete($uploaded);
                throw ValidationException::withMessages([$field => $e->getMessage().' Data tidak disimpan.']);
            }
        }

        return [$data, $uploaded];
    }

    // Database transaction that also removes the uploaded files when saving fails
    private function saveOrRemoveUploads(array $uploaded, callable $save)
    {
        return $this->attachments->transaction($save, $uploaded);
    }

    private function nameFiles(InvoiceExchange $record): void
    {
        foreach (self::FILE_FIELDS as $field) {
            $this->attachments->nameUpload($record, $field, $this->getFileModule($record));
        }
    }

    private function getFileModule(InvoiceExchange $record): string
    {
        return 'tukar-faktur-'.str_replace('_', '-', $record->type);
    }

    private function syncLines(InvoiceExchange $record, array $data): void
    {
        $record->purchaseOrders()->delete();
        foreach ($data['purchase_orders'] ?? [] as $number) {
            $record->purchaseOrders()->create(['po_number' => $number]);
        }

        $record->deliveryNotes()->delete();
        foreach ($data['delivery_notes'] ?? [] as $number) {
            $record->deliveryNotes()->create(['delivery_note_number' => $number]);
        }
    }
}
