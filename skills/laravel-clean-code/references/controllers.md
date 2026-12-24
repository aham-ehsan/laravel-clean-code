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
- Every method declares its return type: `View`, `RedirectResponse`, `JsonResource`, `ResourceCollection`, `JsonResponse`, `StreamedResponse`. See [responses.md](responses.md) for headers and streams.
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

Several plain API resources in one call:

```php
Route::apiResources([
    'photos' => PhotoController::class,
    'posts'  => PostController::class,
]);
```

The options are shared: `Route::apiResources([...], ['only' => ['index', 'show']])`. A resource that needs its own options gets its own `Route::apiResource` line.

### Constraints

```php
public function boot(): void
{
    Route::pattern('id', '[0-9]+');
}
```

- In `AppServiceProvider::boot()`, for every route that has a parameter named `{id}`. A `{book}` parameter is not covered; name each one.
- It applies only to routes registered after it. `boot()` runs before the route files in a normal Laravel project.
- A `where()` on the route wins over the pattern.
- For one route: `->whereNumber('book')`, `->whereIn('status', BookStatus::cases())`.
- An address that does not match is a 404 before any query. Without a constraint, MySQL reads `12abc` as 12 and opens record 12.

## Middleware

| Situation | Write it in |
|---|---|
| The whole module needs it (`auth`) | the route group |
| One action of a resource | `->middlewareFor('destroy', 'verified')` on the route |
| The controller always needs it, whatever the route | `#[Middleware]` on the class |
| One action has a permission from a policy or gate | `#[Authorize]` on the method |
| The list is built by code, or the project already uses it | `HasMiddleware` |
| Every request of the application | `bootstrap/app.php` |

**Pick one place per module.** When half of the protection is in the routes and half in the controllers, nobody sees what is missing. `php artisan route:list -v` shows the result.

### On the controller, as attributes

```php
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Routing\Attributes\Controllers\WithoutMiddleware;

#[Middleware('auth')]
#[Middleware('log', only: ['index'])]
#[Middleware('subscribed', except: ['store'])]
class BookController extends Controller
{
    #[Middleware('verified')]
    public function index(): View

    #[WithoutMiddleware('subscribed')]
    public function show(Book $book): View
}
```

- The class and the method add up; a child class inherits the attributes of its parent.
- `#[WithoutMiddleware]` removes middleware that came from the route file, the group, the class or a parent class. It takes `only` and `except` on the class.
- It does not remove global middleware.
- It must name the middleware as it was added. `WithoutMiddleware('role')` does not remove `role:editor`; write `role:editor`.

### On the controller, as a method

```php
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class BookController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            'auth',
            new Middleware('log', only: ['index']),
            new Middleware('subscribed', except: ['store']),
        ];
    }
}
```

- **Without `implements HasMiddleware` the method is ignored**, with no error, and the pages stay open to everyone.
- The two `Middleware` classes are different. The method uses `Illuminate\Routing\Controllers\Middleware`; the attribute is `Illuminate\Routing\Attributes\Controllers\Middleware`.

### Permission as an attribute

```php
use Illuminate\Routing\Attributes\Controllers\Authorize;

#[Authorize('create', [Comment::class, 'post'])]
public function store(StoreCommentRequest $request, Post $post): RedirectResponse

#[Authorize('delete', 'comment')]
public function destroy(Comment $comment): RedirectResponse
```

- First the ability, then the class or the name of the route parameter, not the variable.
- The ability comes from a policy or from `Gate::define()`.
- A refusal is a 403 before the method runs.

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
