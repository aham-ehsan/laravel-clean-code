# Casts and listeners

## Custom casts

A class in `app/Casts` that implements `CastsAttributes`. Use it when the same conversion serves more than one column or model. `SquishedText` in `stubs/core` is a ready one.

```php
class SquishedText implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return blank($value) ? null : str($value)->squish()->toString();
    }
}
```

```php
protected function casts(): array
{
    return [
        'borrower' => SquishedText::class,
    ];
}
```

| Situation | Choose |
|---|---|
| Fixed set of values | backed enum in `casts()` |
| Date, number, array, encrypted text | a cast Laravel has |
| Same conversion in several places | a class in `app/Casts` |
| One column of one model, or a computed value | `Attribute` accessor |
| Shape of a value in the JSON | the resource |

- `get` runs on reading, `set` on writing. Handle `null` in both.
- `set` may return an array to fill several columns.
- Only writing changes: implement `CastsInboundAttributes`, which has only `set`.
- No query, session or `config()` call inside `get`. It runs every time the attribute is read.
- `Book::where(...)->update([...])` does not run `set`. Update the record itself.
- Validation runs before the cast. If the value must be unique, convert it in `prepareForValidation()` too, or the rule compares a value that is not the stored one.
- Do not store escaped HTML in a new column. Store what the person typed and escape on output with `{{ }}`. If an older column already holds escaped text, one cast that keeps doing it is better than `e()` scattered over controllers, and its pages must not escape a second time.

## Listeners

A class in `app/Listeners` with one `handle()` method, and the event as its type.

```php
class StartOrganizationSession
{
    public function handle(Login $event): void
    {
        session(['organization_id' => $event->user->organization_id]);
    }
}
```

| Situation | Choose |
|---|---|
| React to something Laravel does: `Login`, `Logout`, `PasswordReset` | a listener |
| One module acts, and other modules react without it knowing them | an event and listeners |
| One action has one direct result | a plain call in the model action |
| Fill a column or refuse a change on save | a model event in `booted()` or a trait |

Do not add an event with a single listener in the same module. It hides a method call.

- **Register once.** Laravel finds listeners in `app/Listeners` by the type of `handle()`. Adding `Event::listen()` for the same class runs it twice. Use `Event::listen()` only when discovery is off or the class is elsewhere. Check with `php artisan event:list`.
- **API and session.** `Login` fires when a guard signs a person in. A request that carries a token does not fire it and has no session, so an API must not depend on values that a login listener stored.
- An event fired inside a transaction implements `ShouldDispatchAfterCommit`, so nobody reacts to work that was rolled back.
- A slow listener implements `ShouldQueue`. It then has no session and no signed-in user; put the ids it needs in the event.
- A listener that throws stops the action that fired the event. Wrap work that is not essential in `rescue()`.
- An event carries data in `public readonly` properties, and no logic.

## Testing

```php
auth()->login(User::factory()->create(['organization_id' => 7]));

expect(session('organization_id'))->toBe(7);
```

Test the effect rather than calling `handle()`. `actingAs()` does not fire `Login`; use `auth()->login()`.
