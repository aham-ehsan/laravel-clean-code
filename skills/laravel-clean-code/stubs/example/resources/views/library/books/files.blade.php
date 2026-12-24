<h2>{{ __('library.files.title') }}</h2>

<ul>
    @foreach ($book->files as $file)
        <li>
            <a href="{{ route('library.books.files.show', [$book, $file]) }}">{{ $file->name }}</a>
            <form method="post" action="{{ route('library.books.files.destroy', [$book, $file]) }}">
                @csrf
                @method('delete')
                <button type="submit">{{ __('library.files.delete') }}</button>
            </form>
        </li>
    @endforeach
</ul>

<form method="post" action="{{ route('library.books.files.store', $book) }}" enctype="multipart/form-data">
    @csrf
    <input type="file" name="file" accept=".{{ implode(',.', App\Models\Library\BookFile::EXTENSIONS) }}" required>
    <p>{{ $errors->first('file') }}</p>
    <button type="submit">{{ __('library.files.add') }}</button>
</form>
