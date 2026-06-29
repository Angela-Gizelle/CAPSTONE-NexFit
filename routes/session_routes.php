<?php

/*
|--------------------------------------------------------------------------
| Session Management Module Routes
|--------------------------------------------------------------------------
| Add this file's contents into your main routes/web.php, inside an
| auth middleware group. Example:
|
|   require base_path('routes/session_routes.php');
|
*/

use App\Http\Controllers\SessionController;
use App\Http\Controllers\SessionPackageSaleController;
use Illuminate\Support\Facades\Route;

// -----------------------------------------------------------------------
// Session Inventory Tracking
// -----------------------------------------------------------------------
Route::middleware(['auth'])->group(function () {

    // Staff / Admin: full session management
    Route::middleware(['role:admin,staff'])->prefix('sessions')->name('sessions.')->group(function () {
        Route::get('/',                 [SessionController::class, 'index'])->name('index');
        Route::get('/create',           [SessionController::class, 'create'])->name('create');
        Route::get('/inventory',        [SessionController::class, 'inventory'])->name('inventory');
        Route::post('/',                [SessionController::class, 'store'])->name('store');
        Route::get('/{session}',        [SessionController::class, 'show'])->name('show');
        Route::patch('/{session}/mark-conducted', [SessionController::class, 'markConducted'])->name('markConducted');
        Route::patch('/{session}/cancel',         [SessionController::class, 'cancel'])->name('cancel');
        Route::patch('/{session}/restore',        [SessionController::class, 'restore'])->name('restore');

        // Admin-only: manual credit adjustment
        Route::middleware(['role:admin'])->post('/members/{member}/adjust-credit', [SessionController::class, 'adjustCredit'])->name('adjustCredit');
    });

    // Trainer: read-only view of their own sessions
    Route::get('/my-sessions', [SessionController::class, 'trainerIndex'])->name('sessions.trainer');

    // -----------------------------------------------------------------------
    // Session Package Sales
    // -----------------------------------------------------------------------
    Route::middleware(['role:admin,staff'])->prefix('package-sales')->name('package-sales.')->group(function () {
        Route::get('/',            [SessionPackageSaleController::class, 'index'])->name('index');
        Route::get('/create',      [SessionPackageSaleController::class, 'create'])->name('create');
        Route::post('/',           [SessionPackageSaleController::class, 'store'])->name('store');
        Route::get('/{packageSale}', [SessionPackageSaleController::class, 'show'])->name('show');
    });
});