# Cache

Docs: https://laravel.com/docs/13.x/cache

Cache a value that is read often, is slow to build and may be a little old. A fast query does not need it. First look for a missing index or an N+1 query.

## The helper

| Write | Result |
|---|---|
| `cache('key')` | the value, or `null` |
| `cache('key', 'default')` | the value, or the default. The default is not stored |
| `cache(['key' => $value], 600)` | stores for 600 seconds; `now()->plus(minutes: 10)` also works |
| `cache()->remember(...)` | every other method |

The array form stores **only the first pair**. For several, use `cache()->putMany([...], 600)`. Without a time the value never expires.

`Cache::` and `cache()` are the same store. Use one of them in a project.

## Methods

```php
$stats = Cache::remember("books.{$organizationId}.stats", now()->plus(minutes: 10), fn () => Book::stats());
```

| Method | Use |
|---|---|
| `remember($key, $ttl, $closure)` | read, or build and store |
| `rememberForever($key, $closure)` | the same without an end; only when something clears it |
| `flexible($key, [300, 900], $closure)` | fresh for 300 seconds; until 900 the old value is served and rebuilt after the response |
| `memo()->get($key)` | read the store once per request |
| `add($key, $value, $ttl)` | store only if missing; returns `true` when it stored |
| `pull($key)` | read and delete, for a one-time value |
| `forget($key)` | delete |

- **`null` is not remembered.** The closure runs again each time. Return `false`, `0` or `[]` for "nothing found".
- `flush()` empties the whole store, including what other parts of the application keep there. Use `forget()`.

## What to store

| Store | Do not store |
|---|---|
| numbers, strings, arrays | models and collections |
| totals and statistics | lists with search and pages; too many keys |
| settings and options that rarely change | permissions and balances that must be right now |
| a token from another system, shorter than its life | passwords and personal data without a need |

New Laravel projects have `'serializable_classes' => false` in `config/cache.php`. A stored model or collection then comes back as `__PHP_Incomplete_Class`. The `array` store used in tests keeps the real object, so **the tests pass and the page breaks**. Store an array:

```php
Cache::remember($key, 600, fn () => Shelf::orderBy('name')->get(['id', 'name'])->toArray());
```

## Keys

- One method builds the key, and reading and clearing both use it.
- Every value that changes the result is in the key: organization, language, year. A key without the organization shows one organization's data to another.
- Put the user in the key only when the value depends on the user.

```php
public static function statsKey(int $organizationId): string
{
    return "books.{$organizationId}.stats";
}
```

## Clearing

Clear in the model, so every path that saves is covered:

```php
protected static function booted(): void
{
    $clear = fn (self $book) => DB::afterCommit(fn () => Cache::forget(self::statsKey($book->organization_id)));

    static::saved($clear);
    static::deleted($clear);
}
```

- `afterCommit`: without it, another request can rebuild the old value before the transaction ends.
- `Book::where(...)->update([...])` and mass deletes fire no model events. Call `forget()` after them.
- Keep an end time even when events clear the key. It limits the damage of a missed one.

## Locks

For work that must not run twice at the same moment, such as an import:

```php
$done = Cache::lock("import.{$organizationId}", 120)->get(fn () => $this->import());
```

- The result is `false` when the lock is taken.
- `block(5, $closure)` waits up to 5 seconds, then throws `LockTimeoutException`.
- The time is longer than the slowest run; after it, the lock opens by itself.
- With several servers, all of them must use the same store. A lock in the `file` store covers one server.
- For one database row, use `lockForUpdate()` inside a transaction instead.

## Testing

- `Cache::shouldReceive('get')` also covers `cache('key')`.
- Test the behavior: change the record, then read the value again and expect the new one.
- `$this->travel(11)->minutes()` checks the end time.
- To check what is stored, run one test with `config(['cache.default' => 'database'])` or `'file'`.
