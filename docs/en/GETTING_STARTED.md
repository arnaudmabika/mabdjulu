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
composer serve              # http://127.0.0.1:8000

# Or in an existing repository:
composer install
php mabika init             # generate .env and run core migrations
php mabika status           # core and application migration status
composer serve              # http://127.0.0.1:8000
```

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
| `php mabika make:migration name` | create a core migration |
| `php mabika migrate` / `rollback` | apply / revert migrations |
| `php mabika doctor` | check the environment (PHP, extensions, .env) |
| `php mabika reset` | delete the database then re-initialise |
| `php mabika db:backup [dest]` | back up SQLite databases |
| `php mabika db:restore [file]` | restore a database from a backup |
| `php mabika create module:name` | scaffold a module |
| `php mabika module:search [term]` | search modules on Packagist |
| `composer dev` | init then development server |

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
- `public/` — entry points (`index.php`, `worker.php`) and assets.

## Next steps

- [Architecture and request lifecycle](ARCHITECTURE.md)
- [Architecture decisions (ADR)](ADR.md)
- [PSR integration](PSR.md)
- [Worker mode](WORKER.md)
- [Migration guide to 1.0](MIGRATION.md)
- [Documentation française](../../docs/DEMARRAGE.md)

## Coverage

CI generates `build/coverage/clover.xml` with PCOV and fails below **40 %**
line coverage (`tools/coverage-threshold.php`). The threshold is configured in
`.github/workflows/ci.yml` or through `COVERAGE_MIN`.
