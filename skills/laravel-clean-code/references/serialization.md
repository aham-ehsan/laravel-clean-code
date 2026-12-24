# Models as arrays and JSON

Docs: https://laravel.com/docs/13.x/eloquent-serialization


## Which one

| Need | Write |
|---|---|
| Answer of an API | `toResource()`, see [api.md](api.md) |
| Data for JavaScript in a page | `@js($books->map->only(['id', 'title']))` |
| Value to keep in the cache | `->toArray()` on a query that selects its columns |
| Options of a select | `pluck('title', 'id')` |

Never return a model or a collection from an API controller. `return $user;` sends every column, and a column added next year goes out by itself.

## What toArray gives

- All columns, the values in `#[Appends]`, and **every loaded relation**, with their relations inside. `attributesToArray()` leaves the relations out.
- A relation `topOwner()` becomes the key `top_owner`.
- An enum becomes its value.
- `toJson()` and `(string)$book` give the same as JSON.

## Hiding

```php
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
```

- Put every secret in `#[Hidden]`: password, token, PIN. It is the last guard when someone forgets the resource.
- `#[Visible([...])]` is the opposite: only what is listed goes out, and a new column stays hidden. Safer for a table with many private columns.
- A relation is hidden by its method name.
- It hides from arrays and JSON only. `$user->password` still reads, and a resource that names the column still sends it.

For one record or collection:

| Method | Does |
|---|---|
| `makeHidden`, `makeVisible` | adds to the hidden list, or removes from it |
| `setVisible(['id', 'name'])` | only these |
| `setHidden([...])` | **replaces** the list: what `#[Hidden]` had goes out again |

They change the object itself, so a later `toArray()` on it gives the changed form too.

## Extra values

```php
return $book->append('display_name')->toArray();
```

`#[Appends]` computes the value on every `toArray()`. If the accessor reads a relation, that is a query for each row. Prefer a key in the resource, or `append()` where it is needed.

## Dates

A `date` or `datetime` cast leaves as UTC. With the application at UTC+3, the date `2026-05-10` becomes `"2026-05-09T21:00:00.000000Z"`: **the previous day**.

```php
protected function casts(): array
{
    return [
        'due_on'  => 'date:Y-m-d',
        'lent_at' => 'datetime:Y-m-d H:i',
    ];
}
```

- The format is for arrays and JSON only. In PHP the value is still a Carbon object.
- For all dates of a model, override `serializeDate(DateTimeInterface $date): string`.
- In a resource write it directly: `$this->due_on?->toDateString()`.
- Changing the format of an API that is in use breaks its clients. Agree on it first.
