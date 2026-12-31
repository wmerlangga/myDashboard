<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\OutstandingReportService;
use App\Services\XlsxExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OutstandingReportController extends Controller
{
    // key => [label, type, max width, has total]
    private const EXPORT_COLUMNS = [
        'supplier' => ['Supplier', 'text', 35], 'queue_number' => ['No. Urut', 'text', 18],
        'transaction_number' => ['No. Transaksi', 'text', 20], 'transaction_date' => ['Tanggal', 'date', 14],
        'print_date' => ['Tgl. Cetak Faktur', 'date', 20], 'estimate_date' => ['Tgl. Estimasi Bayar', 'date', 22],
        'realization_date' => ['Tgl. Realisasi', 'date', 18], 'currency' => ['Mata Uang', 'text', 13],
        'invoice_amount' => ['Nilai Invoice', 'money', 22], 'pph_amount' => ['Nilai PPh', 'money', 18],
        'amount' => ['Jumlah Amount', 'money', 22], 'rate' => ['Kurs', 'money', 16],
        'overdue' => ['Overdue (hari)', 'number', 16], 'current' => ['Normal', 'money', 20, true],
        'days30' => ['1 - 30', 'money', 20, true], 'days60' => ['31 - 60', 'money', 20, true],
        'days120' => ['61 - 120', 'money', 20, true], 'over120' => ['> 120', 'money', 20, true],
        'outstanding' => ['Outstanding (IDR)', 'money', 24, true], 'receipt_number' => ['No. Kwitansi', 'text', 28],
        'invoice_number' => ['No. Invoice', 'text', 28], 'purchase_orders' => ['No. PO', 'text', 30],
        'delivery_notes' => ['No. Surat Jalan', 'text', 30], 'pph_type' => ['Jenis PPh', 'text', 13],
        'notes' => ['Keterangan', 'text', 45],
    ];

    public function __construct()
    {
        $this->middleware('permission:reports.outstanding,view,strict');
    }

    public function index(Request $request, OutstandingReportService $report)
    {
        [$asOf, $filters] = $this->readFilters($request);
        $rows = $report->getRows($asOf, $filters);

        return view('reports.outstanding', [
            'asOf' => $asOf,
            'filters' => $filters,
            'totals' => $report->getTotals($rows),
            'groups' => $rows->groupBy('supplier')->sortKeys(),
            'missingRates' => $rows->whereNull('rate')->pluck('currency')->unique()->implode(', '),
            'suppliers' => Supplier::orderBy('nama')->get(['id', 'nama']),
            'report' => $report,
        ]);
    }

    public function export(Request $request, OutstandingReportService $report, XlsxExportService $excel)
    {
        [$asOf, $filters] = $this->readFilters($request);
        $rows = $report->getRows($asOf, $filters)->sortBy('supplier')->values()->all();
        $path = $excel->createFile(self::EXPORT_COLUMNS, $rows, 'Outstanding');

        return response()
            ->download($path, 'outstanding-tukar-faktur-'.$asOf->format('Ymd').'.xlsx')
            ->deleteFileAfterSend(true);
    }

    private function readFilters(Request $request): array
    {
        $date = (string) $request->query('date');
        $asOf = preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $date, $parts) && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])
            ? Carbon::create((int) $parts[3], (int) $parts[2], (int) $parts[1])
            : today();
        $type = $request->query('type');

        return [$asOf, [
            'supplier_id' => (int) $request->query('supplier_id') ?: null,
            'type' => array_key_exists((string) $type, config('invoice_exchange.types')) ? $type : null,
        ]];
    }
}
