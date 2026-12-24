# laravel-clean-code

أسلوب واحد لتنظيف كود Laravel 13 وكتابته: كنترولر قصير، والمنطق في الموديل، ورد API موحّد، وأخطاء API من مكان واحد، ومسافات متناسقة. ومعه النماذج والمرفقات والتقارير والإشعارات.

يستخدمه **Claude Code** كـ skill، ويقرؤه **أي مطوّر** كدليل عادي.

*English: a Claude Code skill and developer guide for clean, consistent Laravel 13 code. The skill, references and code are in English; start at [SKILL.md](skills/laravel-clean-code/SKILL.md).*

## وش فيه

| المسار | المحتوى | لمن |
|---|---|---|
| [docs/guide-ar.md](docs/guide-ar.md) | الدليل بالعربي، مع قبل وبعد | المطوّر |
| [UPGRADE-OLD-APP.md](UPGRADE-OLD-APP.md) | تعليمات مختصرة لمشروع Laravel قديم: كنترولرات الـAPI ومجلد app. أعط رابطه لـClaude | Claude |
| [SKILL.md](skills/laravel-clean-code/SKILL.md) | القواعد وخطوات العمل | Claude والمطوّر |
| [references/](skills/laravel-clean-code/references) | تفاصيل كل جزء | Claude والمطوّر |
| [stubs/core/](skills/laravel-clean-code/stubs/core) | ملفات جاهزة للنسخ، منها `ApiResource` و`ApiExceptionRenderer` و`ActionFailed` و`SquishedText` (cast) و`StoredFile` و`ExportsCsv` و`live-form.js` و`pint.json` | مشروعك |
| [stubs/example/](skills/laravel-clean-code/stubs/example) | موديول كامل (مكتبة): صفحات وAPI ومرفقات وتقرير وإشعار، باختباراتها | للقراءة |

## التركيب مع Claude Code

انسخ مجلد الـskill إلى أحد المكانين:

| المكان | يشتغل في |
|---|---|
| `~/.claude/skills/` | كل مشاريعك |
| `.claude/skills/` داخل المشروع | المشروع نفسه، ومع كل الفريق إذا انرفع في git |

ماك ولينكس:

```bash
git clone https://github.com/aham-ehsan/laravel-clean-code.git
mkdir -p ~/.claude/skills
cp -r laravel-clean-code/skills/laravel-clean-code ~/.claude/skills/
```

ويندوز (PowerShell):

```powershell
git clone https://github.com/aham-ehsan/laravel-clean-code.git
New-Item -ItemType Directory -Force "$HOME\.claude\skills" | Out-Null
Copy-Item -Recurse -Force laravel-clean-code\skills\laravel-clean-code "$HOME\.claude\skills\"
```

بعدها افتح جلسة جديدة واطلب بكلامك، أو اكتب `/laravel-clean-code`:

- «نظّف كنترولر الطلبات، ولا تغيّر الـJSON»
- «حوّل ردود الـAPI في هذا الموديول إلى ApiResource»
- «راجع هذا الموديل على قواعد laravel-clean-code»
- «أضف مرفقات لهذا الموديول بنفس الأسلوب»

## الاستخدام بدون Claude

1. اقرأ [الدليل بالعربي](docs/guide-ar.md).
2. انسخ محتوى `stubs/core` إلى مشروعك، وتجاوز أي ملف موجود عندك.
3. سجّل الـprovider ومعالج الأخطاء حسب [خطوات التركيب](skills/laravel-clean-code/references/api.md#install).
4. نسّق الملفات اللي عدّلتها فقط: `vendor/bin/pint --dirty`.

## المتطلبات

Laravel 13، وPest للاختبارات. الملفات مجرّبة على Laravel 13.49 وPHP 8.4 وPest 4.

## إذا مشروعك له قواعده

قواعد المشروع تغلب هذا الدليل. وإذا الـAPI يستخدمه تطبيق منشور، فشكل الـJSON الحالي ما يتغيّر إلا باتفاق.
