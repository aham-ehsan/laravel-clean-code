# Models

## Order inside the file

1. `use` traits
2. constants
3. `$attributes`
4. `booted()`
5. `casts()`
6. relations
7. scopes
8. static methods
9. questions: `isLocked()`, `daysLeft()`
10. actions: `lock()`, `lendTo()`
11. private methods

## Declaring

```php
#[Fillable(['title', 'code'])]
#[UseFactory(BookFactory::class)]
#[UseResource(BookResource::class)]
class Book extends Model
```

- `#[Table('library_book', key: 'book_id', timestamps: false)]` when the table does not follow Laravel's names.
- Leave `status`, owner and organization columns out of `Fillable`. A status changes through an action.

## Queries are scopes

```php
#[Scope]
protected function listing(Builder $query): void
{
    $query->withCount('loans')->latest('id');
}
```

The controller reads as a sentence: `Book::listing()->search($term)->paginate(15)`.

Name a scope after its meaning (`receivedBy`, `overdue`), not its columns. Several counts over loaded rows belong in a custom collection with `#[CollectedBy(X::class)]`.

## Parent from the child

`Book::with('loans')` loads the loans, but `$loan->book` inside the loop still runs one query for each loan. `chaperone()` gives every child the parent that is already loaded:

```php
public function loans(): HasMany
{
    return $this->hasMany(Loan::class)->chaperone();
}
```

- Use it when the code reads the parent from the child: a `link()` or `isLocked()` on the child that asks its parent. If nothing reads `$loan->book`, leave it out.
- Works on `hasMany`, `hasOne`, `morphMany` and `morphOne`, with `with()`, `$book->loans`, `$book->loans()->get()` and `$book->loans()->create()`.
- It works only when the children are reached through the parent. `Loan::listing()` still needs `with('book')`.
- `toArray()` then repeats the parent inside every child. In JSON use a resource, which lists its own keys.
- To switch it off: `$book->loans()->withoutChaperone()`.
- For one query only, without changing the relation:

```php
$books = Book::with([
    'loans' => fn ($loans) => $loans->chaperone(),
])->get();
```

- Laravel guesses the name of the relation back to the parent from the key and the class, then tries `owner`. When the name differs, give it: `->chaperone('item')`. When it finds nothing it throws `RelationNotFoundException`.

## A parent that may be missing

`withDefault()` gives an empty model instead of `null`, so the page prints `{{ $book->owner->name }}` with no check:

```php
public function owner(): BelongsTo
{
    return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => __('library.no_owner')]);
}
```

Without values, `->withDefault()` prints nothing. For one place, `$book->owner?->name` is enough.

- For showing a missing parent only. The default is an object, so `if ($book->owner)` is always true; ask `$book->owner->exists` or look at the key column.
- It has no id. Do not build a link from it, and it is not saved.
- It works on `belongsTo`, `hasOne` and `morphOne`, and does not replace eager loading.
- Leave it out when a missing parent is an error; the empty page would hide it.

## Organization and user

`BelongsToOrganization` in the stubs filters every query by the signed-in user's organization and fills `organization_id` and `created_by` on create. Effects:

- Another organization's id in the address is a 404, with no check in the controller.
- `??=` keeps a value that a factory or a job gives explicitly.
- A queue job or command has no signed-in user, so the scope finds nothing there. Use `withoutGlobalScope('organization')` and give the organization explicitly.
- Child tables without the column: filter with `whereHas` on the parent.

## Refusing an action

Return the reason, and let one place throw:

```php
public function deleteBlockedReason(): ?string
{
    return $this->isBorrowed() ? __('library.refused.borrowed') : null;
}
```

`GuardsChanges` calls it on `deleting` and `updating`. The page can call the same method to disable a button and show why.

These events do not fire for mass queries such as `Book::where(...)->delete()`.

For an action with its own error code:

```php
$this->refuseIf($this->isBorrowed() ? null : __('library.refused.not_borrowed'), 'not_borrowed');
```

## Actions

```php
public function takeBack(): void
{
    DB::transaction(function (): void {
        $this->lockRow();
        $this->refuseIf($this->isBorrowed() ? null : __('library.refused.not_borrowed'), 'not_borrowed');

        $this->loans()->whereNull('returned_at')->update(['returned_at' => now()]);
        $this->moveTo(BookStatus::Available);
    });
}
```

- A transaction when more than one row changes.
- Lock and re-read the row before checking its state, or two requests at the same moment can both pass the check.
- Send mail and notifications after the commit.
- If the action only creates one row, use plain `Book::create($request->validated())`. Do not wrap it in a method.

## Splitting

Split when a file covers several subjects, not at a line count. One trait per subject: `Lending`, `Recipients`, `Reports`. A trait used by several modules goes in `app/Models/Concerns`.

## Enums

```php
enum BookStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';

    public function label(): string
    {
        return __("library.statuses.{$this->value}");
    }
}
```

- Behavior that depends on the value is a method on the enum with `match ($this)`.
- A single special value stays a constant on the model.
- `$attributes` takes the backing value: `BookStatus::Available->value`.
