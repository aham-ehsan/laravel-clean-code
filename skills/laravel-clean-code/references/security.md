# Security checks during a cleanup

Look for these in every file you clean. A finding is its own change: tell the user first, and do not describe an open hole in a public place.

| Check | Right | Wrong |
|---|---|---|
| Whose record is it? | binding with the organization scope, then `abort_unless($book->isMine(), 403)` | `Book::find($request->id)` |
| Child under its parent | `->scoped()` or `Route::scopeBindings()` | a file id accepted under any parent |
| SQL | Eloquent or bindings: `where('code', $code)` | input joined into a string |
| Column or sort order from input | chosen from a fixed list | `orderBy($request->sort)` |
| Output | `{{ $title }}`, `@js($value)` | `{!! $title !!}`, `innerHTML` with user text |
| Writes | POST, PUT or DELETE with CSRF | a GET link that changes data |
| Mass assignment | `validated()` and a short `Fillable` | `$request->all()` |
| Uploads | type list, generated name, private disk | the person's file name in a public folder |
| Errors | a general sentence, details in the log | `$e->getMessage()` in the answer |
| Redirects | a route name | an address taken from the request |
| Passwords | `bcrypt()` or the `hashed` cast | `md5`, plain text |
| Repeated attempts | a rate limit on sign-in and codes | unlimited tries |
| Secrets | `.env` and `config()` | keys in code, tests or commits |

## Easy to miss

- **Lists and exports** need the same filter as the page for one record. A manager's report must hold only that manager's people.
- **Validation is not permission.** `exists:books,id` accepts another organization's id. Add the condition.
- **No model goes out as it is.** Use a resource, and list every secret column in `#[Hidden]`.
- **A hidden button is not protection.** The route must refuse.
- **Text in more than one place:** page, title attribute, script, mail, PDF and spreadsheet. Each has its own escaping.
- **Escaped twice.** If a column stores escaped text, `{{ }}` shows `&amp;`. Find out how it is stored before changing how it is printed.
- **Two requests at once.** Check and change inside one transaction with `lockForUpdate()`.
- **An old session** can keep the permissions of the previous user. Clear cached permissions at sign-in.

Each fix gets a test that fails without it: the other user's record answers 403 or 404, and nothing changes in the database.
