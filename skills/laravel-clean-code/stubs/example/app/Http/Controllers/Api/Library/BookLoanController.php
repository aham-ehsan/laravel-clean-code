<?php

namespace App\Http\Controllers\Api\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Library\LendBookRequest;
use App\Models\Library\Book;
use Illuminate\Http\Resources\Json\JsonResource;

class BookLoanController extends Controller
{
    public function store(LendBookRequest $request, Book $book): JsonResource
    {
        $book->lendTo($request->validated('borrower'));

        return $book->toResource();
    }

    public function destroy(Book $book): JsonResource
    {
        $book->takeBack();

        return $book->toResource();
    }
}
