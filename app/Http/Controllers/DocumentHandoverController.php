<?php

namespace App\Http\Controllers;

use App\Models\DocumentHandover;
use App\Services\DocumentHandoverService;
use App\Services\TransactionNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentHandoverController extends Controller
{
    private $handovers;

    public function __construct(DocumentHandoverService $handovers)
    {
        $this->handovers = $handovers;
    }

    public function index(Request $request)
    {
        [$direction, $settings] = $this->resolveDirection($request);
        $search = trim((string) $request->query('search'));

        $records = DocumentHandover::with('items')
            ->where('direction', $direction)
            ->when($search !== '', function ($query) use ($search) {
                $query->where('handover_number', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10)
            ->appends(['search' => $search]);

        return view('document-handovers.index', compact('direction', 'settings', 'records', 'search'));
    }

    public function create(Request $request)
    {
        return $this->showForm($request, new DocumentHandover(['handover_date' => today()]));
    }

    public function edit(Request $request, DocumentHandover $documentHandover)
    {
        $this->ensureDraft($request, $documentHandover);

        return $this->showForm($request, $documentHandover);
    }

    public function store(Request $request, TransactionNumberService $numberService)
    {
        [$direction, $settings] = $this->resolveDirection($request);
        $data = $this->validateInput($request);

        $record = DB::transaction(function () use ($request, $numberService, $direction, $settings, $data) {
            $this->handovers->ensureAvailable($direction, $data['transactions']);

            $record = DocumentHandover::create([
                'direction' => $direction,
                'handover_number' => $numberService->generateTransactionNumber($settings['number_code'], $data['handover_date']),
                'handover_date' => $data['handover_date'],
                'notes' => $data['notes'],
                'created_by' => $request->user()->id,
            ]);
            $this->syncItems($record, $data['transactions']);

            return $record;
        });

        return redirect()->route("document-handovers.$direction.show", $record)
            ->with('status', 'Tersimpan dengan nomor '.$record->handover_number.'.');
    }

    public function update(Request $request, DocumentHandover $documentHandover)
    {
        [$direction] = $this->ensureDraft($request, $documentHandover);
        $data = $this->validateInput($request);

        DB::transaction(function () use ($direction, $documentHandover, $data) {
            $record = DocumentHandover::lockForUpdate()->findOrFail($documentHandover->id);
            abort_if($record->handed_over_at, 409, 'Dokumen sudah diserahkan.');

            $this->handovers->ensureAvailable($direction, $data['transactions'], $record->id);
            // The date decides the number, so it stays as saved
            $record->update(['notes' => $data['notes']]);
            $this->syncItems($record, $data['transactions']);
        });

        return redirect()->route("document-handovers.$direction.show", $documentHandover)->with('status', 'Perubahan disimpan.');
    }

    public function show(Request $request, DocumentHandover $documentHandover)
    {
        [$direction, $settings] = $this->resolveDirection($request, $documentHandover);
        $documentHandover->load('items.invoiceExchange.supplier', 'items.invoiceExchange.deliveryNotes', 'handedOverBy', 'receivedBy');

        return view('document-handovers.show', ['direction' => $direction, 'settings' => $settings, 'record' => $documentHandover]);
    }

    public function destroy(Request $request, DocumentHandover $documentHandover)
    {
        [$direction] = $this->ensureDraft($request, $documentHandover);

        DB::transaction(function () use ($documentHandover) {
            $record = DocumentHandover::lockForUpdate()->findOrFail($documentHandover->id);
            abort_if($record->handed_over_at, 409, 'Dokumen sudah diserahkan.');

            $record->items()->delete();
            $record->delete();
        });

        return redirect()->route("document-handovers.$direction.index")->with('status', 'Data dihapus.');
    }

    public function handOver(Request $request, DocumentHandover $documentHandover)
    {
        $this->authorizeSide($request, $documentHandover, 'sender');
        $this->handovers->handOver($documentHandover, $request->user());

        return back()->with('status', 'Dokumen diserahkan.');
    }

    public function cancelHandOver(Request $request, DocumentHandover $documentHandover)
    {
        $this->authorizeSide($request, $documentHandover, 'sender');
        $this->handovers->cancelHandOver($documentHandover);

        return back()->with('status', 'Serah dibatalkan.');
    }

    public function receive(Request $request, DocumentHandover $documentHandover)
    {
        $this->authorizeSide($request, $documentHandover, 'receiver');
        $data = $request->validate(
            ['ok_items' => ['required', 'array', 'min:1'], 'ok_items.*' => ['integer']],
            ['ok_items.required' => 'Centang minimal satu dokumen yang Ok.']
        );
        $this->handovers->receive($documentHandover, array_map('intval', $data['ok_items']), $request->user());

        return back()->with('status', 'Dokumen diterima.');
    }

    public function cancelReceipt(Request $request, DocumentHandover $documentHandover)
    {
        $this->authorizeSide($request, $documentHandover, 'receiver');
        $this->handovers->cancelReceipt($documentHandover, $request->user());

        return back()->with('status', 'Terima dibatalkan.');
    }

    private function resolveDirection(Request $request, ?DocumentHandover $record = null): array
    {
        $direction = $request->route()->defaults['direction'];
        abort_if($record && $record->direction !== $direction, 404);

        return [$direction, config("document_handover.directions.$direction")];
    }

    private function ensureDraft(Request $request, DocumentHandover $record): array
    {
        $resolved = $this->resolveDirection($request, $record);
        abort_unless($record->canActAs($request->user(), 'sender'), 403);
        abort_if($record->handed_over_at, 403, 'Dokumen sudah diserahkan.');

        return $resolved;
    }

    private function authorizeSide(Request $request, DocumentHandover $record, string $side): void
    {
        $this->resolveDirection($request, $record);
        abort_unless($record->canActAs($request->user(), $side), 403);
    }

    private function showForm(Request $request, DocumentHandover $record)
    {
        [$direction, $settings] = $this->resolveDirection($request, $record->exists ? $record : null);

        $available = $this->handovers->getAvailableTransactions($direction, $record->id);

        $transactions = $available->map(function ($item) {
            return [
                'id' => $item->id,
                'number' => $item->transaction_number,
                'invoice' => $item->invoice_number,
                'delivery' => $item->deliveryNotes->pluck('delivery_note_number')->implode(', '),
                'supplier' => optional($item->supplier)->nama,
                'currency' => $item->currency ?: 'IDR',
                'amount' => (float) $item->invoice_amount,
                'pph' => (float) $item->pph_amount,
            ];
        })->values();

        $selected = array_map('intval', (array) old('transactions', $record->exists ? $record->items->pluck('invoice_exchange_id')->all() : []));

        return view('document-handovers.form', compact('direction', 'settings', 'record', 'transactions', 'selected'));
    }

    private function validateInput(Request $request): array
    {
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) $request->input('handover_date'), $parts)
            && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
            $request->merge(['handover_date' => "$parts[3]-$parts[2]-$parts[1]"]);
        }

        $data = $request->validate([
            'handover_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['required', 'string', 'max:2000'],
            'transactions' => ['required', 'array', 'min:1', 'max:100'],
            'transactions.*' => ['integer', 'distinct'],
        ], ['transactions.required' => 'Tambahkan minimal satu transaksi.']);

        $data['transactions'] = array_map('intval', $data['transactions']);

        return $data;
    }

    private function syncItems(DocumentHandover $record, array $transactionIds): void
    {
        $record->items()->delete();

        foreach ($transactionIds as $id) {
            $record->items()->create(['invoice_exchange_id' => $id]);
        }
    }
}
