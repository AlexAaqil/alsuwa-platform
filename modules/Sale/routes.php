<?php

use Illuminate\Support\Facades\Route;
use Modules\Sale\Http\Controllers\QuotationController;
use Modules\Sale\Http\Controllers\QuotationItemController;
use Modules\Sale\Http\Controllers\OrderController;
use Modules\Sale\Http\Controllers\OrderItemController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('sales')
        ->name('sales.')
        ->group(function () {
            Route::prefix('quotations')
                ->name('quotations.')
                ->group(function () {
                    Route::get('/', [QuotationController::class, 'index'])->name('index');
                    Route::get('/create', [QuotationController::class, 'create'])->name('create');
                    Route::post('/', [QuotationController::class, 'store'])->name('store');

                    Route::prefix('{quotation:uuid}')
                        ->group(function () {
                            Route::get('/', [QuotationController::class, 'show'])->name('show');
                            Route::get('/edit', [QuotationController::class, 'edit'])->name('edit');
                            Route::put('/', [QuotationController::class, 'update'])->name('update');
                            Route::delete('/', [QuotationController::class, 'destroy'])->name('destroy');

                            Route::patch('/mark-sent', [QuotationController::class, 'markSent'])->name('mark-sent');
                            Route::patch('/mark-accepted', [QuotationController::class, 'markAccepted'])->name('mark-accepted');
                            Route::patch('/mark-rejected', [QuotationController::class, 'markRejected'])->name('mark-rejected');
                            Route::patch('/reopen', [QuotationController::class, 'reopen'])->name('reopen');

                            Route::prefix('items')
                                ->name('items.')
                                ->group(function () {
                                    Route::post('/', [QuotationItemController::class, 'store'])->name('store');
                                    Route::put('/{item}', [QuotationItemController::class, 'update'])->name('update');
                                    Route::delete('/{item}', [QuotationItemController::class, 'destroy'])->name('destroy');
                                });

                            Route::post('/convert-to-order', [OrderController::class, 'convertFromQuotation'])->name('convert-to-order');

                            Route::get('/pdf', [QuotationController::class, 'downloadPdf'])->name('download-pdf');

                            Route::post('/send', [QuotationController::class, 'sendToClient'])->name('send');
                        });
                });

            Route::prefix('orders')
                ->name('orders.')
                ->group(function () {
                    Route::get('/', [OrderController::class, 'index'])->name('index');
                    Route::get('/create', [OrderController::class, 'create'])->name('create');
                    Route::post('/', [OrderController::class, 'store'])->name('store');
            
                    Route::prefix('{order:uuid}')
                        ->group(function () {
                            Route::get('/', [OrderController::class, 'show'])->name('show');
                            Route::get('/edit', [OrderController::class, 'edit'])->name('edit');
                            Route::put('/', [OrderController::class, 'update'])->name('update');
                            Route::delete('/', [OrderController::class, 'destroy'])->name('destroy');
            
                            Route::patch('/mark-in-progress', [OrderController::class, 'markInProgress'])->name('mark-in-progress');
                            Route::patch('/mark-delivered', [OrderController::class, 'markDelivered'])->name('mark-delivered');
                            Route::patch('/cancel', [OrderController::class, 'cancel'])->name('cancel');
                            Route::patch('/reopen', [OrderController::class, 'reopen'])->name('reopen');
                            Route::post('/create-project', [OrderController::class, 'createProject'])->name('create-project');
            
                            Route::prefix('items')
                                ->name('items.')
                                ->group(function () {
                                    Route::post('/', [OrderItemController::class, 'store'])->name('store');
                                    Route::put('/{item}', [OrderItemController::class, 'update'])->name('update');
                                    Route::delete('/{item}', [OrderItemController::class, 'destroy'])->name('destroy');
                                });
                            
                            Route::get('/pdf', [OrderController::class, 'downloadPdf'])->name('download-pdf');

                            Route::post('/send', [OrderController::class, 'sendToClient'])->name('send');
                        });
                });
        });

});