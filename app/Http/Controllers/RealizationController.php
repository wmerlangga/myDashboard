<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Realization;
use App\Services\RealizationService;
use Illuminate\Http\Request;

class RealizationController extends Controller
{
    private $realizations;

    public function __construct(RealizationService $realizations)
    {
        $this->realizations = $realizations;
    }

    public function index(Request $request)
    {
        $tier = $this->resolveTier($request);
        $search = trim((string) $request->query('search'));

        $records = Realization::with('payment.supplier')
            ->where('tier', $tier)
            ->when($search !== '', function ($query) use ($search) {
                $query->whereIn('payment_id', Payment::where('voucher_number', 'like', "%{$search}%")->pluck('id'));
            })
            ->latest('id')
            ->paginate(10)
            ->appends(['search' => $search]);

        return view('realizations.index', compact('tier', 'records', 'search'));
    }

    public function show(Request $request, Realization $realization)
    {
        $tier = $this->resolveTier($request, $realization);
        $realization->load('payment.items.invoiceExchange.purchaseOrders', 'payment.items.invoiceExchange.deliveryNotes', 'payment.supplier', 'payment.supplierRekening', 'payment.bank', 'postedBy');

        return view('realizations.show', ['tier' => $tier, 'record' => $realization, 'payment' => $realization->payment]);
    }

    public function post(Request $request, Realization $realization)
    {
        $this->resolveTier($request, $realization);
        abort_unless($realization->canBePostedBy($request->user()), 403);

        // Datepicker sends dd/mm/yyyy, amounts use thousands separators
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) $request->input('realization_date'), $parts)
            && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
            $request->merge(['realization_date' => "$parts[3]-$parts[2]-$parts[1]"]);
        }
        $request->merge(['admin_fee' => str_replace(',', '', (string) $request->input('admin_fee'))]);

        $data = $request->validate([
            'realization_date' => ['required', 'date_format:Y-m-d'],
            'admin_fee' => ['required', 'numeric', 'min:0', 'max:99999999999'],
            'notes' => ['required', 'string', 'max:2000'],
        ]);

        $this->realizations->post($realization, $data, $request->user());

        return back()->with('status', 'Realisasi diposting.');
    }

    public function cancelPosting(Request $request, Realization $realization)
    {
        $this->resolveTier($request, $realization);
        abort_unless($realization->canBePostedBy($request->user()), 403);
        $this->realizations->cancelPosting($realization);

        return back()->with('status', 'Posting dibatalkan.');
    }

    private function resolveTier(Request $request, ?Realization $record = null): string
    {
        $tier = $request->route()->defaults['tier'];
        abort_if($record && $record->tier !== $tier, 404);

        return $tier;
    }
}
