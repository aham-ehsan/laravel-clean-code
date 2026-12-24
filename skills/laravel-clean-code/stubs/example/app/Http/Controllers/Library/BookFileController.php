<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Library\BookFileRequest;
use App\Models\Library\Book;
use App\Models\Library\BookFile;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookFileController extends Controller
{
    public function store(BookFileRequest $request, Book $book): RedirectResponse
    {
        $book->files()->create(BookFile::stored($request->file('file'), 'books'));

        return to_route('library.books.edit', $book)->with('success', __('library.files.added'));
    }

    public function show(Book $book, BookFile $file): StreamedResponse
    {
        return $file->download();
    }

    public function destroy(Book $book, BookFile $file): RedirectResponse
    {
        abort_unless($book->isMine(), 403, __('library.refused.not_yours'));

        $file->delete();

        return to_route('library.books.edit', $book)->with('success', __('library.files.deleted'));
    }
}
