<?php

use Illuminate\Support\Facades\Route;
use Modules\Finance\Http\Controllers\ExpenseCategoryController;
use Modules\Finance\Http\Controllers\ExpenseController;
use Modules\Finance\Http\Controllers\InvoiceController;
use Modules\Finance\Http\Controllers\InvoiceItemController;
use Modules\Finance\Http\Controllers\PaymentController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('finance')
        ->name('finance.')
        ->group(function () {
            // ── Invoices ─────────────────────────────────────────
            Route::prefix('invoices')
                ->name('invoices.')
                ->group(function () {
                    Route::get('/', [InvoiceController::class, 'index'])->name('index');
                    Route::get('/create', [InvoiceController::class, 'create'])->name('create');
                    Route::post('/', [InvoiceController::class, 'store'])->name('store');

                    Route::prefix('{invoice:uuid}')
                        ->group(function () {
                            Route::get('/', [InvoiceController::class, 'show'])->name('show');
                            Route::get('/edit', [InvoiceController::class, 'edit'])->name('edit');
                            Route::put('/', [InvoiceController::class, 'update'])->name('update');
                            Route::delete('/', [InvoiceController::class, 'destroy'])->name('destroy');

                            Route::patch('/mark-issued', [InvoiceController::class, 'markIssued'])->name('mark-issued');
                            Route::patch('/cancel', [InvoiceController::class, 'cancel'])->name('cancel');
                            Route::patch('/reopen', [InvoiceController::class, 'reopen'])->name('reopen');

                            Route::post('/send', [InvoiceController::class, 'sendToClient'])->name('send');
                            Route::get('/pdf', [InvoiceController::class, 'downloadPdf'])->name('download-pdf');
                            Route::get('/preview-pdf', [InvoiceController::class, 'previewPdf'])->name('preview-pdf');

                            Route::prefix('items')
                                ->name('items.')
                                ->group(function () {
                                    Route::post('/', [InvoiceItemController::class, 'store'])->name('store');
                                    Route::put('/{item}', [InvoiceItemController::class, 'update'])->name('update');
                                    Route::delete('/{item}', [InvoiceItemController::class, 'destroy'])->name('destroy');
                                });
                        });

                    // Generate from order / quotation (separate URLs — don't nest under {invoice})
                    Route::post('/from-order/{order:uuid}', [InvoiceController::class, 'generateFromOrder'])->name('from-order');
                    Route::post('/from-quotation/{quotation:uuid}', [InvoiceController::class, 'generateFromQuotation'])->name('from-quotation');
                });

            // ── Payments ─────────────────────────────────────────
            Route::prefix('payments')
                ->name('payments.')
                ->group(function () {
                    Route::get('/', [PaymentController::class, 'index'])->name('index');
                    Route::get('/create', [PaymentController::class, 'create'])->name('create');
                    Route::post('/', [PaymentController::class, 'store'])->name('store');
                    Route::get('/{payment:uuid}/edit', [PaymentController::class, 'edit'])->name('edit');
                    Route::put('/{payment:uuid}', [PaymentController::class, 'update'])->name('update');
                    Route::delete('/{payment:uuid}', [PaymentController::class, 'destroy'])->name('destroy');
                });

            // ── Expenses ─────────────────────────────────────────
            Route::prefix('expenses')
                ->name('expenses.')
                ->group(function () {
                    Route::get('/', [ExpenseController::class, 'index'])->name('index');
                    Route::get('/create', [ExpenseController::class, 'create'])->name('create');
                    Route::post('/', [ExpenseController::class, 'store'])->name('store');
                    Route::get('/{expense:uuid}/edit', [ExpenseController::class, 'edit'])->name('edit');
                    Route::put('/{expense:uuid}', [ExpenseController::class, 'update'])->name('update');
                    Route::delete('/{expense:uuid}', [ExpenseController::class, 'destroy'])->name('destroy');
                });

            // ── Expense categories ───────────────────────────────
            Route::prefix('expense-categories')
                ->name('expense-categories.')
                ->group(function () {
                    Route::get('/', [ExpenseCategoryController::class, 'index'])->name('index');
                    Route::get('/create', [ExpenseCategoryController::class, 'create'])->name('create');
                    Route::post('/', [ExpenseCategoryController::class, 'store'])->name('store');
                    Route::get('/{expenseCategory:uuid}/edit', [ExpenseCategoryController::class, 'edit'])->name('edit');
                    Route::put('/{expenseCategory:uuid}', [ExpenseCategoryController::class, 'update'])->name('update');
                    Route::delete('/{expenseCategory:uuid}', [ExpenseCategoryController::class, 'destroy'])->name('destroy');
                });
        });
});