<?php

use App\Http\Controllers\Library\BookController;
use App\Http\Controllers\Library\BookLoanController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('library')->name('library.')->group(function (): void {
    Route::resource('books', BookController::class)->except('show');
    Route::singleton('books.loan', BookLoanController::class)->creatable()->only(['store', 'destroy']);
});
