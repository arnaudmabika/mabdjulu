# MabDJULU 1.3

MabDJULU is a lightweight generic PHP MVC framework (**PHP 8.2–8.6**):
segment-based routing, middleware (security headers, CSRF, throttling,
authentication), forms and typed validation, a multi-dialect Query Builder,
sessions, cache, logs, migrations, the `mabika` CLI, PSR-7/11/15/17 bridges,
FrankenPHP worker mode and external Composer modules (kit v2: Bootstrap 5,
HTMX, CSS, FR/EN dictionaries). See [docs/en/MODULES.md](docs/en/MODULES.md).

## Requirements

- PHP **8.2 to 8.6** with `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `intl`
- Composer

## Quick start

```bash
composer create-project mabika/mabdjulu mon-blog
cd mon-blog
php mabika serve            # http://127.0.0.1:8000 (or composer serve)
```

Or by cloning the GitHub repository directly:

```bash
git clone https://github.com/arnaudmabika/mabdjulu.git mon-blog
cd mon-blog
composer install
php mabika init             # generates .env with secrets and runs core migrations
php mabika serve            # http://127.0.0.1:8000 (or composer serve)
```

Or in an existing repository:

```bash
composer install
php mabika init             # generates .env with secrets and runs core migrations
php mabika status           # core and application migration status
php mabika serve            # http://127.0.0.1:8000 (or composer serve)
```

## Module integration

Modules are Composer packages of type `mabdjulu-module` (Bootstrap 5, HTMX,
CSS, FR/EN dictionaries). Example with the Utilisateurs module:

```bash
composer require mabdjulu/mabjulu-utilisateurs
php mabika module:list
php mabika module:check
php mabika module:install utilisateurs
php mabika module:migrate utilisateurs
```

Installed modules are discovered automatically; `app/Modules.php` declares local
development modules (`chemins`) or hides one (`desactiver`). See
[docs/en/MODULES.md](docs/en/MODULES.md) and the French
[guide des modules](../docs/MODULES.md).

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
- `App\Extras\EventDispatcher` — application events (`on`, `off`, `dispatch`);
  core events `auth.login`, `auth.login.failed`, `http.error`.
- `MabDJULU\ModuleKit\Registre` and `Module` — external module discovery and
  manifest validation (kit v2).

## Migrations

The CORE ships only the minimal `users` schema. Application migrations live in
`app/Database/Migrations/`.

The dialect comes from `.env`: `DB_SGBD` (`mysql|mariadb`, `pgsql`, …) with a
non-empty `DB_NAME` → migrations of the chosen DBMS; otherwise SQLite
(default). Each dialect has its dedicated subfolder, and SQLite migrations are
the default set proposed to every other DBMS:

- `app/Database/Migrations/<Folder>/`: `MariaDB/`, `PostgreSQL/`, `SQLite/`…
  used when it exists for the chosen DBMS;
- otherwise the SQLite migrations: `app/Database/Migrations/SQLite/` when it
exists, else the legacy flat folder (`app/Database/Migrations/`);
- `app/Perso/Database/Migrations/data/`: CORE SQLite migrations, proposed by
default (overridden by `data/MariaDB/`, `data/PostgreSQL/`, … when present).

```bash
php mabika create migration:CreateTable
php mabika migrate              # active dialect: core + application
php mabika app                  # application only
php mabika rollback
php mabika module:migrate [name]
php tools/generer-migrations.php   # active dialect migrations from an existing database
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
  Modules.php         module configuration (chemins, desactiver)
  Database/Migrations/  application migrations (empty by default)
modules/              local development modules (optional)
packages/module-kit/  module kit v2 source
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
- [Modules and integration](docs/en/MODULES.md)
- [FrankenPHP worker mode](docs/en/WORKER.md)
- [Migration guide to 1.0](docs/en/MIGRATION.md)
- [Security policy](docs/en/SECURITY.md)
- [Changelog](CHANGELOG.md)
- [Documentation française](../README.md)
