# Small helpers: tap and the like

Docs: https://laravel.com/docs/13.x/helpers

Use one when the line becomes shorter **and** still reads at first sight. Two of them inside each other is a sign to write plain lines.

## tap

Does something with a value and gives the same value back.

```php
return tap(Book::make($data), function (Book $book): void {
    $book->code = Book::nextCode();
    $book->save();
});
```

Without a closure, it changes what a method returns:

```php
return tap($book)->update($request->validated())->toResource();
```

`update()` returns `true`; through `tap` the result is the book. The same works for `save` and `delete`.

On a collection or a query, it is a step in the middle of a chain:

```php
$books->sortBy('title')->tap(fn (Collection $books) => logger()->debug('sorted', $books->modelKeys()))->first();
```

Do not use `tap` when the closure's result is needed; that is `pipe` or `with`.

## Repeated filters in a query

First choice: a scope on the model. When the same filter serves several models, a class with `__invoke`:

```php
class CreatedBetween
{
    public function __construct(private readonly CarbonInterface $from, private readonly CarbonInterface $to)
    {
    }

    public function __invoke(Builder $query): void
    {
        $query->whereBetween('created_at', [$this->from, $this->to]);
    }
}
```

```php
Book::query()->tap(new CreatedBetween($from, $to))->paginate(25);
Loan::query()->tap(new CreatedBetween($from, $to))->sum('fee');
```

- `when($value, fn (Builder $query, $value) => ...)` adds a condition only if there is a value. A third argument is the "otherwise".
- `tap` returns the query. `pipe` returns what the closure returns, such as a page or a total.

## Which one

| Need | Write |
|---|---|
| Act on a value, return the value | `tap($value, $closure)` |
| Change a value, return the result | `with($value, $closure)`; on a collection `pipe()` |
| Change it only if it is filled | `transform($value, $closure, $default)` |
| A value only under a condition | `when($condition, $value)`; otherwise `null` |
| Compute once in a request | `once(fn () => ...)` |
| Allow a failure and go on | `rescue($closure, $default)` |
| Try again | `retry(3, $closure, 200)` |
| Refuse | `throw_if`, `abort_unless` |
| Property of something that may be null | `$book->owner?->name`, not `optional()` |
| Run after the answer is sent | `defer(fn () => ...)` |

- `transform(0, ...)` runs; `0` and `false` are not blank. `null`, `''` and `[]` are.
- `once` in a model remembers for that object. Another object of the same row computes again. Do not use it for a value the same request changes.

```php
public function paidTotal(): float
{
    return once(fn () => (float)$this->payments()->sum('amount'));
}
```

- `rescue` hides the failure from the person and logs it. Never around the save itself.
