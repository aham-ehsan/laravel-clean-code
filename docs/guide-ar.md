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

`ActionRefused` يبني رده بنفسه، والباقي كله يبنيه `ApiExceptionRenderer`.

لا ترجّع `$e->getMessage()` لخطأ غير معروف، لأنه ممكن يكشف SQL أو مسارات السيرفر. التفاصيل تنكتب في اللوق، والمستخدم تطلع له جملة عامة.

ونفس `ActionRefused` في صفحة ويب يرجّع المستخدم للنموذج ببياناته مع رسالة `warning`، بشرط إن قالب الموقع يعرضها.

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

## 9. نقل شاشة قديمة إلى Laravel

1. اقرأ الشاشة القديمة كاملة: إجراءاتها وقواعدها وصلاحياتها ومين يفتحها.
2. انقل **العرض أول**، والأزرار تفتح النماذج القديمة.
3. بعدها الإضافة والتعديل والحذف، نوعاً نوعاً.
4. حوّل الروابط: القائمة واللوحة والإشعارات. والرابط القديم يحوّل للجديد.
5. احذف القديم في تغيير لوحده، بعد ما تتأكد إن ما يناديه أحد.

الشاشة الجديدة تسوي نفس القديمة أول. أي تحسين له قراره وتغييره. والمالية والرواتب آخر شيء.

التفاصيل: [legacy.md](../skills/laravel-clean-code/references/legacy.md)، وفحوص الأمان: [security.md](../skills/laravel-clean-code/references/security.md)

## 10. ترتيب الشغل

1. شغّل الاختبارات. إذا ما فيه، اكتبها أول على الكود الحالي.
2. موديول واحد كل مرة: المسارات، ثم الكنترولر، ثم الـRequest، ثم الموديل، ثم الـResource، ثم الجمل.
3. احذف الميت بعد ما تبحث عنه في المشروع كله، ومعه القوالب والـJavaScript.
4. شغّل Pint على ملفاتك فقط: `vendor/bin/pint --dirty`.
5. شغّل الاختبارات، وقارن الـJSON قبل وبعد.
6. أي خطأ تلقاه أثناء التنظيف يكون له commit لوحده.

## 11. فخاخ

| الفخ | الحل |
|---|---|
| تحويل عمود إلى enum وفيه قيمة غريبة يطيّح الصفحة | شوف القيم الموجودة أول بـ`select distinct` |
| `unique` و`exists` ما يعرفون فلتر المنشأة | أضف شرط المنشأة بيدك |
| `collect($ids)->map(intval(...))` يخرّب الأرقام | اكتب `fn ($id) => (int)$id` |
| الـjob ما فيه مستخدم، ففلتر المنشأة ما يلقى شيء | استخدم `withoutGlobalScope('organization')` وحدّد المنشأة |
| `Book::where(...)->delete()` ما يمر على فحص المنع | احذف السجل نفسه: `$book->delete()` |
| حذف الأب في القاعدة يحذف صفوف المرفقات ويترك الملفات على القرص | احذف المرفقات من الموديل أول |
| مرفق يفتح تحت أي سجل | أضف `->scoped()` على المسار |
| تقسيم مبلغ بالتقريب ما يساوي المجموع | حط الفرق في آخر دفعة |

## 12. قبل ما ترفع

- [ ] الكنترولر بلا استعلام وبلا `try/catch`.
- [ ] ما يوصل للموديل إلا `validated()`.
- [ ] كل رفض له رسالة بكل لغات المشروع.
- [ ] سجل منشأة ثانية يرد 404، ومن ما له صلاحية يرد 403.
- [ ] ما بقي كود أو مسار أو ترجمة ميتة.
- [ ] الـJSON انقارن قبل وبعد.
- [ ] Pint نظيف والاختبارات ناجحة.
