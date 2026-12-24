<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Library\BookRequest;
use App\Models\Library\Book;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        return view('library.books.index', [
            'books' => Book::listing()->search($request->query('q'))->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('library.books.form', ['book' => Book::make()]);
    }

    public function store(BookRequest $request): RedirectResponse
    {
        Book::create($request->validated());

        return to_route('library.books.index')->with('success', __('library.created'));
    }

    public function edit(Book $book): View
    {
        return view('library.books.form', ['book' => $book->load('files')]);
    }

    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $book->update($request->validated());

        return to_route('library.books.index')->with('success', __('library.updated'));
    }

    public function destroy(Book $book): RedirectResponse
    {
        abort_unless($book->isMine(), 403, __('library.refused.not_yours'));

        $book->delete();

        return to_route('library.books.index')->with('success', __('library.deleted'));
    }
}
