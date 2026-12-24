# Modernize an old Laravel app: API controllers and `app/`

Instructions for Claude. Read all of it, then work in the project you are in. The project's own rules (CLAUDE.md, README, a recently merged module) win over this file.

**Goal:** a developer who knows Laravel opens any file under `app/` and understands it at once. Controllers receive, call one model method, and answer.

## Limits

1. **The API's JSON is a contract.** Same keys, types, `null`s and status codes, unless the user approves a change.
2. Do not upgrade Laravel, PHP or a package, and do not change the database, without asking.
3. One module at a time. Finish the first one, show it to the user, and continue after they agree with the style.
4. A bug you find is a separate change. Tell the user; do not hide it in the cleanup.
5. Commit, push and open pull requests only when asked.

## Start

1. Read the version in `composer.lock`, then `routes/api.php`, `app/Http/Kernel.php` or `bootstrap/app.php`, `app/Exceptions` and the tests.
2. Report briefly: the modules, how many API controllers, the longest five, which have tests, and the JSON envelope in use.
3. Propose an order: a small module first, money and permissions last.

Use only what the installed version has:

| Feature | From | In older versions |
|---|---|---|
| `#[Fillable]`, `#[Hidden]`, `#[Middleware]` attributes | 13 | `$fillable`, `$hidden`, middleware in the routes |
| `$model->toResource()`, `#[Scope]` | 12 | `new BookResource($book)`, `scopeListing()` |
| `casts()` method, `chaperone()`, `ShouldntReport` | 11 | `$casts` property, `with('loans.book')`, `$dontReport` |
| `withExceptions()` in `bootstrap/app.php` | 11 | `app/Exceptions/Handler.php` |
| Enum casts | 8 with PHP 8.1 | constants on the model |

## Where things go

| Part of `app/` | Holds | Does not hold |
|---|---|---|
| `Http/Controllers/Api/<Module>` | permission, one model call, the answer | queries, calculations, `try/catch`, `new Model()` |
| `Http/Requests/<Module>` | every input check, one class for each form | checks on the state of the record |
| `Http/Resources/<Module>` | the JSON, key by key | queries |
| `Models/<Module>` | relations, scopes, `isX()` questions, actions such as `lendTo()` | request, session or JSON code |
| `Models/<Module>/Concerns` | traits, one subject each, when a model is long | |
| `Enums` | fixed lists of values, with `label()` | lists that people edit on a screen |
| `Casts` | a conversion used on several columns | |
| `Exceptions` | `ActionRefused`, `ActionFailed`, one API renderer | |
| `Listeners` | reactions to Laravel events or to another module | a call that the model could make directly |
| `Providers` | bindings, macros, gates | queries |

Services, repositories, helpers and base controllers: if a class only forwards a call, move its body to the model and delete it. Keep one that talks to an outside system. If the project uses policies, keep them.

## One controller, step by step

1. **Pin the behavior.** Write tests on the current code: success, bad input, no permission, someone else's record, not found. Save the real JSON of each address.
2. **Routes:** `apiResource` limited to the methods that exist. An action outside the five gets its own controller: `BookLoanController@store`, not `BookController@lend`.
3. **Input** to a FormRequest. Only `validated()` reaches the model, never `all()`.
4. **Lookup** through route model binding. The organization or owner filter goes in a global scope, not in each controller.
5. **Queries** to scopes, with `with()` and `withCount()` for what the answer reads. No query inside a loop.
6. **Decisions** to the model. It throws `ActionRefused` with a stable code. More than one write runs in `DB::transaction`.
7. **Answer** through a resource.
8. **Delete what is dead** after searching the whole project, including views, JavaScript, config and strings.
9. Run the tests and compare the JSON with step 1. Format only the files you changed.

Before:

```php
public function lend(Request $request, $id)
{
    try {
        $book = Book::where('organization_id', auth()->user()->organization_id)->find($id);
        if (!$book) {
            return response()->json(['success' => false, 'error' => 'not_found'], 404);
        }
        if ($book->status != 1) {
            return response()->json(['success' => false, 'error' => 'not_available'], 422);
        }
        $loan = new Loan();
        $loan->book_id = $book->id;
        $loan->borrower = $request->borrower;
        $loan->save();
        $book->status = 2;
        $book->save();

        return response()->json(['success' => true, 'data' => $book]);
    } catch (Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
    }
}
```

After:

```php
class BookLoanController extends Controller
{
    public function store(LendBookRequest $request, Book $book): JsonResource
    {
        $book->lendTo($request->validated('borrower'));

        return $book->toResource(BookResource::class);
    }
}
```

## Answers and errors

| Answer | Write |
|---|---|
| Record | `return $book->toResource(BookResource::class);` |
| List | `return $books->toResourceCollection(BookResource::class);` |
| No record | `return response()->api();` |
| Refusal | the model throws `ActionRefused`; the renderer gives `{"success": false, "error": "code", "message": "..."}` |
| Anything unexpected | one renderer gives a general 500; the log keeps the details |

`ApiResource`, `response()->api()`, `apiError()`, `ActionRefused`, `ActionFailed` and `ApiExceptionRenderer` are ready in [stubs/core](https://github.com/aham-ehsan/laravel-clean-code/tree/main/skills/laravel-clean-code/stubs/core), written for Laravel 13. Copy only what is missing, adapt it to the installed version, and **change the envelope to the one the project already sends**.

## Traps

- Returning a model sends every column. Always a resource; secrets also in `$hidden`.
- A created record answers 201 through a resource. If the client expects 200, use `$book->fresh()`.
- A `date` cast leaves as UTC, which can be the previous day. Use `date:Y-m-d` or format it in the resource.
- Before casting to an enum, run `select distinct` on the column. One unknown value breaks the page.
- `with('loans:id,borrower')` without the foreign key returns an empty list, with no error.
- `exists` and `unique` rules ignore global scopes. Add the organization condition.
- An `orWhere` outside a closure escapes the organization filter.
- `Book::where(...)->update()` fires no model events and no custom casts.
- Never answer with `$e->getMessage()` of an unknown exception.

## Style

- Three blocks in a method: permission, action, answer, with a blank line between them. Return types everywhere.
- Names explain; no comments that repeat the code.
- Early exit instead of nested `if`; `match` instead of a chain of `elseif`.
- Sentences in lang files, in every language of the project.

## Done, for each module

- [ ] No query, calculation or `try/catch` in the controllers.
- [ ] Only `validated()` reaches the model.
- [ ] Another organization's record is a 404, a missing permission a 403.
- [ ] The number of queries does not grow with the number of rows.
- [ ] JSON is the same as before, or the change was approved.
- [ ] Nothing dead is left, and the tests pass.

Then report: what only moved, what changed in behavior, what was not tested, and the next module.

## More detail

Open one only when the step needs it: [api](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/api.md), [controllers](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/controllers.md), [models](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/models.md), [queries](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/queries.md), [serialization](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/serialization.md), [cleanup](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/cleanup.md), [security](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/security.md), [testing](https://raw.githubusercontent.com/aham-ehsan/laravel-clean-code/main/skills/laravel-clean-code/references/testing.md).
