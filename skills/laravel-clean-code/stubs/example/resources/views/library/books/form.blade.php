<form method="post" action="{{ $book->exists ? route('library.books.update', $book) : route('library.books.store') }}" data-live data-failed="{{ __('library.failed') }}">
    @csrf
    @method($book->exists ? 'put' : 'post')

    <p data-error="form" role="alert"></p>

    <label for="title">{{ __('library.fields.title') }}</label>
    <input id="title" name="title" value="{{ old('title', $book->title) }}" maxlength="{{ $book::TITLE_MAX }}" required>
    <p data-error="title">{{ $errors->first('title') }}</p>

    <label for="code">{{ __('library.fields.code') }}</label>
    <input id="code" name="code" value="{{ old('code', $book->code) }}" maxlength="30" required>
    <p data-error="code">{{ $errors->first('code') }}</p>

    <button type="submit">{{ __('library.save') }}</button>
</form>

@includeWhen($book->exists, 'library.books.files')

<script src="{{ asset('js/live-form.js') }}" defer></script>
