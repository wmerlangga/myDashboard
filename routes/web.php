<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuPermissionController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierAccountController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WilayahController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'account.usable'])->group(function () {

    // Change password: everyone who is logged in (employee or supplier)
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('password.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');

    // Supplier portal: supplier accounts only
    Route::middleware('supplier')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [PortalController::class, 'home'])->name('home');
    });

    // Everything below is internal: employees only
    Route::middleware('employee')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Live chat (1-on-1), real-time lewat broadcasting + Soketi
        Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/unread-count', [ChatController::class, 'unreadCount'])->name('chat.unread-count');
        Route::get('/chat/{otherUser}/messages', [ChatController::class, 'messages'])->name('chat.messages');
        Route::post('/chat/{otherUser}/messages', [ChatController::class, 'store'])->name('chat.store');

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
            Route::resource('users', UserController::class)->except(['show']);

            // 'create' sengaja gak ada -- form tambah departemen pakai modal Flowbite di halaman index
            Route::resource('departments', DepartmentController::class)->except(['show', 'create']);
        });

        // Supplier
        Route::get('wilayah', [WilayahController::class, 'index'])->name('wilayah.index');
        Route::resource('suppliers', SupplierController::class)->except(['show']);

        Route::post('suppliers/{supplier}/accounts', [SupplierAccountController::class, 'store'])->name('suppliers.accounts.store');
        Route::post('suppliers/{supplier}/accounts/{user}/reset-password', [SupplierAccountController::class, 'resetPassword'])->name('suppliers.accounts.reset-password');
        Route::patch('suppliers/{supplier}/accounts/{user}/toggle', [SupplierAccountController::class, 'toggle'])->name('suppliers.accounts.toggle');
    });
});

require __DIR__.'/auth.php';