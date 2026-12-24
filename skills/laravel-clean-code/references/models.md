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
