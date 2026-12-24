# Responses, headers and streams

JSON answers of an API are in [api.md](api.md). Uploaded files are in [files-reports-notifications.md](files-reports-notifications.md).

## Which one

| Answer | Write |
|---|---|
| Page | `return view('library.books.index', [...]);` |
| After a web write | `return to_route('library.books.index')->with('success', __('library.saved'));` |
| Record or list as JSON | `$book->toResource()`, `toResourceCollection(X::class)` |
| File on a disk | `return Storage::disk('local')->download($path, $name);` |
| Text or file built in memory | `return response($content)->withHeaders([...]);` |
| Long export, built row by row | `return response()->streamDownload($callback, $name);` |
| Long answer shown while it is made | `return response()->stream($callback);` |

## Headers

```php
return response($content)
    ->withHeaders([
        'Content-Type' => 'text/calendar',
        'X-Header-One' => 'Header Value',
    ]);
```

- One header: `->header('Content-Type', $type)`. Remove one: `->withoutHeader('X-Debug')`.
- `withHeaders()` is on Laravel's responses. Streams and file downloads are Symfony responses and do not have it; give their headers as the argument, or use `$response->headers->set()`.
- A header that every answer of a group needs belongs in a middleware. For caching use `cache.headers:public;max_age=30;etag`.
- Never put raw user input in a header or a file name.

## Streams

The content is sent while it is produced, so a large answer does not fill the memory.

With a generator, Laravel flushes after each part and adds `X-Accel-Buffering: no` by itself. Prefer this form:

```php
return response()->stream(function (): Generator {
    foreach (['developer', 'admin'] as $string) {
        yield $string;
    }
});
```

With `echo`, both are your job:

```php
return response()->stream(function (): void {
    foreach (['developer', 'admin'] as $string) {
        echo $string;
        ob_flush();
        flush();
    }
}, 200, ['X-Accel-Buffering' => 'no']);
```

- `X-Accel-Buffering: no` tells Nginx to pass each part on at once. Without it the person waits for the whole answer.
- `ob_flush()` raises a notice when no output buffer is active. The generator form checks for that.

A download made row by row:

```php
return response()->streamDownload(function () use ($filters): void {
    $output = fopen('php://output', 'w');

    Loan::report($filters)->lazy()->each(fn (Loan $loan) => fputcsv($output, $loan->exportRow()));
}, 'loans.csv', ['Content-Type' => 'text/csv']);
```

- Read rows with `lazy()` or `cursor()`. A stream over `get()` saves nothing.
- For a short file, build it first and return it normally. It is simpler, and an error is still a normal error page.

## When a stream fails midway

The status 200 and the headers have already left. The person gets a cut file or half an answer, and no error page.

- Check permissions, input and the existence of the record **before** returning the stream.
- Fetch what is likely to fail before the first `echo` or `yield`.
- `streamDownload()` wraps the error in `StreamedResponseException`; the original is in `getPrevious()`. `stream()` lets it through as it is.
- For a report that must be complete, make the file in a job, then offer it for download.
- Do not start a stream inside a database transaction; the callback runs after the controller has returned.

## Testing

```php
$this->get('export')->assertOk()->assertDownload('loans.csv')->assertStreamedContent($expected);
```

`assertOk()` alone proves little: the callback has not run yet. Read the content with `assertStreamedContent()` or `streamedContent()`.
