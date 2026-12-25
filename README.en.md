# MabDJULU 1.3

MabDJULU is a lightweight generic PHP MVC framework (**PHP 8.2–8.6**):
segment-based routing, middleware (security headers, CSRF, throttling,
authentication), forms and typed validation, a multi-dialect Query Builder,
sessions, cache, logs, migrations, the `mabika` CLI, PSR-7/11/15/17 bridges and
FrankenPHP worker mode.

## Requirements

- PHP **8.2 to 8.6** with `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `intl`
- Composer

## Quick start

```bash
composer install
cp .env.example .env        # if the template is present
php mabika init             # application folders, no business tables
php mabika status           # core and application migration status
php mabika migrate          # apply core migrations
composer serve              # http://127.0.0.1:8000
```

## Checks

```bash
composer lint           # PHP syntax of every project file
composer analyse        # PHPStan level 8 on app/, no baseline
composer test           # PHPUnit
composer check          # lint + analyse + tests
```

Static analysis covers all of `app/` at level 8, targets PHP 8.2 and uses
**no baseline**: zero errors is required. Any new error fails CI.

## PSR interoperability

Runtime dependencies: `nyholm/psr7`, `psr/http-message`, `psr/http-factory`,
`psr/container`, `psr/http-server-handler`, `psr/http-server-middleware`.

- `App\Extras\Http\Psr\PontPsr7` — `RequetePerso` ↔ PSR-7 request.
- `App\Extras\Http\Psr\PontReponsePsr7` — `ReponsePerso` ↔ PSR-7 response.
- `App\Extras\Http\Psr\ConteneurPsr11` — PSR-11 adapter over `Conteneur`.
- `App\Extras\Http\Psr\PontMiddlewarePsr15` — MabDJULU middleware → PSR-15.
- `App\Extras\Http\Psr\PontGestionnairePsr15` — HTTP callable → PSR-15 handler.
- PSR-17: `Nyholm\Psr7\Factory\Psr17Factory` implements all six factory
  interfaces.

See [PSR integration](docs/en/PSR.md).

## FrankenPHP worker mode

`public/worker.php` handles requests in worker mode and resets request state
(session, execution context, container, counters, output buffers) after every
request.

```bash
composer worker
# same as:
frankenphp php-server --root public --worker public/worker.php
```

See [Worker mode](docs/en/WORKER.md) and the French [Mode worker](../docs/WORKER.md).

## Framework components

- `App\AppConfigurations` — roles, session preferences, pagination, currency,
  CSRF, user provider.
- `App\AppLanguage` — French/English dictionary (`laLang()`).
- `App\Extras\Auth\AuthService` — provider-neutral authentication through
  `UserProviderInterface` (implemented by `UsersModels`).
- `App\Extras\Services\ValidationResult` and `FormValidationPerso::valider()` —
  typed validation.
- `App\Extras\Database\*` — MySQL/SQLite/PostgreSQL grammars, identifier
  validation, prepared-statement cache.
- `App\Extras\Config\RuntimeContext` — database path resolution (setter,
  environment variables, transition session, fallback).
- `App\Extras\Services\Conteneur` — minimal service container with interface
  bindings (`TranslatorInterface`, `CacheInterface`, `AuthInterface`,
  `RateLimiterInterface`) and PSR-11 adapter.
- `App\Perso\Http\ReponsePerso` — buffered responses (`preparerHtml`,
  `preparerJson`, `preparerTexte`, `envoyer`).
- `App\Perso\FakerPerso` — dependency-free fake data generator
  (`new FakerPerso('fr_FR', 42)`, `$this->faker` in seeders).
- `App\Perso\ContexteExecution` — per-request HTTP context, reset by the worker.

## Migrations

The CORE ships only the minimal `users` schema. Application migrations live in
`app/Database/Migrations/`. A sample business schema is provided outside the
framework in `examples/application-metier/Migrations/`.

```bash
php mabika make:migration create_table
php mabika migrate
php mabika rollback
```

## Project layout

```
app/
  Controllers/        BaseControllers, Login
  Models/             BaseModels, UsersModels
  Views/              views and fragments (including includes/pagination.php)
  Perso/              framework core
  Extras/             optional cross-cutting components (including Http/Psr)
  AppConfigurations.php
  AppLanguage.php
  Database/Migrations/  application migrations (empty by default)
examples/application-metier/  sample business migrations
public/               entry points (index.php, worker.php) and assets
tests/                PHPUnit suite
docs/                 French documentation
docs/en/              English documentation
```

## Documentation

- [Getting started](docs/en/GETTING_STARTED.md)
- [Architecture and request lifecycle](docs/en/ARCHITECTURE.md)
- [Architecture decisions (ADR)](docs/en/ADR.md)
- [PSR integration](docs/en/PSR.md)
- [FrankenPHP worker mode](docs/en/WORKER.md)
- [Migration guide to 1.0](docs/en/MIGRATION.md)
- [Security policy](docs/en/SECURITY.md)
- [Changelog](CHANGELOG.md)
- [Documentation française](../README.md)
