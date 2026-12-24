# Controllers, routes and requests

## Shape of a method

Three blocks, with a blank line between them: guard, action, answer.

```php
public function destroy(Book $book): RedirectResponse
{
    abort_unless($book->isMine(), 403, __('library.refused.not_yours'));

    $book->delete();

    return to_route('library.books.index')->with('success', __('library.deleted'));
}
```

- Drop a block that has nothing to do. Do not add blank lines inside a block.
- Every method declares its return type: `View`, `RedirectResponse`, `JsonResource`, `ResourceCollection`, `JsonResponse`.
- Method order: `index`, `create`, `store`, `show`, `edit`, `update`, `delete` (confirmation page), `destroy`, then private methods.
- After a web write, always redirect, so a refresh does not repeat it.
- An array passed to a view has one key per line. A single key can stay on one line.
- Options shared by `create` and `edit` go in one private `formOptions()`.

## One controller, one subject

A verb that is not one of the seven becomes a controller named after what it creates or changes:

| Instead of | Write |
|---|---|
| `TaskController@lock`, `@unlock` | `TaskLockController@store`, `@destroy` |
| `TaskController@changeStatus` | `TaskStatusController@update` |
| `BookController@lend`, `@return` | `BookLoanController@store`, `@destroy` |
| `IdeaController@submit` | `IdeaSubmissionController@store` |

A controller with a single action can use `__invoke`. Web and API controllers are separate classes that call the same model methods.

## Routes

`routes/web.php` and `routes/api.php` load one file per module:

```php
Route::group([], glob(__DIR__ . '/web/*.php'));
```

```php
Route::middleware('auth')->prefix('library')->name('library.')->group(function (): void {
    Route::resource('books', BookController::class)->except('show');
    Route::singleton('books.loan', BookLoanController::class)->creatable()->only(['store', 'destroy']);
});
```

- Limit a resource to methods that exist.
- A fixed address such as `books/export` goes before the resource.
- A child is bound inside its parent with `Route::scopeBindings()`.
- Never change data in a GET route.
- For an API, replace `auth` with the guard the project uses, such as `auth:sanctum`.

## Requests

```php
class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:' . Book::TITLE_MAX],
            'code'  => ['required', 'string', 'max:30', $this->uniqueCode()],
        ];
    }
}
```

- Extend `FormRequest` directly. No project base request and no `UpdateX extends StoreX`; two repeated lines are easier to read than an inheritance chain.
- One request for store and update when the rules are the same.
- Rules as arrays, limits from model constants, lists from `Rule::enum()`.
- `authorize()` stays in the file even when it only returns `true`.
- Prepare input in `prepareForValidation()`, not in the controller.
- `#[StopOnFirstFailure]` when the client shows one message at a time.
- Checks on several fields go in `after()`. Checks on the state of the record go in the model.
