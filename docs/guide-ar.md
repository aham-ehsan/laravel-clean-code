# دليل تنظيف كود Laravel

الهدف: أي مطوّر يعرف Laravel يفتح أي ملف ويفهمه مباشرة، بدون ما يتعلّم شيء خاص بالمشروع.

الأمثلة من موديول «مكتبة» الموجود كامل في [stubs/example](../skills/laravel-clean-code/stubs/example).

## 1. وين ينحط كل شيء

| الشيء | مكانه |
|---|---|
| استعلام | `#[Scope]` في الموديل |
| فحص المدخلات | `FormRequest` |
| «هل ينفع نسوي كذا؟» | دالة في الموديل، وترمي `ActionRefused` |
| رقم المنشأة والمستخدم | الموديل يعبّيها ويفلتر بها، مو الكنترولر |
| قائمة قيم ثابتة (حالة، نوع) | enum في `app/Enums` |
| شكل الـJSON | `ApiResource` |
| تحويل الخطأ إلى JSON | `ApiExceptionRenderer` |
| تحويل يتكرر على أكثر من عمود | cast في `app/Casts` يطبّق `CastsAttributes` |
| رد فعل على حدث من Laravel (مثل تسجيل الدخول) | listener في `app/Listeners` |
| الجمل | ملفات `lang` |

الكنترولر يستقبل، وينادي الموديل، ويرد. ما فيه استعلام ولا حساب ولا `try/catch` ولا `new Model()`.

## 2. الكنترولر

**قبل:**

```php
public function lend(Request $request, $id)
{
    try {
        $book = Book::where('organization_id', auth()->user()->organization_id)->where('id', $id)->first();
        if (!$book) {
            return response()->json(['success' => false, 'error' => 'not_found'], 404);
        }
        if ($book->status != 1) {
            return response()->json(['success' => false, 'error' => 'not_available'], 422);
        }
        $loan = new Loan();
        $loan->book_id = $book->id;
        $loan->borrower = $request->borrower;
        $loan->save();
        $book->status = 2;
        $book->save();

        return response()->json(['success' => true, 'data' => ['id' => $book->id]]);
    } catch (Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
    }
}
```

**بعد:**

```php
public function store(LendBookRequest $request, Book $book): JsonResource
{
    $book->lendTo($request->validated('borrower'));

    return $book->toResource();
}
```

كل دالة ثلاث قطع بينها سطر فاضي: **الصلاحية، ثم التنفيذ، ثم الرد**.

```php
public function destroy(Book $book): RedirectResponse
{
    abort_unless($book->isMine(), 403, __('library.refused.not_yours'));

    $book->delete();

    return to_route('library.books.index')->with('success', __('library.deleted'));
}
```

أي إجراء خارج السبعة المعروفة (`index` و`create` و`store` و`show` و`edit` و`update` و`destroy`) له كنترولر باسمه. مثلاً `TaskLockController` فيه `store` للقفل و`destroy` لفك القفل.

### الـmiddleware والصلاحيات

ينكتبون في ملف المسارات أو فوق الكنترولر. اختر مكان واحد لكل موديول، عشان يبان وش يحمي الصفحة.

```php
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Routing\Attributes\Controllers\Middleware;

#[Middleware('auth')]
#[Middleware('log', only: ['index'])]
class CommentController extends Controller
{
    #[Authorize('delete', 'comment')]
    public function destroy(Comment $comment): RedirectResponse
}
```

| الشكل | متى |
|---|---|
| `Route::middleware('auth')->group(...)` | الموديول كله يحتاجه |
| `#[Middleware]` فوق الكلاس أو الدالة | الكنترولر يحتاجه دايماً |
| `#[WithoutMiddleware]` | دالة وحدة مستثناة |
| `#[Authorize]` | صلاحية من policy أو gate |
| `static function middleware()` | القائمة تنبني بالكود، ولازم `implements HasMiddleware` |

وعدة موارد API في سطر واحد: `Route::apiResources(['photos' => PhotoController::class, 'posts' => PostController::class]);`

التفاصيل: [controllers.md](../skills/laravel-clean-code/references/controllers.md)، والهيدرات والـstream في [responses.md](../skills/laravel-clean-code/references/responses.md)

## 3. الموديل

الاستعلام يُقرأ كجملة:

```php
Book::listing()->search($term)->paginate(15)
```

الإجراء اللي يغيّر أكثر من صف يكون داخل transaction، ويقفل الصف قبل ما يفحص حالته. بدون القفل، طلبان في نفس اللحظة ممكن يعدّون الفحص مع بعض.

```php
public function takeBack(): void
{
    DB::transaction(function (): void {
        $this->lockRow();
        $this->refuseIf($this->isBorrowed() ? null : __('library.refused.not_borrowed'), 'not_borrowed');

        $this->loans()->whereNull('returned_at')->update(['returned_at' => now()]);
        $this->moveTo(BookStatus::Available);
    });
}
```

والإضافة العادية تبقى عادية: `Book::create($request->validated())`، وما تحتاج دالة حولها.

وإذا الابن يقرأ من أبوه داخل لوب (`$loan->book`)، أضف `chaperone()` على العلاقة. يوصل لكل ابن الأب المحمّل أصلاً، بدون استعلام لكل صف:

```php
public function loans(): HasMany
{
    return $this->hasMany(Loan::class)->chaperone();
}
```

ولاستعلام واحد بس: `Book::with(['loans' => fn ($loans) => $loans->chaperone()])->get()`.

وإذا الأب ممكن يكون غير موجود، `withDefault()` ترجّع موديل فاضي بدل `null`، فالصفحة تطبع `{{ $book->owner->name }}` بدون فحص:

```php
return $this->belongsTo(User::class, 'created_by')->withDefault();
```

انتبه: بعدها `if ($book->owner)` دايماً صحيح، فافحص بـ`$book->owner->exists`.

### استعلامات أسرع

| الصفحة تعرض | اكتب | بدل |
|---|---|---|
| اسم من جدول ثاني | `with('owner')` | `$book->owner->name` في لوب بدونها |
| عدد الأبناء | `withCount('loans')` | `$book->loans->count()` |
| مجموع أو آخر تاريخ | `withSum` و`withMax` | تحميل الأبناء وجمعهم |
| آخر ابن | علاقة فيها `latestOfMany()` | تحميل الكل و`first()` |
| الأب من داخل الابن | `chaperone()` | `with('loans.book')` |

صفحة فيها 25 صف: عمود «اكتب» استعلام أو اثنين، وأغلب عمود «بدل» حوالي 26.

التفاصيل: [queries.md](../skills/laravel-clean-code/references/queries.md)

### tap وأخواتها

`tap` تسوي شي بالقيمة وترجّع نفس القيمة. مثلاً `update()` ترجّع `true`، ومع `tap` يرجع لك الكتاب نفسه:

```php
return tap($book)->update($request->validated())->toResource();
```

| الحاجة | اكتب |
|---|---|
| تغيّر القيمة وترجّع الناتج | `with($value, $closure)` |
| تغيّرها إذا كانت موجودة بس | `transform($value, $closure, $default)` |
| تحسب مرة وحدة في الطلب | `once(fn () => ...)` |
| فشلها ما يوقف الشغل | `rescue($closure, $default)` |
| نفس الفلتر على أكثر من موديل | `->tap(new CreatedBetween($from, $to))` |

التفاصيل: [helpers.md](../skills/laravel-clean-code/references/helpers.md)

إذا صار الموديل يغطي أكثر من موضوع، قسّمه إلى traits في `Concerns/`، لكل موضوع واحد.

## 4. ApiResource

| الرد | الكتابة |
|---|---|
| سجل واحد | `return $book->toResource();` |
| قائمة | `return $books->toResourceCollection(BookResource::class);` |
| بدون سجل | `return response()->api();` |
| رفض | `return response()->apiError('not_available', $message);` |

```json
{"success": true, "data": [], "pagination": {"page": 1, "per_page": 15, "total": 0, "total_pages": 0}}
```

- `ApiResource` يضيف `success` لحاله، والقائمة المقسّمة صفحات تأخذ `pagination` مختصر.
- **اكتب اسم الـResource دايماً في القوائم.** القائمة الفاضية بدون اسم تطلع بلا `success`.
- السجل اللي انضاف الآن يرد 201. إذا التطبيق ينتظر 200 استخدم `$book->fresh()->toResource()`.

### response()->api()

ميثودان يضيفهما `ApiResponseServiceProvider` على `response()`، وهما المكان الوحيد اللي ينكتب فيه الغلاف بيدك.

| الكتابة | الرد |
|---|---|
| `response()->api()` | `{"success": true}` |
| `response()->api(['count' => 3])` | `{"success": true, "data": {"count": 3}}` |
| `response()->api($data, ['message' => $text], 202)` | `message` بجانب `data`، والحالة 202 |
| `response()->apiError('step_changed', status: 409)` | `{"success": false, "error": "step_changed"}` |
| `response()->apiError('busy', $text, 429, ['minutes' => 5])` | `minutes` بجانب `error` |

### الموديل لما يتحول إلى JSON

- لا ترجّع الموديل نفسه من الـAPI (`return $user;`)، لأنه يطلّع كل الأعمدة. استخدم `toResource()`.
- أي عمود سري مثل كلمة المرور والـtoken ينحط في `#[Hidden([...])]` فوق الموديل، كحماية أخيرة.
- التاريخ يطلع بتوقيت UTC، فيوم 10 ممكن يطلع يوم 9. اكتب `'due_on' => 'date:Y-m-d'` في `casts()`، أو `toDateString()` في الـResource.

التفاصيل: [serialization.md](../skills/laravel-clean-code/references/serialization.md)

## 5. أخطاء الـAPI

```json
{"success": false, "error": "not_available", "message": "الكتاب غير متاح للإعارة."}
```

`error` رمز ثابت يقراه التطبيق، و`message` جملة يقراها المستخدم.

| الحالة | من وين يطلع الخطأ | الرد |
|---|---|---|
| رفض من منطق العمل | الموديل يرمي `ActionRefused` | 422 برمزه |
| مدخلات غير صحيحة | `FormRequest` | 422 `validation_failed` ومعه `field` و`errors` |
| ما سجّل دخول | الـmiddleware | 401 `unauthorized` |
| ما له صلاحية | `abort_unless(..., 403, $message)` | 403 `forbidden` |
| سجل غير موجود | route model binding | 404 `not_found` |
| خطأ غير متوقع | أي مكان | 500 `internal_error` |

مجلد `app/Exceptions` فيه ثلاثة:

| الكلاس | معناه | ينكتب في اللوق |
|---|---|---|
| `ActionRefused` | القواعد ترفض الإجراء | لا |
| `ActionFailed` | حاولنا وشيء تعطّل، والسبب محفوظ معه | نعم |
| `ApiExceptionRenderer` | يحوّل أي خطأ ثاني إلى نفس شكل الرد | حسب Laravel |

الأول والثاني كل واحد يبني رده بنفسه. مثال على الثاني، إذا تعطّل نظام خارجي:

```php
try {
    $gateway->send($message);
} catch (ConnectionException $e) {
    throw new ActionFailed(__('messages.not_sent'), $e, 'delivery_failed', 502);
}
```

وإذا كثرت رموز الرفض في موديول، سوّ له كلاس يورث `ActionRefused`، ولكل حالة دالة باسمها: `throw LoanRefused::notAvailable();`

لا ترجّع `$e->getMessage()` لخطأ غير معروف، لأنه ممكن يكشف SQL أو مسارات السيرفر. التفاصيل تنكتب في اللوق، والمستخدم تطلع له جملة عامة.

ونفس `ActionRefused` في صفحة ويب يرجّع المستخدم للنموذج ببياناته مع رسالة `warning`، بشرط إن قالب الموقع يعرضها.

### Casts وListeners

الـcast يحوّل القيمة وقت الحفظ أو القراءة، فما يتكرر التحويل في كل كنترولر:

```php
protected function casts(): array
{
    return [
        'borrower'    => SquishedText::class,
        'returned_at' => 'datetime',
    ];
}
```

والـlistener كلاس فيه `handle()` واحدة، ونوع الحدث هو اللي يربطه:

```php
class StartOrganizationSession
{
    public function handle(Login $event): void
    {
        session(['organization_id' => $event->user->organization_id]);
    }
}
```

- إجراء له نتيجة مباشرة وحدة: نادِ الدالة من الموديل، وما تحتاج حدث ولا listener.
- طلب الـAPI اللي يجي بـtoken ما يطلق حدث `Login` وما له جلسة، فلا تعتمد فيه على شيء حطّه الـlistener.

التفاصيل: [casts-and-listeners.md](../skills/laravel-clean-code/references/casts-and-listeners.md)

### Container وProviders وCache

- **Container:** اكتب نوع الكلاس في الدالة ويوصلك جاهز. الربط بـ`bind` أو `#[Bind]` نحتاجه للـinterface بس.
- **Provider:** في `register()` الربط فقط، وفي `boot()` الباقي مثل `Route::pattern` والماكرو والـgates.
- **Cache:** نخزّن مصفوفات وأرقام، ومعها مدة. ورقم المنشأة جزء من المفتاح.

| الكتابة | الناتج |
|---|---|
| `cache('key')` | القيمة أو `null` |
| `cache('key', 'default')` | القيمة أو الافتراضي، وما ينحفظ |
| `cache(['key' => $value], 600)` | يحفظ 600 ثانية |
| `cache()->remember('key', 600, fn () => ...)` | يقرأ، وإذا ما لقى يحسب ويحفظ |

التفاصيل: [container-and-providers.md](../skills/laravel-clean-code/references/container-and-providers.md) و[cache.md](../skills/laravel-clean-code/references/cache.md)

## 6. المسافات والترتيب

ملف [pint.json](../skills/laravel-clean-code/stubs/core/pint.json) يضبط أغلبها:

| القاعدة | مثال |
|---|---|
| محاذاة الأسهم في المصفوفات و`match` | `'id'    => 1,` فوق `'title' => 'x',` |
| بلا مسافة بعد التحويل | `(int)$id` |
| بلا مسافة بعد `!` | `!$book->isMine()` |
| مسافة حول النقطة | `'max:' . Book::TITLE_MAX` |
| سطر فاضي قبل `return` | إلا إذا كان أول سطر |
| ترتيب `use` وحذف غير المستخدم | |

والباقي عليك: الأسماء تشرح الكود بدل التعليقات. السؤال يبدأ بـ`is` أو `has`، والإجراء فعل مثل `lock()`، وسبب المنع ينتهي بـ`Reason`.

## 7. الصفحات والنماذج

الصفحة تعرض بس. كل قيمة تجهز قبلها، والنص اللي كتبه المستخدم يُطبع بـ`{{ }}` دايماً.

التحقق بدون تحديث الصفحة يمشي بنفس قواعد الـ`FormRequest`، عن طريق Precognition الموجود في Laravel:

```php
Route::resource('books', BookController::class)
    ->middlewareFor(['store', 'update'], HandlePrecognitiveRequests::class);
```

أضف `data-live` على النموذج، ومكان للخطأ تحت كل حقل: `<p data-error="title"></p>`. الملف [live-form.js](../skills/laravel-clean-code/stubs/core/public/js/live-form.js) يفحص أول. إذا كل شيء سليم يرسل النموذج إرسال عادي، وتبقى رسالة النجاح والتحويل كما هي.

التفاصيل: [pages.md](../skills/laravel-clean-code/references/pages.md)

## 8. المرفقات والتقارير والإشعارات

| الشيء | الطريقة |
|---|---|
| مرفق | قرص خاص واسم مولّد، ويفتح من كنترولر بعد فحص الصلاحية |
| نوع الملف | الصور وPDF تفتح في المتصفح، والباقي ينزل تنزيل |
| تقرير | الفلاتر في الـRequest، والاستعلام scope، والمجاميع في collection |
| تصدير | نفس الـRequest ونفس الـscope، فما تختلف الأرقام عن الصفحة |
| خلية تبدأ بـ`=` | تنحط قبلها علامة `'`، عشان Excel ما يشغّلها كمعادلة |
| إشعار | يرسله الموديل بعد الـcommit، ولو فشل ما يلغي الحفظ |
| نص الإشعار | نحفظ مفتاح الترجمة، فيطلع لكل قارئ بلغته |

التفاصيل: [files-reports-notifications.md](../skills/laravel-clean-code/references/files-reports-notifications.md)

## 9. ترتيب الشغل

1. شغّل الاختبارات. إذا ما فيه، اكتبها أول على الكود الحالي.
2. موديول واحد كل مرة: المسارات، ثم الكنترولر، ثم الـRequest، ثم الموديل، ثم الـResource، ثم الجمل.
3. احذف الميت بعد ما تبحث عنه في المشروع كله، ومعه القوالب والـJavaScript.
4. شغّل Pint على ملفاتك فقط: `vendor/bin/pint --dirty`.
5. شغّل الاختبارات، وقارن الـJSON قبل وبعد.
6. أي خطأ تلقاه أثناء التنظيف يكون له commit لوحده.

## 10. فخاخ

| الفخ | الحل |
|---|---|
| تحويل عمود إلى enum وفيه قيمة غريبة يطيّح الصفحة | شوف القيم الموجودة أول بـ`select distinct` |
| `unique` و`exists` ما يعرفون فلتر المنشأة | أضف شرط المنشأة بيدك |
| `collect($ids)->map(intval(...))` يخرّب الأرقام | اكتب `fn ($id) => (int)$id` |
| الـjob ما فيه مستخدم، ففلتر المنشأة ما يلقى شيء | استخدم `withoutGlobalScope('organization')` وحدّد المنشأة |
| `Book::where(...)->delete()` ما يمر على فحص المنع | احذف السجل نفسه: `$book->delete()` |
| حذف الأب في القاعدة يحذف صفوف المرفقات ويترك الملفات على القرص | احذف المرفقات من الموديل أول |
| مرفق يفتح تحت أي سجل | أضف `->scoped()` على المسار |
| `static function middleware()` بدون `implements HasMiddleware` | تنهمل بدون أي خطأ والصفحة تبقى مفتوحة، فأضف الـinterface |
| `with('loans:id,borrower')` ترجّع قائمة فاضية بدون خطأ | أضف المفتاح: `loans:id,book_id,borrower` |
| `select()` بعد `withCount()` تشيل العدد | اكتب `select()` أول |
| `setHidden()` تستبدل القائمة، فتطلع الأعمدة السرية اللي في `#[Hidden]` | استخدم `makeHidden()` |
| موديل محفوظ في الـcache يرجع مكسور | احفظ مصفوفة: `->toArray()` |
| خطأ في نص الـstream يطلع بعد 200 | افحص الصلاحية والمدخلات قبل ما ترجّع الـstream |
| الـlistener يشتغل مرتين | Laravel يسجّل `app/Listeners` لحاله، فلا تضيف `Event::listen()` لنفس الكلاس |
| `Book::where(...)->update()` ما يمر على الـcast | عدّل السجل نفسه: `$book->update()` |
| تقسيم مبلغ بالتقريب ما يساوي المجموع | حط الفرق في آخر دفعة |

## 11. قبل ما ترفع

فحوص الأمان بالتفصيل: [security.md](../skills/laravel-clean-code/references/security.md)

- [ ] الكنترولر بلا استعلام وبلا `try/catch`.
- [ ] ما يوصل للموديل إلا `validated()`.
- [ ] كل رفض له رسالة بكل لغات المشروع.
- [ ] سجل منشأة ثانية يرد 404، ومن ما له صلاحية يرد 403.
- [ ] ما بقي كود أو مسار أو ترجمة ميتة.
- [ ] الـJSON انقارن قبل وبعد.
- [ ] Pint نظيف والاختبارات ناجحة.
