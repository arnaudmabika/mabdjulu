# Getting started

MabDJULU is a deliberately simple PHP MVC framework: segment-based URL routing,
middleware, forms, validation, Query Builder, migrations and a CLI.

## Requirements

- PHP **8.2 to 8.6** with `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `intl`
- Composer

## Install and run

```bash
# Install in a new folder:
composer create-project mabika/mabdjulu mon-blog
cd mon-blog
php mabika serve            # http://127.0.0.1:8000 (or composer serve)

# Or by cloning the GitHub repository directly:
git clone https://github.com/arnaudmabika/mabdjulu.git mon-blog
cd mon-blog
composer install
php mabika init             # generate .env and run core migrations
php mabika serve            # http://127.0.0.1:8000 (or composer serve)

# Or in an existing repository:
composer install
php mabika init             # generate .env and run core migrations
php mabika status           # core and application migration status
php mabika serve            # http://127.0.0.1:8000 (or composer serve)
```

`php mabika serve` runs `php -S 127.0.0.1:8000 -t public public/index.php`.
Another address may be passed as an argument, for example
`php mabika serve 127.0.0.1:8080`.

## Useful commands

| Command | Purpose |
|---|---|
| `composer lint` | PHP syntax check of every project file |
| `composer analyse` | PHPStan level 8 on all `app/`, no baseline |
| `composer test` | PHPUnit suite |
| `composer check` | lint + analyse + tests |
| `composer worker` | start FrankenPHP worker mode (`public/worker.php`) |
| `php mabika init` | generate .env (with secrets) and migrate core |
| `php mabika status` | migration status |
| `php tools/coverage-threshold.php build/coverage/clover.xml 40` | CI coverage threshold check |
| `php mabika create migration:Name` | create an application migration |
| `php mabika migrate` / `rollback` | apply / revert migrations |
| `php mabika doctor` | check the environment (PHP, extensions, .env) |
| `php mabika reset` | delete the database then re-initialise |
| `php mabika db:backup [dest]` | back up SQLite databases |
| `php mabika db:restore [file]` | restore a database from a backup |
| `php mabika create module:name` | scaffold a module |
| `php mabika module:list` | list active modules |
| `php mabika module:check` | validate manifests and dictionaries |
| `php mabika module:install name` / `module:update name` | publish or republish module assets |
| `php mabika module:migrate [name]` | run migrations for one module or all |
| `php mabika module:remove name` | delete published assets for a module |
| `php mabika serve [address]` | PHP development server (default 127.0.0.1:8000) |
| `composer serve` | equivalent to `php mabika serve` (http://127.0.0.1:8000) |
| `composer dev` | init then development server |

## Dialect-specific migrations

The target database is read from `.env`: `DB_SGBD` (`mysql|mariadb`, `pgsql`,
…) with a non-empty `DB_NAME` turns on the matching dialect, otherwise
**SQLite** (default). Each dialect has its dedicated subfolder; SQLite
migrations are the default set proposed to every other DBMS.

| Item | SQLite (default) | Chosen DBMS (MariaDB, PostgreSQL, …) |
|---|---|---|
| Tracking table | `migrations` (SQLite) | `migrations` (PDO driver syntax) |
| CORE migrations | `app/Perso/Database/Migrations/data/` | `data/<Folder>/` when present, else `data/` |
| Application migrations | `app/Database/Migrations/SQLite/`, else the flat folder | `app/Database/Migrations/<Folder>/` when present, else SQLite |
| `php mabika migrate` | core + application (SQLite) | core + application (active dialect) |

Dedicated folders: `MariaDB` (mysql/mariadb), `PostgreSQL` (pgsql), `SQLite`,
or `ucfirst(dialect)` for another DBMS. Tracking SQL (identifiers, tracking
table, timestamps, transactions) follows the actual PDO driver.

To bootstrap migrations from an existing database, one migration per table is
generated (`CREATE TABLE IF NOT EXISTS`) into the active dialect folder:

```bash
php tools/generer-migrations.php                  # every table
php tools/generer-migrations.php 'notes_backup_%' # excluded table pattern
```

## Module integration

A module is a Composer package of type `mabdjulu-module` (kit v2: Bootstrap 5,
HTMX, CSS, FR/EN dictionaries). It is discovered automatically after
`composer require`: no route table or CORE file has to be modified.

```bash
composer require mabdjulu/mabjulu-utilisateurs
php mabika module:list
php mabika module:check
php mabika module:install utilisateurs
php mabika module:migrate utilisateurs
```

- `module:check` validates the `extra.mabdjulu.module` manifest, `{name}_`
  prefixed dictionaries (FR/EN) and controllers.
- `module:install` publishes assets to `public/assets/modules/{name}/`.
- `module:migrate` applies module migrations (group `module:{name}`).
- Controllers, views (`vue('name/path')`), dictionaries (`laLang()`), menu
  entries and permissions are integrated through the framework extension points.
- `app/Modules.php` (customizable zone) declares local development modules
  (`chemins`) or hides one (`desactiver`).

Full guide: [Modules and integration](MODULES.md) and the French
[guide des modules](../../docs/MODULES.md).

## A real controller example

Create a controller, model and view with the CLI:

```bash
php mabika create all:Articles
```

Then use the segment router (`/articles/index`, `/articles/show/12`). Route
parameters are read with `$this->param(n)`, and POST fields are validated with
`FormValidationPerso`:

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Perso\FormValidationPerso;

final class Articles extends BaseControllers
{
    public function index(): void
    {
        $this->reponse()->preparerJson(['page' => 1]);
    }

    public function show(): void
    {
        $id = (int) ($this->param(1) ?? 0);
        $this->reponse()->preparerJson(['id' => $id, 'ok' => $id > 0]);
    }

    public function store(): void
    {
        $resultat = (new FormValidationPerso())->validerFormulaire(
            ['titre' => 'trim|required'],
            'POST'
        );

        if (!$resultat->estValide()) {
            $this->reponse()->preparerJson(['erreurs' => $resultat->erreurs()], 422);
            return;
        }

        $this->reponse()->preparerJson(['titre' => $resultat->valeur('titre')], 201);
    }
}
```

The router does not require query strings. The request and response helpers are
available through `$this->requete()` and `$this->reponse()`.

## PSR interoperability

PSR bridges live in `app/Extras/Http/Psr/`:

- PSR-7/17: `PontPsr7`, `PontReponsePsr7` and
  `Nyholm\Psr7\Factory\Psr17Factory`;
- PSR-11: `ConteneurPsr11` (adapter over `Conteneur`);
- PSR-15: `PontMiddlewarePsr15`, `PontGestionnairePsr15`.

Resolve a service through the PSR-11 adapter:

```php
$psr11 = new \App\Extras\Http\Psr\ConteneurPsr11();
$translator = $psr11->get(\App\Extras\Services\TranslatorInterface::class);
```

Full guide: [PSR integration](PSR.md).

## FrankenPHP worker mode

`public/worker.php` keeps the application in memory between requests and resets
request state after each response.

```bash
composer worker
# same as:
frankenphp php-server --root public --worker public/worker.php
```

See [Worker mode](WORKER.md).

## Layout

- `app/Controllers` — application controllers (`BaseControllers`, `Login`).
- `app/Models` — models (`BaseModels`, `UsersModels`).
- `app/Views` — views and templates.
- `app/Perso` — framework core (HTTP, routing, sessions, security, forms,
  Query Builder, CLI, errors, logs).
- `app/Extras` — optional cross-cutting components (cache, auth, validation,
  SQL grammars, runtime context, container, PSR bridges).
- `app/Extras/EventDispatcher.php` — event dispatcher (`on`, `off`,
  `dispatch`, `reinitialiser`). Core events: `auth.login`,
  `auth.login.failed`, `http.error`.
- `app/AppConfigurations.php` — application configuration (roles, session
  preferences, pagination, default currency, CSRF).
- `app/AppLanguage.php` — French/English dictionary.
- `app/Modules.php` — module configuration (`chemins`, `desactiver`).
- `modules/` — local development modules (optional).
- `packages/module-kit/` — external module kit v2 source.
- `public/` — entry points (`index.php`, `worker.php`) and assets.

## Next steps

- [Architecture and request lifecycle](ARCHITECTURE.md)
- [Architecture decisions (ADR)](ADR.md)
- [PSR integration](PSR.md)
- [Modules and integration](MODULES.md)
- [Worker mode](WORKER.md)
- [Migration guide to 1.0](MIGRATION.md)
- [Documentation française](../../docs/DEMARRAGE.md)

## Coverage

CI generates `build/coverage/clover.xml` with PCOV and fails below **40 %**
line coverage (`tools/coverage-threshold.php`). The threshold is configured in
`.github/workflows/ci.yml` or through `COVERAGE_MIN`.
