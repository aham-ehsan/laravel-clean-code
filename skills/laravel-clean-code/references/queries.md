# Faster queries

Docs: https://laravel.com/docs/13.x/eloquent-relationships and https://laravel.com/docs/13.x/queries

Count the queries of the page first, change one thing, count again.

## Choose by what the page needs

| The page shows | Write | Not |
|---|---|---|
| Names from another table | `with('owner')` | `$book->owner->name` in a loop without it |
| How many children | `withCount('loans')` | `$book->loans->count()` |
| A total, the largest, the last date | `withSum`, `withMax` | loading the children and adding |
| Whether there are any | `withExists('loans')` | `withCount` and `> 0` |
| The newest child | a `latestLoan()` relation with `with()` | loading all children and `->first()` |
| One column of the newest child | a subquery in `addSelect` | a relation for one word |
| The parent from the child | `chaperone()` | `with('loans.book')` |

With 25 rows on a page, most lines of the "Not" column run about 26 queries. The "Write" column runs 1 or 2.

## Loading less

```php
Book::with(['owner:id,name', 'loans' => fn ($loans) => $loans->latest('id')->limit(3)])->paginate(25);
```

- Named columns must include the key: `owner:id,name`, and for children the foreign key, `loans:id,book_id,borrower`. **Without `book_id` the list comes back empty, with no error.**
- `limit()` inside `with()` is for each parent, not for the whole page.
- Nested: `with(['owner' => ['branch', 'job']])` or `with('owner.branch')`.
- `loadMissing('owner')` when the record may already have it.
- Keep `$with` on the model empty. It loads on every query, also where nobody reads it.

## One row out of many

```php
public function latestLoan(): HasOne
{
    return $this->loans()->one()->latestOfMany();
}

public function currentPrice(): HasOne
{
    return $this->hasOne(Price::class)->ofMany(
        ['starts_on' => 'max', 'id' => 'max'],
        fn (Builder $query) => $query->where('starts_on', '<=', today()),
    );
}
```

One column only, and sorting by it in the database:

```php
Book::addSelect(['last_borrower' => Loan::select('borrower')
    ->whereColumn('book_id', 'books.id')
    ->latest('id')
    ->limit(1),
])->paginate(25);

Book::orderByDesc(Loan::selectRaw('max(created_at)')->whereColumn('book_id', 'books.id'))->paginate(25);
```

## Counts and totals

```php
Book::withCount(['loans', 'loans as open_loans_count' => fn (Builder $query) => $query->whereNull('returned_at')])
    ->withSum('loans as fees_total', 'fee');

$totals = Loan::toBase()
    ->selectRaw('count(*) as total, sum(returned_at is null) as open_total')
    ->first();
```

- Several numbers for the top of a page: one `selectRaw`, not one query for each card.
- `withSum` gives `null` when there are no rows.
- `select()` goes **before** `withCount()`. After it, the count disappears.
- For a record already loaded: `loadCount`, `loadSum`.

## Filtering by a relation

| Need | Write |
|---|---|
| Rows of one parent, or of several | `Loan::whereBelongsTo($book)`, `whereBelongsTo($books)` |
| Has at least one, three | `has('loans')`, `has('loans', '>=', 3)` |
| Has one that matches | `whereRelation('loans', 'borrower', '=', $name)`, or `whereHas` with a closure |
| Has none | `whereDoesntHave('loans')` |
| Filter by the match and load the same rows | `withWhereHas('loans', fn ($loans) => $loans->whereNull('returned_at'))` |

- Always give the operator to `whereRelation` when the value comes from a person.
- Group every `orWhere` in a closure. On a relation, an ungrouped one returns rows of other parents.
- `has()` and `whereHas()` need an index on the foreign key.

## A narrower relation

```php
public function openLoans(): HasMany
{
    return $this->loans()->withAttributes(['status' => LoanStatus::Open->value]);
}
```

`withAttributes` filters, and also fills the value on `$book->openLoans()->create([...])`. A plain `where()` only filters.

Through a middle table: `$this->through('shelves')->has('books')`.

## Many rows

| Task | Method |
|---|---|
| A page | `paginate()` |
| Read all, with relations | `with(...)->lazy()` |
| Read all, without relations | `cursor()`; it ignores `with()` and falls back to a query per row |
| Change the column you filter by | `lazyById()` or `chunkById()` |
| Change all in one go | `Book::where(...)->update([...])`; no model events |

## Finding what is missing

- `Model::preventLazyLoading(!app()->isProduction())` in `boot()` throws when a list forgets `with()`. It says nothing about a single record.
- `$books->withRelationshipAutoloading()` loads what the loop asks for, for the whole collection at once. `Model::automaticallyEagerLoadRelationships()` does it everywhere. Good for an old page while it waits for cleaning; in new code write `with()`, so the reader sees what the page needs.
- Keep it from coming back with a test:

```php
Book::factory()->count(5)->create();

$this->expectsDatabaseQueryCount(4);
$this->get(route('library.books.index'))->assertOk();
```

The number must stay the same with 5 rows and with 50.

## Still slow

- An index on each foreign key, and on the columns used by `where` and `orderBy` together.
- `whereDate('created_at', $day)` cannot use an index; `whereBetween('created_at', [$from, $to])` can.
- `like '%word%'` reads the whole table. Limit by organization or date first.
- `exists()` instead of `count() > 0`, `value('name')` instead of a whole record.
- See the plan with `Book::listing()->explain()->dd()`.
