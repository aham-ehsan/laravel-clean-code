# Pages, forms and lists

## Blade

- A view prints. Queries, permissions and calculations are ready before it: `$book->deleteBlockedReason()`, `$book->status->label()`.
- Eager load what the page reads, with `with()` in the scope or `load()` in the controller.
- Share markup with `@include('library.books.form', [...])`. Follow the project if it uses `<x-...>` components.
- `{{ }}` always. `{!! !!}` only for HTML the project built itself, never for text a person typed.
- A value inside a script: `@js($value)`.
- Classes and attributes: `@class([...])`, `@selected()`, `@checked()`, `@disabled()`.
- Sentences come from `__()`. Add each key to every language in the same change.

## Several lists on one page

When the tabs are a closed set, bind the tab to an enum:

```php
Route::get('requests/{type?}', [RequestController::class, 'index'])
    ->whereIn('type', RequestType::cases())
    ->name('requests.index');
```

Then one controller method, one scope `listing(RequestType $type)`, and one partial per type for the row. What differs between types (label, columns, relation to load) is a method on the enum, not an `if` in the view.

Load only the open tab. The others need a count, not their rows.

## Forms that answer without a reload

The same rules check the form in the browser and on save, with Laravel Precognition and no package:

1. Add the middleware to the write routes:

```php
Route::resource('books', BookController::class)
    ->middlewareFor(['store', 'update'], HandlePrecognitiveRequests::class);
```

2. Mark the form, and give each field a place for its error:

```blade
<form method="post" action="..." data-live data-failed="{{ __('library.failed') }}">
    @csrf
    <p data-error="form" role="alert"></p>
    <input name="title" value="{{ old('title', $book->title) }}">
    <p data-error="title">{{ $errors->first('title') }}</p>
</form>
```

3. Load `live-form.js` from `stubs/core/public/js`.

On submit, the script sends the input with a `Precognition` header. Laravel runs the middleware and the FormRequest, and stops before the controller. A 204 submits the form normally; errors appear under their fields.

- The normal submit keeps the redirect and the success message. A write answered with JSON needs its own code for both.
- Every rule must be in the FormRequest to be part of the check. A refusal thrown by the model appears after the real submit.
- Test that the check saves nothing: `$this->withPrecognition()->postJson(...)->assertSuccessfulPrecognition()`.
- A file input is uploaded twice this way. Leave `data-live` off upload forms.
- The page still works without JavaScript.

## Confirming a delete

The button opens a small page or modal that names the record. That page has the form with `@method('delete')`. A GET address never deletes.

If the action is not possible, disable the button and show the reason next to it. The model still refuses.

## Styles

- One small stylesheet per module, with a class prefix, loaded only on its pages.
- Colors and spacing from the project's CSS variables. One accent color; green and red only for states.
- `margin-inline-start` instead of `margin-left`, so the page works in Arabic and English.
- Check at phone width. A wide table becomes cards or scrolls inside its own box.
