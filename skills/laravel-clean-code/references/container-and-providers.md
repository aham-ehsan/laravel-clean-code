# Container and service providers

Docs: https://laravel.com/docs/13.x/container and https://laravel.com/docs/13.x/providers

## Type-hint first

Laravel builds controllers, requests, middleware, listeners and jobs through the container. A concrete class in a constructor or action arrives ready, with its own dependencies, and needs no registration.

```php
public function store(MessageRequest $request, SmsGateway $sms): RedirectResponse
```

Bind only when Laravel cannot guess:

| Situation | Do |
|---|---|
| A concrete class whose dependencies are concrete | nothing |
| An interface with an implementation | `#[Bind]` on the interface, or `bind()` |
| A constructor needs a config value | `#[Config]` on the parameter |
| An object is costly to build or must be shared | `#[Singleton]` or `#[Scoped]` |
| Building needs several steps | `singleton()` with a closure in a provider |

A bound class is for something outside the database: a gateway, a client, a file converter. Do not add a service or repository that only forwards to a model, or an interface with one implementation that nobody swaps.

## Binding

```php
$this->app->bind(SmsGateway::class, HttpSmsGateway::class);
$this->app->singleton(HttpSmsGateway::class, fn () => new HttpSmsGateway(config('services.sms.url')));
```

| Method | Attribute | Object |
|---|---|---|
| `bind` | `#[Bind]` on the interface | a new one each time |
| `singleton` | `#[Singleton]` | one for the application |
| `scoped` | `#[Scoped]` | one per request or queued job |
| `instance` | | the object you give |

- `scoped` for anything that remembers the user or the request. In Octane and queue workers a singleton lives on to the next request or job.
- `bindIf`, `singletonIf` and `scopedIf` do nothing when the name is already bound.
- An explicit binding wins over `#[Bind]`.

```php
#[Bind(HttpSmsGateway::class)]
#[Bind(LogSmsGateway::class, environments: ['local', 'testing'])]
#[Singleton]
interface SmsGateway
```

One consumer needs a different implementation: `$this->app->when(AlertController::class)->needs(SmsGateway::class)->give(LogSmsGateway::class)`.

## Attributes on a parameter

```php
public function __construct(
    #[Config('services.sms.url')] private readonly string $url,
    #[Storage('local')] private readonly Filesystem $disk,
) {
}
```

| Attribute | Gives |
|---|---|
| `#[Config('key', 'default')]` | a config value |
| `#[Storage('disk')]`, `#[Cache('store')]`, `#[DB('connection')]`, `#[Log('channel')]` | that driver |
| `#[CurrentUser]` | the signed-in user |
| `#[RouteParameter('book')]` | a value of the route; without a name it uses the variable's name |

- For a guest, `#[CurrentUser] User $user` is a 500. Put `auth` on the route, or write `?User`.
- `#[CurrentUser]` is for showing something about the user. Filling and filtering by user or organization stays in the model.
- In an action a route model arrives by its type. `#[RouteParameter]` is for places without that, such as `rules()` in a request.
- The class must be made by the container. `new SmsClient()` ignores every attribute.

## Providers

```php
class SmsServiceProvider extends ServiceProvider
{
    public $bindings = [SmsGateway::class => HttpSmsGateway::class];

    public function boot(): void
    {
        Event::listen(MessageSent::class, CountMessage::class);
    }
}
```

| Method | Put here |
|---|---|
| `register()` | bindings only; other providers may not be loaded yet |
| `boot()` | macros, gates, route patterns, view composers, listeners outside `app/Listeners` |

- `$bindings` and `$singletons` replace a `register()` full of one-line bindings.
- `boot()` can type-hint what it needs.
- Register the class in `bootstrap/providers.php`. `make:provider` does it for you.
- One `AppServiceProvider` is enough until a subject fills it. Then give that subject its own provider.
- A provider that only binds, and is rarely needed, implements `DeferrableProvider` and lists its names in `provides()`. It then loads on first use. A binding missing from `provides()` is not found, and `boot()` code there would run too late.
- No database query or HTTP call in a provider. It runs on every request and every artisan command.

## Tests

```php
$this->mock(SmsGateway::class)->shouldReceive('send')->once();
$this->swap(SmsGateway::class, new FakeSmsGateway());
```

Swap before the request is sent. Prefer Laravel's own fakes where they exist: `Http::fake()`, `Storage::fake()`, `Notification::fake()`.
