# Tests

A cleanup without tests is a guess. Cover the current behavior first, then change the code.

## What each screen or endpoint needs

- [ ] It works, and the row in the database is right.
- [ ] Each invalid input is refused, and nothing is saved.
- [ ] A user without the permission gets 403.
- [ ] A record of another organization gets 404.
- [ ] Each business refusal gives its message, and nothing changes.
- [ ] API: the exact envelope, including the empty list.

## Shape

```php
test('a refusal has a stable code', function (): void {
    $book = Book::factory()->borrowed()->create();

    $this->postJson(route('api.library.books.loan.store', $book), ['borrower' => 'Sara'])->assertUnprocessable()
        ->assertExactJson(['success' => false, 'error' => 'not_available', 'message' => __('library.refused.not_available')]);

    $this->assertDatabaseCount('loans', 0);
});
```

- The name is a sentence about behavior.
- Three blocks with a blank line between them: prepare, act, check.
- `assertExactJson` for envelopes, `assertJsonPath` for single values. `assertJsonPath` is strict: `1` is not `'1'`.
- Check the database as well as the status. A refused web write is also a redirect.
- Similar cases go in one `->with([...])` with named rows.
- `refresh()` the model before reading what the request changed.

## Factories

```php
#[UseModel(Book::class)]
class BookFactory extends Factory
{
    public function borrowed(): static
    {
        return $this->state(['status' => BookStatus::Borrowed]);
    }
}
```

Give the organization explicitly, because a factory can run with no signed-in user.

If tests run on a database that already holds data, use `DatabaseTransactions`, touch only rows the test created, and never pick a row with `max('id')` or `first()`.

## Comparing an API before and after

1. Call each endpoint before the change, with a fixed user, and save the status and body.
2. Repeat after the change with the same data.
3. Sort the keys, and compare. Every remaining difference is either a bug or a change the user must approve.
