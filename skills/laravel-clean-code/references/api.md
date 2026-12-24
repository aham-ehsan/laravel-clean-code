# API: resources and exceptions

Every answer has the same envelope.

```json
{"success": true, "data": {"id": 1}}
{"success": true, "data": [], "pagination": {"page": 1, "per_page": 15, "total": 0, "total_pages": 0}}
{"success": false, "error": "not_available", "message": "The book is not available for lending."}
{"success": false, "error": "validation_failed", "message": "...", "field": "title", "errors": {"title": ["..."]}}
```

`error` is a stable code for the client's code. `message` is a sentence for the person, and may change or be translated.

If the project already has another envelope that clients read, keep it and change the stubs to match.

## Install

1. Copy `stubs/core` into the project root, skipping files that exist: `app`, `lang`, `public`, `tests`, `pint.json`. Leave out the parts the project does not need; each trait and `live-form.js` works alone.
2. Register the macros in `bootstrap/providers.php`:

```php
return [
    App\Providers\AppServiceProvider::class,
    App\Providers\ApiResponseServiceProvider::class,
];
```

3. Register the renderer in `bootstrap/app.php`:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    $exceptions->render(new ApiExceptionRenderer());
})
```

4. Check that `withRouting()` has `api: __DIR__ . '/../routes/api.php'`. The file is not in a new Laravel project; create it.
5. Run `php artisan test tests/Feature/Api/ApiErrorsTest.php`. The tests need Pest, with `Tests\TestCase` bound to the `Feature` folder in `tests/Pest.php`.

`BelongsToOrganization` expects an `organization_id` on users and on the table, and a `created_by` on the table. Rename them to the project's columns, or leave the file out if the project has no organizations.

## Resources

`ApiResource` extends `JsonResource`, adds `success` through `with()`, and gives lists the short `pagination` block.

```php
class BookResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'status'       => $this->status->value,
            'status_label' => $this->status->label(),
            'loans_count'  => $this->whenCounted('loans'),
        ];
    }
}
```

| Answer | Write |
|---|---|
| One record | `return $book->toResource();` |
| A list or a page | `return $books->toResourceCollection(BookResource::class);` |
| A record with a message | `return $book->toResource()->additional(['message' => __('library.lent')]);` |
| No record | `return response()->api();` |
| Values that are not a record | `return response()->api(['count' => 3]);` |

- `#[UseResource(BookResource::class)]` on the model lets `toResource()` work without a name.
- **Always name the class for a list.** An empty list has no model to guess from, and loses `success`.
- Relations through `whenLoaded`, counts through `whenCounted`, so a resource never starts a query.
- An omitted key disappears; it is not `null`. Return `null` when the client expects the key.
- Format dates and cast numbers in the resource.
- Do not write `new BookResource($book)`, and do not wrap a resource in `response()->api()`.

### The shape to aim for

One address, one line. The route finds the record, the resource gives the shape, the base classes add `success` and `pagination`:

```php
class BookProfileController extends Controller
{
    public function __invoke(Book $book): BookProfileResource
    {
        return $book->toResource(BookProfileResource::class);
    }
}

class BookLoansController extends Controller
{
    public function __invoke(Book $book): ResourceCollection
    {
        return $book->loans()->latest('id')->paginate(15)->toResourceCollection(LoanResource::class);
    }
}
```

## Response macros

`ApiResponseServiceProvider` adds two methods to `response()`. They are the only place that writes the envelope by hand.

```php
response()->api(mixed $data = null, array $extra = [], int $status = 200)
response()->apiError(string $error, ?string $message = null, int $status = 422, array $extra = [])
```

| Write | Answer |
|---|---|
| `response()->api()` | `{"success": true}` |
| `response()->api(['count' => 3])` | `{"success": true, "data": {"count": 3}}` |
| `response()->api([])` | `{"success": true, "data": []}` |
| `response()->api($data, ['message' => $text], 202)` | `message` beside `data`, status 202 |
| `response()->apiError('step_changed', status: 409)` | `{"success": false, "error": "step_changed"}` |
| `response()->apiError('busy', $text, 429, ['minutes' => 5])` | `minutes` beside `error` |

- `null` data leaves the `data` key out; an empty array keeps it.
- Do not write `response()->json(['success' => ...])` in a controller.
- The macro belongs to one `ResponseFactory` class. If the project has its own factory, register the macro on that one.

## Exceptions

`app/Exceptions` holds one class for each kind of failure, and one renderer for the rest.

| Class | Meaning | Logged |
|---|---|---|
| `ActionRefused` | the rules say no | no |
| `ActionFailed` | we tried and something broke; the cause is kept in `previous` | yes |
| `ApiExceptionRenderer` | turns every other exception into the envelope | as Laravel decides |

```
model throws ActionRefused ──────────► its own render() ──► apiError(code, message, 422)
model throws ActionFailed ───────────► its own render() ──► apiError(code, message, 500)
FormRequest fails ───────────────────┐
abort(403), 404, 405, 429 ───────────┼► ApiExceptionRenderer ──► apiError(...)
any other Throwable ─────────────────┘                           500 with a general message
```

| Source | Status | `error` |
|---|---|---|
| `ActionRefused` | 422 or the given one | the code you give, or `rejected` |
| `ActionFailed` | 500 or the given one | the code you give, or `internal_error` |
| Validation | 422 | `validation_failed`, with `field` and `errors` |
| Not signed in | 401 | `unauthorized` |
| `abort(403)` or a denied gate | 403 | `forbidden` |
| Missing record or address | 404 | `not_found` |
| Wrong method | 405 | `method_not_allowed` |
| `abort(409)` | 409 | `conflict` |
| Rate limit | 429 | `too_many_attempts`, headers kept |
| Anything else | 500 | `internal_error` |

Rules:

- **No `try/catch` in controllers.** Catch only to do something useful: undo a step outside the database, or turn a known failure into a clear refusal.
- **Never return `$e->getMessage()` of an unknown exception.** It can hold SQL, paths and class names. The renderer replaces it, and the log keeps the original.
- The renderer keeps the message of `abort(403, 'text')` and replaces Laravel's own texts, such as "No query results for model [App\Models\Book]".
- `ActionRefused` is a normal answer, so it is not logged (`ShouldntReport`). On a web page it goes back with the input and a `warning` flash; the layout must show it.
- A ready response inside a guard: `abort_if($locked, response()->apiError('locked_out', $text, 429, ['minutes' => 5]))`.
- A known failure of another system becomes a clear sentence, and the log keeps the cause:

```php
try {
    $gateway->send($message);
} catch (ConnectionException $e) {
    throw new ActionFailed(__('messages.not_sent'), $e, 'delivery_failed', 502);
}
```

- A module with many codes extends the exception and names each case, so the model reads `throw LoanRefused::notAvailable();`

```php
class LoanRefused extends ActionRefused
{
    public static function notAvailable(): static
    {
        return new static(__('library.refused.not_available'), 'not_available');
    }

    public static function alreadySent(): static
    {
        return new static(__('library.refused.already_sent'), 'already_sent', status: 409);
    }
}
```

- An exception that has `render()` answers for itself. Returning `false` from it passes the exception on to the renderer.
- The status codes live in one constant, `ApiExceptionRenderer::ERRORS`. Do not add rules for single addresses there; give the exception its own code instead.
