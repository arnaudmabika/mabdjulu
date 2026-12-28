# Architecture and request lifecycle

## Layers

1. **Entry point** (`public/index.php`): loads the autoloader, `Configs.php`,
   the application, then calls `$app->run()`. In FrankenPHP worker mode,
   `public/worker.php` does the same inside a `frankenphp_handle_request()`
   loop.
2. **Router and HTTP pipeline** (`BaseControllers`): resolves the controller
   and method from URL segments (without the query string), builds a
   `RequetePerso` and runs middleware. The controller is looked up in active
   modules (`MabDJULU\ModuleKit\Registre`) before `App\Controllers\...`.
3. **Middleware**: `SecurityHeadersMiddleware`, `ThrottleMiddleware`,
   `CsrfMiddleware`, `AuthMiddleware`, etc. They prepare the response
   (`preparerHtml()`, `preparerJson()`, `preparerTexte()`) and the pipeline
   calls `ReponsePerso::envoyer()` once. `AuthMiddleware` reads route context
   through `RouteContextInterface` (implemented by `BaseControllers`) and
   delegates access policy to `Extras\Auth\AuthorizationService`.
   `AuthMiddleware` is loaded only when `AppConfigurations::PAGE_LOGIN` is
   `true`; when `false`, `/login` shows the home page and no user session is
   required.
4. **Controller**: validates input (`FormValidationPerso::valider()` →
   `ValidationResult`), queries models / `MyQueryPerso3`, prepares data and
   renders a view.
5. **View**: escaped HTML; reusable fragments live in `app/Views/includes/`
   (e.g. `pagination.php`).

## Request lifecycle

```
HTTP request
  → public/index.php (or public/worker.php in worker mode)
  → Configs.php (constants, runtime, session)
  → BaseControllers::run()
      → RequetePerso (method, path, segments, post, headers)
      → MiddlewarePipeline
          → SecurityHeadersMiddleware
          → ThrottleMiddleware  (RateLimiterInterface)
          → CsrfMiddleware      (mutating forms)
          → AuthMiddleware      (protected routes)
      → go(): controller action
      → ReponsePerso::envoyer() (emits any buffered content)
  → HTTP response
```

In worker mode, after the response: session is closed, `ContexteExecution`,
`Conteneur`, model counters and the debug toolbar are reset, and remaining
output buffers are flushed.

## Cross-cutting services (`app/Extras`)

| Contract | Default implementation | Purpose |
|---|---|---|
| `Services\TranslatorInterface` | `Perso\Language` | `laLang()` translation |
| `Cache\CacheInterface` | `Perso\CachePerso` | file/tag/TTL cache |
| `Auth\AuthInterface` | `Extras\Auth\AuthService` | provider-neutral authentication |
| `Http\RateLimiterInterface` | `Extras\Http\FileRateLimiter` | locked-file throttling |
| `Logging\LoggerInterface` | `Extras\Logging\LogsPersoLogger` | application log (`LogsPerso` adapter) |
| `Storage\StorageInterface` | `Extras\Storage\LocalStorage` | relative-key file storage (anti-traversal) |
| `Database\DatabaseInterface` | `Extras\Database\PdoDatabase` | prepared PDO access (query / execute) |
| `Auth\AuthorizationService` | concrete service | public routes, admin role, non-admin access |
| `Http\MiddlewareInterface` | middlewares in `app/Perso/Http` | HTTP pipeline |
| `Extras\EventDispatcher` | concrete static dispatcher | application and module events |

Contracts are resolved by `service(Interface::class)` through
`Extras\Services\Conteneur`. An implementation can be replaced with
`Conteneur::definir()` or `Conteneur::lier()`.

## PSR interoperability (`app/Extras/Http/Psr`)

- **PSR-7 / PSR-17**: `PontPsr7` converts `RequetePerso` ↔
  `ServerRequestInterface`; `PontReponsePsr7` converts `ReponsePerso` ↔
  `ResponseInterface`. Factories come from
  `Nyholm\Psr7\Factory\Psr17Factory` (PSR-17).
- **PSR-11**: `ConteneurPsr11` implements `ContainerInterface` over
  `Conteneur` and throws `ServiceIntrouvableException` or `ServiceException`.
- **PSR-15**: `PontMiddlewarePsr15` exposes a MabDJULU middleware as PSR-15
  middleware; `PontGestionnairePsr15` turns a
  `(RequetePerso, ReponsePerso)` callable into a `RequestHandlerInterface`.

`ReponsePerso::contenu()` exposes the buffered content for PSR conversion.
See [PSR.md](PSR.md).

## External modules (kit v2)

A module is a Composer package of type `mabdjulu-module` with an
`extra.mabdjulu.module` manifest. Integrating it modifies neither the CORE nor
initial files:

```text
app/Modules.php (chemins, desactiver) + vendor/composer/installed.json
  → MabDJULU\ModuleKit\Registre (discovery and cache)
      → Module (manifest validation, paths contained in the package)
  → extension points:
      Language          dictionaries {name}_* (FR/EN), application priority
      vue()             app/Views/ then module views (_vue.php, .php)
      BaseControllers   module controllers before App\Controllers\...
      AuthorizationService  acces_non_admin
      menus.php         menu entries
      header.php        published stylesheets
      mabika            module:{name} migrations
      EventDispatcher   application and core events
```

- **Discovery**: installed packages of type `mabdjulu-module` and paths in
  `app/Modules.php`. An invalid module is reported by `module:check` without
  breaking the registry.
- **Assets**: copied by `module:install` / `module:update` to
  `public/assets/modules/{name}/`; `header.php` links declared stylesheets that
  exist. Declared scripts are exposed by `Registre::scripts()` and published to
  the same place.
- **Migrations**: module `migrations/` folder, namespace
  `{module namespace}Migrations`, group `module:{name}`; command
  `php mabika module:migrate [name]`.
- **Models and services**: `src/Models/` (extends `BaseModels`) and
  `src/Services/` conventions; they use the `MyQueryPerso3` Query Builder.
- **Events**: `App\Extras\EventDispatcher` exposes `on()`, `off()`,
  `dispatch()`, `ecouteurs()` and `reinitialiser()`. Core events: `auth.login`
  (authenticated user), `auth.login.failed` (identifier), `http.error` (`type`,
  `statut`, `contexte`). A failing listener is ignored.
- **Security**: CSRF on every mutating module form, URL segments, Query
  Builder; no code runs through a Composer plugin at install time.

Full guide: [MODULES.md](MODULES.md) and [French guide](../../docs/MODULES.md).

## Database

- `MyQueryPerso3` builds queries and selects the grammar for the driver
  (`MysqlGrammar`, `SqliteGrammar`, `PgsqlGrammar`) through
  `SqlGrammarFactory`; `toSql(?string $driver = null)` generates SQL for a
  specific dialect.
- Identifiers (tables, columns) are validated by
  `Extras\Database\Identifier`.
- Prepared statements are cached by `PreparedStatementCache`.
- `Extras\Config\RuntimeContext` resolves database paths: explicit setter →
  `TENANT_DB_PATH` / `TEMP_DB_FILE` environment variables → transition session
  → fallback.
- `SQLPerso` uses `new PDO('sqlite:...')` and `sqliteCreateFunction()` on all
  supported PHP versions (no `Pdo\Sqlite` subclass requirement).

## Seeders and fake data

`App\Perso\FakerPerso` replaces the `fakerphp/faker` Composer dependency. It
is a single dependency-free class using a local `Mt19937` generator
(reproducible seed), accepts `fr_FR` and `en_US`, and provides `unique()`,
`name()`, `safeEmail()`, `text()`, `uuid()`, etc. `unique()` applies to every
random generator for the next value, then switches itself off; an unsupported
or invalid call also clears the pending state. `Seeder` creates an instance in
`$this->faker` for application seeders.

## Application configuration

`app/AppConfigurations.php` centralises what varies between applications:

- `PAGE_LOGIN` (`true` by default) to enable or disable the login page;
- `ROLES_HIERARCHIE`, `ROLES_PERMISSIONS` (including `programmeur`);
- `PREFERENCES_UTILISATEUR` (session key → `users` column mapping);
- `ITEMS_PAR_PAGE`, `DEVISE_FORMAT_DEFAUT`;
- `FOURNISSEUR_UTILISATEURS`, `CSRF_FIELD`, `CSRF_HEADER`, `CSRF_EXEMPTIONS`,
  `TRUSTED_PROXIES`.

The default `users` schema stays minimal: `id`, `username`, `email`,
`password`, `function`, `picture`, `validite`, `menu_reduit`, `created_at`,
`updated_at`. Applications add their own columns with migrations.

## Performance

- Shared translator through the container (one instance per request).
- Prepared statements cached by SQL and parameter types.
- Lazy `MyQueryPerso3` logger (no cost when disabled).
- `paginate()` counts with `countOptimise()`: counting removes ORDER BY, LIMIT
  and random ordering.
- FrankenPHP worker mode: classes and constants load once per worker; see
  [WORKER.md](WORKER.md).
- Anti-regression performance test: `tests/PerformanceTest.php`.
- Profiling: query collector in the debug toolbar (`APP_DEBUG=true`), channel
  logs through `logs('application')`.
