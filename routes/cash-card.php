<?php

use App\Http\Controllers\CashCardController;
use Illuminate\Support\Facades\Route;

/*
 * Cash Card: pengusul UL → Manager UL → PIC Keuangan (PRK & COA) → TL
 * Keuangan. Every check lives in App\Policies\CashCardPolicy.
 */
Route::middleware(['auth', 'verified'])->prefix('cash-card')->name('cash-cards.')->group(function () {
    Route::get('/', [CashCardController::class, 'index'])->name('index');
    Route::post('/', [CashCardController::class, 'store'])->name('store');
    Route::get('excel', [CashCardController::class, 'export'])->name('export');
    Route::put('pengaturan', [CashCardController::class, 'settings'])->name('settings');

    Route::whereNumber('cashCard')->group(function () {
        Route::put('{cashCard}', [CashCardController::class, 'update'])->name('update');
        Route::delete('{cashCard}', [CashCardController::class, 'destroy'])->name('destroy');
        Route::post('{cashCard}/setujui', [CashCardController::class, 'approve'])->name('approve');
        Route::post('{cashCard}/kembalikan', [CashCardController::class, 'return'])->name('return');
        Route::put('{cashCard}/keuangan', [CashCardController::class, 'finance'])->name('finance');
        Route::post('{cashCard}/proses', [CashCardController::class, 'process'])->name('process');
        Route::post('{cashCard}/kembalikan-keuangan', [CashCardController::class, 'returnToFinance'])->name('return-finance');
    });
});
