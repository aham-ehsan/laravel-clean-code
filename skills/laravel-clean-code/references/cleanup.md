# Cleaning a module

## Order of work

| Step | Do | Done when |
|---|---|---|
| 1. Routes | One file per module, `[Controller::class, 'method']`, `resource` / `apiResource` limited to methods that exist | No closures, no string actions |
| 2. Controller | Move queries to scopes, decisions to the model, extra actions to their own controller | Each method is a few lines |
| 3. Request | Move every input check to `rules()` | Only `validated()` is used |
| 4. Model | Name the states and actions, split long files by subject | No raw status numbers outside the model or enum |
| 5. Output | Resource for JSON, `with('success')` after a redirect for pages | No `response()->json()` by hand |
| 6. Text | Move sentences to lang files | No sentences in PHP |
| 7. Format | Pint on the changed files | No diff on a second run |

Keep each step a separate commit when the module is large. A reviewer can then see a move as a move.

## What to look for

| You see | Replace with |
|---|---|
| `Model::find($id)` plus a null check | route model binding |
| `where('organization_id', ...)` in many controllers | global scope in the model |
| `$request->all()` or `$request->input()` in `create()` | `$request->validated()` |
| `if ($book->status == 2)` | `$book->isBorrowed()` with an enum behind it |
| `try { ... } catch { return error; }` in a controller | let the exception reach the renderer |
| The same `if` before update and delete | `GuardsChanges` with `updateBlockedReason()` |
| A chain of `if / elseif` that returns values | `match (true)` |
| Nested `if` | early exit with `abort_if`, `throw_if` or `return` |
| A loop that builds an array | `map`, `filter`, `groupBy`, `sum` |
| A query inside a loop or a Blade view | `with()`, `withCount()` |
| The same block in two controllers | a scope or a model method; a small trait only when it must stay in the controller |
| `new Book()` for an empty form | `Book::make()` |
| `Carbon::parse($x)` | `now()->parse($x)` |
| `Str::lower($x)` | `str($x)->lower()` |

## Before and after

Before:

```php
public function lend(Request $request, $id)
{
    try {
        $book = Book::where('organization_id', auth()->user()->organization_id)->where('id', $id)->first();
        if (!$book) {
            return response()->json(['success' => false, 'error' => 'not_found'], 404);
        }
        if (!$request->borrower) {
            return response()->json(['success' => false, 'error' => 'validation_failed'], 422);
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

        return response()->json(['success' => true, 'data' => ['id' => $book->id, 'status' => 2]]);
    } catch (Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
    }
}
```

After:

```php
public function store(LendBookRequest $request, Book $book): JsonResource
{
    $book->lendTo($request->validated('borrower'));

    return $book->toResource();
}
```

| Part that left the controller | Now in |
|---|---|
| Organization filter | `BelongsToOrganization` |
| Lookup and 404 | route model binding and `ApiExceptionRenderer` |
| Input check | `LendBookRequest` |
| "Is it available?" | `Book::lendTo()`, which throws `ActionRefused` |
| Two saves that could half succeed | `DB::transaction` in `lendTo()` |
| JSON shape | `BookResource` |
| Leaking the exception text | gone |

This example also changes the JSON: `status` was a number and is now text. In a real cleanup, keep the number in the resource unless the clients agree.

## Traps

- **Changing JSON by accident.** `1` becoming `"available"`, a missing key instead of `null`, `200` becoming `201`. A model that was just created answers `201`; use `$model->fresh()->toResource()` if the client expects `200`.
- **Casting a column to an enum without looking at the data.** One unexpected value in the table throws a `ValueError` and breaks the page. Run `select distinct` first.
- **`collect($ids)->map(intval(...))`.** The key is passed as the base argument. Write `fn ($id) => (int)$id`.
- **`exists` and `unique` rules ignore global scopes.** Add the organization condition yourself.
- **An ungrouped `orWhere` next to a hand-written organization condition** returns other organizations' rows. Wrap it in a closure or use `whereAny`.
- **A shared helper changed for one screen.** Find every caller first.

## Sending it for review

- One pull request per module or decision. A reviewer should be able to read it in one sitting.
- Moves, behavior changes and deletions in separate commits.
- When one pull request depends on another, say so in the first line, and merge in order.
- Security fixes go alone and first, so they can be released without the rest.
- Say what was tested, what was not, and what must run on the server.

## Final checklist

- [ ] Controller methods hold no query, calculation or `try/catch`.
- [ ] No organization or user id is passed from a controller.
- [ ] Only `validated()` reaches `create()` and `update()`.
- [ ] Writes of more than one row run in a transaction.
- [ ] Refusals come from the model and have a message in every language.
- [ ] Nothing dead is left: routes, imports, methods, views, lang keys.
- [ ] API JSON compared before and after.
- [ ] Pint is clean, and tests pass.
