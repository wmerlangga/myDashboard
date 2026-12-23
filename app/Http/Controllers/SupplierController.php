<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\WilayahProvinsi;
use App\Services\SupplierAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    private const NON_SUPPLIER_FIELDS = ['rekening', 'account_name', 'account_email'];
    private const REKENING_FIELDS = [
        'nama_bank', 'kode_bank', 'alamat_bank', 'nomor_rekening', 'nama_pemilik',
        'alamat_pemilik', 'jenis_rekening', 'mata_uang', 'kode_swift', 'keterangan',
    ];

    public function __construct()
    {
        // Dicek lewat menu "Supplier" (route_name suppliers.index), mode strict.
        $this->middleware('permission:suppliers.index,view,strict')->only('index');
        $this->middleware('permission:suppliers.index,add,strict')->only(['create', 'store']);
        $this->middleware('permission:suppliers.index,edit,strict')->only(['edit', 'update']);
        $this->middleware('permission:suppliers.index,delete,strict')->only('destroy');
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));

        $suppliers = Supplier::with('domisiliKabupaten')
            ->withCount('rekenings')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode')
            ->paginate(10)
            ->appends(['search' => $search]);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('suppliers._table', compact('suppliers', 'search'))->render(),
            ]);
        }

        return view('suppliers.index', compact('suppliers', 'search'));
    }

    public function create()
    {
        $supplier = new Supplier([
            'klasifikasi' => 'dalam_negeri',
            'pajak' => 'non_pkp',
            'jenis' => 'ho',
            'bisa_ubah_pajak' => false,
            'is_active' => true,
        ]);
        $supplier->kode = $this->generateSupplierId();

        return view('suppliers.create', $this->formData($supplier));
    }

    public function store(Request $request, SupplierAccountService $accounts)
    {
        $canCreateAccount = $accounts->canManage($request->user()) && $request->boolean('create_account');

        $data = $this->validated($request, $canCreateAccount ? [
            'account_name' => ['required', 'string', 'max:255'],
            'account_email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ] : []);

        $supplier = null;
        $credentials = null;

        DB::transaction(function () use ($data, $accounts, $canCreateAccount, &$supplier, &$credentials) {
            $supplier = Supplier::create(Arr::except($data, self::NON_SUPPLIER_FIELDS) + ['kode' => $this->generateSupplierId()]);
            $this->syncRekening($supplier, $data['rekening']);

            if ($canCreateAccount) {
                [$user, $password] = $accounts->createAccount($supplier, $data['account_name'], $data['account_email'] ?? null);
                $credentials = ['login_id' => $user->nik, 'password' => $password];
            }
        });

        if ($credentials) {
            // Credentials are shown once, on the edit page
            return redirect()->route('suppliers.edit', $supplier)
                ->with('status', 'Supplier berhasil ditambahkan beserta akun login.')
                ->with('new_account', $credentials);
        }

        return redirect()->route('suppliers.index')->with('status', 'Supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        $supplier->load([
            'rekenings' => function ($q) { $q->orderBy('id'); },
            'users' => function ($q) { $q->orderBy('id'); },
        ]);

        return view('suppliers.edit', $this->formData($supplier));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($supplier, $data) {
            $supplier->update(Arr::except($data, self::NON_SUPPLIER_FIELDS));
            $this->syncRekening($supplier, $data['rekening']);
        });

        return redirect()->route('suppliers.index')->with('status', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        DB::transaction(function () use ($supplier) {
            $supplier->rekenings()->delete();
            $supplier->delete();
        });

        return redirect()->route('suppliers.index')->with('status', 'Supplier dihapus.');
    }

    private function formData(Supplier $supplier): array
    {
        return [
            'supplier' => $supplier,
            'provinsi' => WilayahProvinsi::orderBy('nama')->get(['kode', 'nama']),
            'canManageAccounts' => app(SupplierAccountService::class)->canManage(auth()->user()),
        ];
    }

    private function generateSupplierId(): string
    {
        $last = (string) Supplier::withTrashed()->max('kode'); // mis. SUP00012
        $number = (int) preg_replace('/\D/', '', $last);

        return 'SUP'.str_pad($number + 1, 5, '0', STR_PAD_LEFT);
    }

    private function validated(Request $request, array $extraRules = []): array
    {
        // Baris rekening yang kosong total (kebanyakan klik "tambah") dibuang dulu.
        $rows = collect($request->input('rekening', []))->filter(function ($r) {
            return filled($r['nama_bank'] ?? null)
                || filled($r['nomor_rekening'] ?? null)
                || filled($r['nama_pemilik'] ?? null);
        })->values()->all();
        $request->merge(['rekening' => $rows]);

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'klasifikasi' => ['required', Rule::in(['dalam_negeri', 'luar_negeri'])],
            'kontak' => ['nullable', 'string', 'max:100'],
            'telpon' => ['nullable', 'string', 'max:30'],
            'fax' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'pajak' => ['required', Rule::in(['pkp', 'non_pkp'])],
            'jenis' => ['required', Rule::in(['ho', 'ho_co', 'co'])],
            'bisa_ubah_pajak' => ['required', 'boolean'],
            'keterangan' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],

            'rekening' => ['array'],
            'rekening.*.id' => ['nullable', 'integer'],
            'rekening.*.nama_bank' => ['required', 'string', 'max:100'],
            'rekening.*.kode_bank' => ['nullable', 'string', 'max:20'],
            'rekening.*.alamat_bank' => ['nullable', 'string'],
            'rekening.*.nomor_rekening' => ['required', 'string', 'max:50'],
            'rekening.*.nama_pemilik' => ['required', 'string', 'max:255'],
            'rekening.*.alamat_pemilik' => ['nullable', 'string'],
            'rekening.*.jenis_rekening' => ['required', Rule::in(['lokal', 'luar_negeri'])],
            'rekening.*.mata_uang' => ['required', 'string', 'max:10'],
            'rekening.*.kode_swift' => ['nullable', 'string', 'max:20', 'required_if:rekening.*.jenis_rekening,luar_negeri'],
            'rekening.*.keterangan' => ['nullable', 'string'],
            'rekening.*.is_active' => ['nullable', 'boolean'],
        ];

        foreach (['domisili', 'surat'] as $p) {
            $rules[$p.'_alamat'] = ['nullable', 'string'];
            $rules[$p.'_provinsi'] = ['nullable', 'exists:wilayah_provinsi,kode'];
            $rules[$p.'_kabupaten'] = ['nullable', 'exists:wilayah_kabupaten,kode'];
            $rules[$p.'_kecamatan'] = ['nullable', 'exists:wilayah_kecamatan,kode'];
            $rules[$p.'_kelurahan'] = ['nullable', 'exists:wilayah_kelurahan,kode'];
            $rules[$p.'_kode_pos'] = ['nullable', 'string', 'max:10'];
        }

        $data = $request->validate($rules + $extraRules);

        // Supplier luar negeri: alamat bebas, pilihan wilayah Indonesia gak dipakai.
        if ($data['klasifikasi'] === 'luar_negeri') {
            foreach (['domisili', 'surat'] as $p) {
                foreach (['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'] as $level) {
                    $data[$p.'_'.$level] = null;
                }
            }
        }

        $data['rekening'] = $data['rekening'] ?? [];

        return $data;
    }

    /**
     * Baris dengan id -> di-update, tanpa id -> dibuat baru,
     * baris yang hilang dari form -> dihapus. Riwayat id baris yang masih ada tetap terjaga.
     */
    private function syncRekening(Supplier $supplier, array $rows): void
    {
        $keep = [];

        foreach ($rows as $row) {
            $attributes = Arr::only($row, self::REKENING_FIELDS);
            $attributes['is_active'] = ! empty($row['is_active']);

            $existing = ! empty($row['id']) ? $supplier->rekenings()->find($row['id']) : null;

            if ($existing) {
                $existing->update($attributes);
                $keep[] = $existing->id;
            } else {
                $keep[] = $supplier->rekenings()->create($attributes)->id;
            }
        }

        $supplier->rekenings()->whereNotIn('id', $keep)->delete();
    }
}