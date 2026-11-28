# Repository Guidelines

## Project Structure & Module Organization

Webman migration of RuoYi-Vue 3.9.2.

- `app/controller/{system,common,monitor}`: HTTP controllers grouped by module.
- `app/service/{system,common,monitor}`: business rules, transactions, permissions, and data scopes.
- `app/repository/{system,monitor}`: model-based persistence queries.
- `app/entity/{system,monitor}`: API/domain output objects.
- `app/model/{system,monitor,common}`: Eloquent models and `BaseModel`.
- `app/dto`: request input objects; `app/annotation`: attributes such as `RequiresPermission`.
- `routes.php`: the single source of explicit HTTP routes. `config/route.php` only loads it.
- `config`, `public`, `runtime`, `support`: runtime configuration, public assets/uploads, generated state, and framework support.

## Build, Test, and Development Commands

```powershell
composer install
composer cs:check
composer cs:fix
php webman route:list
php windows.php       # Windows development
php start.php start   # Linux
```

Use `php -l <file>` for changed PHP files. There is currently no PHPUnit configuration or automated test suite; do not claim `composer test` exists.

## Coding Style & Naming Conventions

Follow `.editorconfig` and PHP CS Fixer: UTF-8, LF, four-space PHP indentation, PSR-12, alphabetical imports, and short arrays. Namespaces must mirror module directories. Use `PascalCase` classes, `camelCase` methods, and descriptive constants in `TableName`.

Keep the `controller -> service -> repository -> model` flow. Query through models, never `Db::table`. Document array parameters/results with PHPDoc. Keep controllers free of route annotations; declare permissions with `#[RequiresPermission('module:resource:action')]` and enforce them in middleware.

## Testing Guidelines

For every change, run PHP syntax checks, `composer cs:check`, and `php webman route:list`. Verify success, validation, unauthorized, and forbidden paths. Use a disposable database; cover transactions and data scopes. If PHPUnit is introduced, place `*Test.php` files under `tests/` and obtain approval before adding dependencies.

## Commit & Pull Request Guidelines

Git history uses short Chinese summaries. Keep commits focused with a concise Chinese subject, optionally adding a module scope. Do not mix large formatting-only changes with behavioral changes.

Pull requests should describe affected modules, routes, configuration/schema changes, verification commands, and remaining limitations. Link issues and include request/response examples for API changes.

## Security & Configuration

Copy `.env.example` to `.env`; never commit `.env`. Set a strong `JWT_SECRET`, restrict `CORS_ALLOWED_ORIGINS`, and confirm database, Redis, and upload settings. PHP must load the `redis` extension. Login sidecars, captcha codes, login-attempt counters, application caches, Webman sessions, and the default `support\Cache` store use Redis. `public/uploads` is public; keep private files elsewhere.

Consult `README.md` and `todo.md` before starting work. Excel import/export, cache/server monitoring, code generation, and Quartz are explicitly outside the current migration scope.
