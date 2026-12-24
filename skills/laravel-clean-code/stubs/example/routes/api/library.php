<?php

use App\Http\Controllers\Api\Library\BookController;
use App\Http\Controllers\Api\Library\BookLoanController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('library')->name('api.library.')->group(function (): void {
    Route::apiResource('books', BookController::class);
    Route::apiSingleton('books.loan', BookLoanController::class)->creatable()->only(['store', 'destroy']);
});
