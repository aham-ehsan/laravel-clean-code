@session('success')
    <p>{{ $value }}</p>
@endsession

@session('warning')
    <p>{{ $value }}</p>
@endsession

<a href="{{ route('library.books.create') }}">{{ __('library.add') }}</a>

<ul>
    @forelse ($books as $book)
        <li>
            <a href="{{ route('library.books.edit', $book) }}">{{ $book->title }}</a>
            {{ $book->code }} · {{ $book->status->label() }} · {{ $book->loans_count }}
        </li>
    @empty
        <li>{{ __('library.empty') }}</li>
    @endforelse
</ul>

{{ $books->links() }}
