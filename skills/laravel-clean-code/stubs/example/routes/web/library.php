<?php

use App\Http\Controllers\Library\BookController;
use App\Http\Controllers\Library\BookFileController;
use App\Http\Controllers\Library\BookLoanController;
use App\Http\Controllers\Library\LoanReportController;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('library')->name('library.')->group(function (): void {
    Route::resource('books', BookController::class)->except('show')
        ->middlewareFor(['store', 'update'], HandlePrecognitiveRequests::class);
    Route::resource('books.files', BookFileController::class)->only(['store', 'show', 'destroy'])->scoped();
    Route::singleton('books.loan', BookLoanController::class)->creatable()->only(['store', 'destroy']);

    Route::get('reports/loans', [LoanReportController::class, 'show'])->name('reports.loans');
    Route::get('reports/loans/export', [LoanReportController::class, 'export'])->name('reports.loans.export');
});
