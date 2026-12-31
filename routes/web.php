<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\OutstandingReportController;
use App\Http\Controllers\RealizationController;
use App\Http\Controllers\DocumentHandoverController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuPermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierAccountController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WilayahController;
use App\Http\Controllers\NumberSetupController;
use App\Http\Controllers\InvoiceExchangeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'account.usable'])->group(function () {
    Route::get('/profile/photo', [UserController::class, 'showOwnPhoto'])->name('profile.photo');

    // Change password: everyone who is logged in (employee or supplier)
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('password.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');

    // Beranda: satu untuk semua akun (karyawan & supplier). Menu yang khusus karyawan
    // cukup diatur lewat halaman Permission, bukan dipisah halaman.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Live chat (1-on-1), real-time lewat broadcasting + Soketi. Internal: belum jadi menu
    // dengan permission sendiri, jadi dibatasi middleware 'employee'.
    Route::middleware('employee')->group(function () {
        // Laporan
        Route::get('reports/outstanding', [OutstandingReportController::class, 'index'])->name('reports.outstanding');
        Route::get('reports/outstanding/export', [OutstandingReportController::class, 'export'])->name('reports.outstanding.export');

        // Parameter: Bank dan Kurs
        Route::resource('banks', BankController::class)->except(['show']);
        Route::post('currencies/fetch-rates', [CurrencyController::class, 'fetchRates'])->name('currencies.fetch-rates');
        Route::resource('currencies', CurrencyController::class)->except(['show']);

        // Realisasi
        foreach (['low', 'high'] as $tier) {
            Route::prefix("realizations/$tier")->name("realizations.$tier.")->group(function () use ($tier) {
                $add = function (string $method, string $uri, string $action, string $name) use ($tier) {
                    Route::$method($uri, [RealizationController::class, $action])
                        ->defaults('tier', $tier)
                        ->middleware("permission:realizations.$tier.index,view,strict")
                        ->name($name);
                };

                $add('get', '/', 'index', 'index');
                $add('get', '{realization}', 'show', 'show');
                $add('post', '{realization}/posting', 'post', 'post');
                $add('delete', '{realization}/posting', 'cancelPosting', 'cancel');
            });
        }

        // Cash & Bank Payment
        foreach (['low', 'high'] as $tier) {
            Route::prefix("payments/$tier")->name("payments.$tier.")->group(function () use ($tier) {
                $add = function (string $method, string $uri, string $action, string $name, string $ability) use ($tier) {
                    Route::$method($uri, [PaymentController::class, $action])
                        ->defaults('tier', $tier)
                        ->middleware("permission:payments.$tier.index,$ability,strict")
                        ->name($name);
                };

                $add('get', '/', 'index', 'index', 'view');
                $add('get', 'create', 'create', 'create', 'add');
                $add('post', '/', 'store', 'store', 'add');
                $add('get', '{payment}', 'show', 'show', 'view');
                $add('get', '{payment}/edit', 'edit', 'edit', 'edit');
                $add('put', '{payment}', 'update', 'update', 'edit');
                $add('delete', '{payment}', 'destroy', 'destroy', 'delete');
                $add('post', '{payment}/approvals', 'approve', 'approve', 'view');
                $add('delete', '{payment}/approvals', 'cancelApproval', 'cancel-approval', 'view');
            });
        }

        // Serah Terima Dokumen
        foreach (['finance_to_purchasing', 'purchasing_to_finance'] as $direction) {
            Route::prefix('document-handovers/'.str_replace('_', '-', $direction))->name("document-handovers.$direction.")->group(function () use ($direction) {
                $add = function (string $method, string $uri, string $action, string $name, string $ability) use ($direction) {
                    Route::$method($uri, [DocumentHandoverController::class, $action])
                        ->defaults('direction', $direction)
                        ->middleware("permission:document-handovers.$direction.index,$ability,strict")
                        ->name($name);
                };

                $add('get', '/', 'index', 'index', 'view');
                $add('get', 'create', 'create', 'create', 'add');
                $add('post', '/', 'store', 'store', 'add');
                $add('get', '{documentHandover}', 'show', 'show', 'view');
                $add('get', '{documentHandover}/edit', 'edit', 'edit', 'edit');
                $add('put', '{documentHandover}', 'update', 'update', 'edit');
                $add('delete', '{documentHandover}', 'destroy', 'destroy', 'delete');
                $add('post', '{documentHandover}/hand-over', 'handOver', 'hand-over', 'view');
                $add('delete', '{documentHandover}/hand-over', 'cancelHandOver', 'cancel-hand-over', 'view');
                $add('post', '{documentHandover}/receive', 'receive', 'receive', 'view');
                $add('delete', '{documentHandover}/receive', 'cancelReceipt', 'cancel-receipt', 'view');
            });
        }

        Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/unread-count', [ChatController::class, 'unreadCount'])->name('chat.unread-count');
        Route::get('/chat/attachments/{message}', [ChatController::class, 'showAttachment'])->name('chat.attachment');
        Route::get('/chat/{otherUser}/messages', [ChatController::class, 'messages'])->name('chat.messages');
        Route::post('/chat/{otherUser}/messages', [ChatController::class, 'store'])->name('chat.store');
    });

    // Modul admin - HANYA Administrator yang boleh akses
    Route::middleware(['role:administrator'])->prefix('admin')->name('admin.')->group(function () {
        Route::resource('menus', MenuController::class)->except(['show']);

        // Permission per menu: departemen x jabatan -> add / edit / preview / delete
        Route::get('menus/{menu}/permissions', [MenuPermissionController::class, 'edit'])->name('menus.permissions.edit');
        Route::put('menus/{menu}/permissions', [MenuPermissionController::class, 'update'])->name('menus.permissions.update');
        Route::delete('menus/{menu}/permissions', [MenuPermissionController::class, 'destroy'])->name('menus.permissions.destroy');
    });

    // Master data: aksesnya dicek per departemen + jabatan lewat middleware 'permission' (strict)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('users/{user}/photo', [UserController::class, 'showPhoto'])->name('users.photo');
        Route::resource('users', UserController::class)->except(['show']);

        // 'create' sengaja gak ada -- form tambah pakai modal di halaman index
        Route::resource('departments', DepartmentController::class)->except(['show', 'create']);
        Route::resource('positions', PositionController::class)->except(['show', 'create']);
    });

    // Supplier
    Route::get('wilayah', [WilayahController::class, 'index'])->name('wilayah.index');
    Route::resource('suppliers', SupplierController::class)->except(['show']);
    Route::post('suppliers/{supplier}/accounts', [SupplierAccountController::class, 'store'])->name('suppliers.accounts.store');
    Route::post('suppliers/{supplier}/accounts/{user}/reset-password', [SupplierAccountController::class, 'resetPassword'])->name('suppliers.accounts.reset-password');
    Route::patch('suppliers/{supplier}/accounts/{user}/toggle', [SupplierAccountController::class, 'toggle'])->name('suppliers.accounts.toggle');

    // Tukar Faktur: one controller, four menus with their own permission
    foreach (['po', 'non_po', 'import', 'cbd'] as $type) {
        Route::prefix("invoice-exchanges/$type")->name("invoice-exchanges.$type.")->group(function () use ($type) {
            $add = function (string $method, string $uri, string $action, string $name, string $ability) use ($type) {
                Route::$method($uri, [InvoiceExchangeController::class, $action])
                    ->defaults('type', $type)
                    ->middleware("permission:invoice-exchanges.$type.index,$ability,strict")
                    ->name($name);
            };

            $add('get', '/', 'index', 'index', 'view');
            $add('get', 'create', 'create', 'create', 'add');
            $add('get', 'preview-number', 'previewNumber', 'preview-number', 'add');
            $add('post', '/', 'store', 'store', 'add');
            $add('get', '{invoiceExchange}', 'show', 'show', 'view');
            $add('get', '{invoiceExchange}/edit', 'edit', 'edit', 'edit');
            $add('put', '{invoiceExchange}', 'update', 'update', 'edit');
            $add('delete', '{invoiceExchange}', 'destroy', 'destroy', 'delete');
            $add('get', '{invoiceExchange}/file/{document}', 'downloadFile', 'file', 'view');
            $add('post', '{invoiceExchange}/approvals', 'approve', 'approve', 'view');
            $add('delete', '{invoiceExchange}/approvals', 'cancelApproval', 'cancel-approval', 'view');
            $add('post', '{invoiceExchange}/tax', 'changeTax', 'change-tax', 'view');
            $add('put', '{invoiceExchange}/pph', 'updatePph', 'update-pph', 'edit');
        });
    }

    // Number Setup
    Route::resource('number-setups', NumberSetupController::class)->except(['show']);

    Route::post('suppliers/{supplier}/accounts', [SupplierAccountController::class, 'store'])->name('suppliers.accounts.store');
    Route::post('suppliers/{supplier}/accounts/{user}/reset-password', [SupplierAccountController::class, 'resetPassword'])->name('suppliers.accounts.reset-password');
    Route::patch('suppliers/{supplier}/accounts/{user}/toggle', [SupplierAccountController::class, 'toggle'])->name('suppliers.accounts.toggle');
});

require __DIR__.'/auth.php';