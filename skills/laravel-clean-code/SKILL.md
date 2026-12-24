---
name: laravel-clean-code
description: Clean up or write Laravel 13 code in one consistent style - slim controllers, rules in the model, FormRequest, ApiResource envelope, one place for API exceptions, uniform spacing. Covers forms, uploads, reports, notifications and security checks too. Use when asked to clean, refactor, tidy, shorten or unify Laravel controllers, models, requests, routes, views or API responses, to convert legacy PHP screens to Laravel, or to review Laravel code for style.
---

# Laravel clean code

The goal: a developer who knows Laravel opens any file and understands it without learning anything special about the project.

## Before you start

1. Read the project's own rules (CLAUDE.md, README, pint.json, a recently merged module). They win over this skill.
2. Look for what the project already has: a base resource, a refusal exception, response macros, an organization scope. Use it. Copy a stub only for a missing piece.
3. If a mobile app or another system reads the API, its JSON is a contract. Keep every key, type and status code unless the user approves the change.

## The rules

| Part | Rule |
|---|---|
| Controller | Receives, calls one model method, answers. No queries, no calculations, no `try/catch`, no `new Model()` |
| Action beyond the seven | Its own controller: `BookLoanController@store`, not `BookController@lend` |
| Model | Holds queries as `#[Scope]`, state as `isX()`, actions as verbs (`lendTo`, `takeBack`) |
| Long model | Split by subject into traits in `Models/<Module>/Concerns` |
| Organization and user ids | Filled and filtered in the model from `auth()`. Never passed by a controller |
| Input | One FormRequest that extends `FormRequest` directly. Only `validated()` reaches the model |
| Fixed list of values | Backed enum in `app/Enums` with `label()`, cast in `casts()` |
| Business refusal | The model throws `ActionRefused`. The controller does not check it |
| Permission | `abort_unless(..., 403, message)` as the first line |
| API success | `$model->toResource()`, a list with `toResourceCollection(X::class)`, no record `response()->api()` |
| API failure | `response()->apiError()` or an exception. `ApiExceptionRenderer` builds the JSON |
| Page | Prints only. Values are ready before it, text a person typed goes through `{{ }}` |
| Uploaded file | Private disk, generated name, served by a controller after the permission check |
| Report | Filters in the request, query in a scope, totals in a collection. The export uses the same three |
| Notification | Sent by the model after the commit. Its failure does not undo the work |
| Text | `__('file.key')`, in every language of the project |
| Helpers | `str()`, `now()`, `today()`, `to_route()`, `collect()`, `bcrypt()` before facades and raw PHP |
| Layers | No service, repository or base class that only forwards a call |
| Comments | None by default. A clear name replaces it; a surprising reason goes in the commit message |

If the project already uses policies or services, follow it instead of removing them.

## Workflow

1. **Pin the behavior.** Run the tests that cover the code. If there are none, write them first against the current code.
2. **Clean one module at a time**, in this order: routes, controller, request, model, output, text. See [references/cleanup.md](references/cleanup.md).
3. **Delete what is dead.** Search the whole project, including views, JavaScript, config and strings, before removing anything.
4. **Format** with Pint and the `pint.json` in the stubs, only on files you changed.
5. **Run the tests again**, and compare the JSON of the API before and after.
6. **Report** what changed in behavior separately from what only moved.

Fixing a bug you find is a separate change. Tell the user; do not hide it inside a cleanup.

## References

Open only what the task needs.

| File | Covers |
|---|---|
| [references/cleanup.md](references/cleanup.md) | order of work, what to look for, before and after, final checklist |
| [references/controllers.md](references/controllers.md) | controllers, routes, form requests |
| [references/models.md](references/models.md) | scopes, actions, traits, organization scope, enums |
| [references/api.md](references/api.md) | ApiResource, response macros, API exceptions, error codes |
| [references/pages.md](references/pages.md) | Blade, tabs, forms checked without a reload, delete pages, styles |
| [references/files-reports-notifications.md](references/files-reports-notifications.md) | uploads, reports, CSV export, amounts split in parts, notifications |
| [references/legacy.md](references/legacy.md) | moving old PHP screens to Laravel, splitting the work, upgrading packages |
| [references/security.md](references/security.md) | what to check in every file you clean |
| [references/formatting.md](references/formatting.md) | spacing, alignment, names, Pint |
| [references/testing.md](references/testing.md) | what to test, with Pest examples |

## Stubs

- `stubs/core`: files to copy into a project that lacks them.
- `stubs/example`: a small library module that applies every rule, with web pages, an API and tests. Read it as the reference shape; do not copy it into a real project.

Installing the core files is described in [references/api.md](references/api.md#install).
