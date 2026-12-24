# Spacing and layout

`stubs/core/pint.json` applies most of this. Run it on changed files only:

```bash
vendor/bin/pint --dirty
```

Do not format a whole old project inside another change. If the project has its own `pint.json`, use that one.

## Applied by Pint

| Rule | Example |
|---|---|
| Arrows aligned in a multi-line array or `match` | `'id'    => 1,` above `'title' => 'x',` |
| No space after a cast | `(int)$id` |
| No space after `!` | `!$book->isMine()` |
| Spaces around `.` | `'max:' . Book::TITLE_MAX` |
| Blank line before `return`, `throw` and `try` | not when it is the first line of the block |
| One blank line between methods | |
| Imports sorted, unused ones removed | |
| Trailing comma in a multi-line array | |

## Done by hand

**Group by thought.** One blank line between guard, action and answer. Lines that belong together stay together.

```php
$book->update($request->validated());

return to_route('library.books.index')->with('success', __('library.updated'));
```

**One line when it reads in one breath.** Break a chain when it has several steps, one call per line:

```php
return Book::listing()
    ->search($request->query('q'))
    ->with(['shelf', 'loans.member'])
    ->paginate(15)
    ->toResourceCollection(BookResource::class);
```

**`match (true)` for a list of cases**, with the arrows aligned and `default` last.

**Arrow functions for one expression**, with a typed parameter: `fn (Book $book) => $book->title`.

**Names carry the meaning:**

| Kind | Form | Example |
|---|---|---|
| Question | `is`, `has`, `can`, `needs`, `awaits` | `isLocked()`, `needsApproval()` |
| Action | verb | `lock()`, `takeBack()` |
| Reason or `null` | `...Reason` | `deleteBlockedReason()` |
| Collection | plural noun | `recipients()` |
| Private step | what it does | `lockRow()` |

Remove a variable that is used once, unless its name explains something. Write abbreviations out.

**Comments.** If a comment says what the code does, rename the code. If it says why, and the reason is surprising, put it in the commit message or the pull request. Keep comments that a tool reads, and licence headers.
