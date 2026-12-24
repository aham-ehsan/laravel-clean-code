<?php

namespace App\Http\Controllers\Api\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Library\BookRequest;
use App\Http\Resources\Library\BookResource;
use App\Models\Library\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BookController extends Controller
{
    public function index(Request $request): ResourceCollection
    {
        return Book::listing()->search($request->query('q'))->paginate(15)->toResourceCollection(BookResource::class);
    }

    public function store(BookRequest $request): JsonResource
    {
        return Book::create($request->validated())->toResource();
    }

    public function show(Book $book): JsonResource
    {
        return $book->loadCount('loans')->toResource();
    }

    public function update(BookRequest $request, Book $book): JsonResource
    {
        $book->update($request->validated());

        return $book->toResource();
    }

    public function destroy(Book $book): JsonResponse
    {
        abort_unless($book->isMine(), 403, __('library.refused.not_yours'));

        $book->delete();

        return response()->api();
    }
}
