<form method="post" action="{{ $book->exists ? route('library.books.update', $book) : route('library.books.store') }}">
    @csrf
    @method($book->exists ? 'put' : 'post')

    <label for="title">{{ __('library.fields.title') }}</label>
    <input id="title" name="title" value="{{ old('title', $book->title) }}" maxlength="{{ $book::TITLE_MAX }}" required>
    @error('title') <p>{{ $message }}</p> @enderror

    <label for="code">{{ __('library.fields.code') }}</label>
    <input id="code" name="code" value="{{ old('code', $book->code) }}" maxlength="30" required>
    @error('code') <p>{{ $message }}</p> @enderror

    <button type="submit">{{ __('library.save') }}</button>
</form>
