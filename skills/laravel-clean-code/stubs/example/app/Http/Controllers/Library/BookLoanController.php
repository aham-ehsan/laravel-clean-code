<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Library\LendBookRequest;
use App\Models\Library\Book;
use Illuminate\Http\RedirectResponse;

class BookLoanController extends Controller
{
    public function store(LendBookRequest $request, Book $book): RedirectResponse
    {
        $book->lendTo($request->validated('borrower'));

        return to_route('library.books.index')->with('success', __('library.lent'));
    }

    public function destroy(Book $book): RedirectResponse
    {
        $book->takeBack();

        return to_route('library.books.index')->with('success', __('library.returned'));
    }
}
