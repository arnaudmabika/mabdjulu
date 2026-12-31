# Architecture decisions (ADR)

## ADR-001 — Generic framework, business migrations outside the CORE

- **Context**: the repository contained migrations and column names specific to
  a management application (accounting, HR, etc.).
- **Decision**: the CORE keeps only the minimal `users` schema and generic
  concepts. Business migrations are the application's responsibility.
- **Consequence**: `php mabika app` finds no migration until the application
  adds its own in `app/Database/Migrations/`.

## ADR-002 — Application preferences in `AppConfigurations`

- **Context**: `Login` hard-coded user profile columns (`categorie`, `genre`,
  `police`, `couleur`, `devise`, `tableau`).
- **Decision**: `AuthService` reads a mapping declared in
  `AppConfigurations::PREFERENCES_UTILISATEUR`. Columns absent from the schema
  are ignored.
- **Compatibility**: `menu_reduit` and `devise` remain accepted as generic
  concepts (UI preference and currency formatting).

## ADR-003 — Cross-cutting contracts and minimal container

- **Context**: middleware and services referenced concrete implementations
  directly, making tests and substitutions harder.
- **Decision**: introduce interfaces (`TranslatorInterface`, `CacheInterface`,
  `AuthInterface`, `RateLimiterInterface`) and a reflection-free container with
  default bindings and overrides (`Conteneur::lier()`).
- **Consequence**: tests can inject a fake limiter or user provider without
  touching disk or database.

## ADR-004 — Buffered middleware responses

- **Context**: middleware wrote directly to output, polluting tests and
  preventing response enrichment afterwards.
- **Decision**: `ReponsePerso` exposes `preparerHtml()`, `preparerJson()`,
  `preparerTexte()` then `envoyer()`. `BaseControllers::run()` calls
  `envoyer()` at the end of the pipeline.
- **Compatibility**: `html()`, `json()`, `texte()` keep immediate emission;
  legacy tests stay valid.

## ADR-005 — Per-dialect SQL grammars

- **Context**: `MyQueryPerso3` produced MySQL-specific SQL (`LIMIT offset,
  count`, `ORDER BY RAND()`).
- **Decision**: delegate SQL generation to `SqlGrammar` (`MysqlGrammar`,
  `SqliteGrammar`, `PgsqlGrammar`) through `SqlGrammarFactory`. `toSql()` keeps
  MySQL by default for compatibility; `toSql($driver)` targets a dialect.
- **Consequence**: queries remain identical on MySQL and become portable to
  SQLite/PostgreSQL.

## ADR-006 — Themeable pagination view

- **Decision**: `PaginationPerso::render()` delegates HTML to
  `app/Views/includes/pagination.php`. `toArray()` exposes data for JSON or a
  custom component.
- **Consequence**: expected CSS classes (`dataTables_paginate`,
  `paginate_button`, `page-item`, etc.) stay in the view.

## ADR-007 — Authorization policy in a service

- **Context**: `AuthMiddleware` mixed routing with access rules (public routes,
  admin role, non-admin access).
- **Decision**: move these rules to `Extras\Auth\AuthorizationService`,
  injectable into `AuthMiddleware`. Route context is described by
  `Extras\Http\RouteContextInterface`, implemented by `BaseControllers`.
- **Compatibility**: the constructor keeps `object $app` for existing callers
  (tests with anonymous objects or `stdClass`).

## ADR-008 — CI coverage threshold

- **Decision**: PCOV generates a Clover report; `tools/coverage-threshold.php`
  fails below 40 % line coverage. The threshold is configurable in CI or with
  `COVERAGE_MIN`.

## ADR-009 — First `mabika init` command

- **Decision**: `php mabika init` creates the application folders,
  generates `.env` with random secrets (seed passwords, encryption key) when
  they are missing, then runs the core migrations.

## ADR-010 — PHPStan on all `app/`, without a baseline (1.0)

- **Decision**: since 1.0, PHPStan analyses all `app/` and `tools/lint.php` at
  level 8 with `phpVersion: 80200` to check PHP 8.2 compatibility. The
  `phpstan-baseline.neon` file was deleted after fixing all 384 historical
  errors.
- **Consequence**: CI requires zero errors; no new baseline is added. Any
  exception must be justified locally and reviewed.

## ADR-011 — PSR-7/11/15/17 bridges without rewriting the core

- **Context**: the internal HTTP core (`RequetePerso`, `ReponsePerso`,
  callable-`$next` middleware, static `Conteneur`) must stay simple and
  compatible with existing applications.
- **Decision**: add opt-in adapters in `app/Extras/Http/Psr/`: `PontPsr7`,
  `PontReponsePsr7` (PSR-7/17 through `nyholm/psr7`), `ConteneurPsr11`
  (PSR-11), `PontMiddlewarePsr15` and `PontGestionnairePsr15` (PSR-15). The core
  is not rewritten.
- **Consequence**: PSR packages become runtime dependencies; applications can
  consume PSR libraries without adopting a whole ecosystem. See
  [PSR.md](PSR.md).

## ADR-012 — Opt-in FrankenPHP worker mode

- **Context**: FrankenPHP can keep the application in memory between requests,
  but PHP statics, sessions and buffers persist.
- **Decision**: provide `public/worker.php` alongside the unchanged
  `public/index.php`. The worker resets `ContexteExecution`, `Conteneur`, model
  counters and the debug toolbar after every request, closes the session and
  clears its ID. Request termination (`rediriger()`, `to()`, `location()`,
  404/415 pages) goes through `terminerRequete()` / `ArretRequete` instead of
  `exit()` in worker mode.
- **Consequence**: worker mode can be enabled without changing application
  code; applications calling `exit()` directly or storing request data in
  statics must be adapted. See [WORKER.md](WORKER.md).

## ADR-013 — Optional login page (`PAGE_LOGIN`)

- **Context**: the framework is generic and can serve a showcase site or an
  API without user accounts. Requiring `/login` from startup makes no sense for
  these applications.
- **Decision**: add `AppConfigurations::PAGE_LOGIN`, defaulting to `true`. When
  it is `false`, `AuthMiddleware` is not loaded in `MIDDLEWARE_GLOBAUX`,
  `/login` maps to the home controller, and the menu hides Login/Logout. The PHP
  session and CSRF stay active.
- **Consequence**: with `PAGE_LOGIN=false`, no user session is required and
  roles are not checked by the pipeline. Explicit CORE checks (`exigerRole()`,
  `exigerPermission()`, etc.) remain available for applications that call them
  on purpose.

## ADR-014 — External modules (MabDJULU 1.3, kit v2)

- **Context**: MabDJULU applications must be able to add features through
  Composer packages without changing CORE or initial files, while keeping
  Bootstrap 5, HTMX and CSS as the interface base.
- **Decision**: add an `extra.mabdjulu.module` manifest (`type:
  mabdjulu-module` package), a validating `Module` class and a `Registre`
  that discovers installed packages (`installed.json`) and paths from
  `app/Modules.php` (`chemins`, `desactiver`). Extension points are
  `Language` (FR/EN dictionaries prefixed `{name}_`), `vue()` (views
  `{name}/path`), `BaseControllers::go()` (controllers), `mabika`
  (`module:{name}` migrations), `menus.php` (menu), `header.php` (published
  styles), `AuthorizationService` (`acces_non_admin`) and
  `App\Extras\EventDispatcher` (events). Models follow the `src/Models/`
  convention (extending `BaseModels`) and services `src/Services/`. Assets
  are published to `public/assets/modules/{name}/` by the explicit
  `php mabika module:install|update|remove` commands; `module:check`
  validates manifests; no Composer plugin runs code at install time.
- **Consequence**: version 1.3 hosts v2 modules. A module dictionary never
  overrides `AppLanguage::TRADUCTIONS`. Module tables remain in the database
  after `module:remove`; the full integration workflow (install, assets,
  migrations, routes, permissions, events, local development) is described in
  `docs/en/MODULES.md` and `docs/MODULES.md`.

## ADR-015 — Application events without changing the CORE

- **Context**: applications and modules must be able to react to framework
  actions (login, HTTP error) without modifying `app/Perso/`.
- **Decision**: provide `App\Extras\EventDispatcher` with static listeners
  per event name: `on()`, `off()`, `dispatch()`, `ecouteurs()`,
  `reinitialiser()`. The dispatcher emits `auth.login` (user object),
  `auth.login.failed` (identifier) and `http.error` (`type`, `statut`,
  `contexte`). A listener that throws is ignored; the others keep running.
  There is no automatic module boot hook: listeners are registered in
  `app/Common.php` or by a service called by the application.
- **Consequence**: modules stay decoupled from CORE and can extend behaviour
  through events. In worker mode, registered listeners remain in memory between
  requests: do not store user- or request-specific data in them.

## ADR-016 — Dialect-specific migrations (generic, SQLite fallback)

- **Context**: the legacy SQLite-only Migrator could not drive MariaDB,
  PostgreSQL or any other DBMS, which must also track their schema through
  migrations without hard-coding a database.
- **Decision**: `App\Perso\Database\Migrations\Dialecte` picks the dialect
  from `.env`: normalised `DB_SGBD` (`mysql|mariadb` → `mariadb`,
  `pgsql|postgres|postgresql` → `pgsql`, any other value kept as-is) when
  `DB_NAME` is set, otherwise `sqlite`. A group's migrations live in
  `<base>/<Dialect folder>` (`MariaDB`, `PostgreSQL`, `SQLite`,
  `ucfirst(dialect)` for another DBMS) when it exists; otherwise the SQLite
  migrations (`<base>/SQLite` when present, else `<base>`) are proposed to the
  chosen DBMS. Tracking SQL follows the actual PDO driver (`sqlite`, `mysql`,
  `pgsql`): identifiers, tracking table, timestamps
  (`datetime(unixepoch)`, `FROM_UNIXTIME`, `to_timestamp`) and transactions
  (SQLite only, DDL commits implicitly elsewhere). `php mabika migrate`
  applies core then application for the active dialect.
  `tools/generer-migrations.php` generates one idempotent migration per table
  from the active dialect's existing database (SQLite, MariaDB/MySQL,
  PostgreSQL).
- **Consequence**: adding a DBMS needs no code: its dedicated folder is enough,
  otherwise the SQLite set is used by default. SQLite migrations are the common
  base; a non-portable migration must be overridden in the DBMS folder.
