# Files, reports and notifications

## Uploaded files

`StoredFile` in `stubs/core` goes on a model with `path`, `name` and `size` columns.

```php
$book->files()->create(BookFile::stored($request->file('file'), 'books'));

return $file->download();
```

- **Name on disk:** made by `store()`. The person's file name is only a label.
- **Types:** `File::types([...])->max('5mb')` in the FormRequest. The list and the limit are constants on the model, so the page can show them.
- **Disk:** private. The file is served by a controller, so the permission check always runs.
- **Opening:** images and PDF open in the browser; everything else is a download with a neutral type, so an uploaded HTML file never runs on your site.
- **Address:** `Route::resource('books.files', ...)->scoped()`. Without `scoped()`, any file id opens under any book.
- **Deleting:** the row first, then the file after the commit. `$file->delete()` does both; a mass delete does not.
- **Deleting the parent:** a database cascade removes the rows without model events, so the files stay on disk. Delete them through the model first, as `Book::booted()` does in the example.

## Reports

| Part | Place |
|---|---|
| Period and filters, with defaults | the FormRequest: `prepareForValidation()`, `rules()`, `filters()` |
| Query | a scope on the model: `Loan::report($filters)` |
| Totals over the loaded rows | a custom collection: `$loans->summary()` |
| Export rows | the same collection: `$loans->exportRows()` |
| File | `ExportsCsv` in `stubs/core` |

The page and the export use the same request and the same scope, so they never show different numbers.

- `whereHas('book')` applies the organization scope of the parent to a child table that has no organization column.
- The CSV starts with a byte order mark, so Excel reads Arabic correctly.
- A cell that starts with `=`, `+`, `-` or `@` gets a quote in front. Otherwise a spreadsheet runs it as a formula.
- For totals over many rows, let the database count: `selectRaw`, `withSum`, `groupBy`.

## Numbers and schedules

- Split an amount into parts with rounding, and add the remainder to the last part. The parts must add up to the total.
- Add months from the first date each time with `addMonthsNoOverflow`, not from the previous result. January 31 then gives February 28 and March 31.
- A visible number such as `INV-0042` needs a unique index. Two people can ask for the next number at the same moment.

## Notifications

One notification class per event, sent by the model action and not by the controller:

```php
DB::afterCommit(fn () => $this->notifyOwner(new BookLent($this, $borrower)));
```

- After the commit, so nobody hears about something that was rolled back.
- `rescue()` around the send: a mail or push failure is logged, and the saved work stays.
- Never to the person who did the action, and once per person when they have two roles.
- Store the translation key and its values, not the finished sentence. The reader then sees it in their own language.
- The text and link of an event are built in one place, and every channel (bell, mail, phone) uses it.
- A slow channel goes to a queue with `ShouldQueue`, or runs after the response with `defer()`.
