# Migration guide to MabDJULU 1.0

This guide helps projects built on earlier MabDJULU versions upgrade to
version 1.0.0. The framework remains MVC, segment-routed and free of ORM; most
changes are typing, runtime constraints and opt-in PSR/worker features.

## 1. Requirements

- PHP **8.2 to 8.6** (PHP 8.1 and older are no longer supported).
- Extensions: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `intl`.
- Composer runtime packages are now required:
  `nyholm/psr7`, `psr/http-message`, `psr/http-factory`, `psr/container`,
  `psr/http-server-handler`, `psr/http-server-middleware`.

Update dependencies:

```bash
composer update --with-all-dependencies
```

Check the platform requirement:

```bash
composer check-platform-reqs
php -v
php mabika status
```

## 2. PHP 8.2 compatibility

`SQLPerso` no longer relies on the `Pdo\Sqlite` subclass. SQLite connections
use `new PDO('sqlite:...')` and `sqliteCreateFunction()` on every supported
version. Application code calling `SQLPerso::sqlite()`, `SQLPerso::sqlite3()`
or `SQLPerso::connecter()` keeps the same public API.

If you maintained a local patch using `Pdo\Sqlite`, remove it.

## 3. PHPStan: baseline removed

The temporary `phpstan-baseline.neon` file is gone. Version 1.0 requires zero
errors:

```bash
composer analyse
# PHPStan level 8 on app/ and tools/lint.php, target PHP 8.2, no baseline
```

- Remove any local `includes: phpstan-baseline.neon` from your configuration.
- `phpstan.neon.dist` now sets `phpVersion: 80200`; keep it so code using PHP
  8.3+ features is flagged.
- Fix errors in your application code instead of adding ignores. If a third
  party forces a narrow ignore, document why in the merge request.

## 4. Exception changes in encryption helpers

In earlier versions, `CryptagesPerso` and `CryptagesArchivesPerso` used an
unqualified `new Exception(...)` inside namespace `App\Perso`. At runtime PHP
threw `Error: Class "App\Perso\Exception" not found` instead of a catchable
exception.

In 1.0 these classes throw explicit `\RuntimeException` instances (for example
"Fichier source introuvable", "Échec du déchiffrement – mot de passe incorrect
ou fichier corrompu", "L'archive n'est pas ouverte").

Before (workaround some applications had to write):

```php
try {
    $archive->open($motDePasse);
} catch (\Error $e) {
    // Class "App\Perso\Exception" not found
}
```

After:

```php
try {
    $archive->open($motDePasse);
} catch (\RuntimeException $e) {
    $log->warning('Archive refusée', ['message' => $e->getMessage()]);
}
```

Existing `catch (\Exception $e)` blocks already catch `RuntimeException`
because it extends `Exception`. Update blocks that caught `\Error` only for
this case.

## 5. HTTP, forms and utility typing

No route or form API was renamed. Typing and docblocks were tightened:

- `FormValidationPerso::isValide()` / `is_valide()` still return `true` on
  success or an `array{erreur: string, id_erreur: string}` on failure. The
  PHPDoc now says `|true` instead of `|bool`; runtime behavior is unchanged.
- `BaseModels::invaliderCache()` expects `list<string>` tags.
- `RolesPerso::permissions()` returns the whole matrix with no argument, or a
  `list<string>` for a given role.
- `ReponsePerso::contenu(): ?string` exposes buffered content
  (`preparerHtml`, `preparerJson`, `preparerTexte`).
- `CollectionPerso` and `SessionArrayAccess` have explicit generic annotations
  for `ArrayAccess` and `IteratorAggregate`.

If your application extends these classes, update method signatures and
PHPDoc accordingly; PHPStan will point to exact lines.

## 6. Adopt PSR bridges (optional)

PSR support is opt-in. Existing controllers and middleware do not need to
change.

### PSR-11 container

```php
use App\Extras\Http\Psr\ConteneurPsr11;
use App\Extras\Services\TranslatorInterface;

$psr11 = new ConteneurPsr11();
$translator = $psr11->get(TranslatorInterface::class);

if ($psr11->has('app.mailer')) {
    $mailer = $psr11->get('app.mailer');
}
```

Register custom services with `Conteneur::definir()`, `Conteneur::fournir()` or
`Conteneur::lier()` as before. Unknown services throw
`App\Extras\Http\Psr\ServiceIntrouvableException`; failing factories throw
`App\Extras\Http\Psr\ServiceException`.

### PSR-7/17 request and response

```php
use App\Extras\Http\Psr\PontPsr7;
use App\Extras\Http\Psr\PontReponsePsr7;
use Nyholm\Psr7\Factory\Psr17Factory;

$fabrique = new Psr17Factory();
$psrRequest = $fabrique->createServerRequest('GET', 'http://localhost/articles/12')
    ->withQueryParams(['page' => '2']);

$requete = PontPsr7::depuisPsr($psrRequest);
$chemin = $requete->chemin(); // /articles/12

$reponse = (new \App\Perso\Http\ReponsePerso())
    ->preparerJson(['chemin' => $chemin], 200);

$psrResponse = PontReponsePsr7::versPsr($reponse);
```

### PSR-15 handler and middleware

```php
use App\Extras\Http\Psr\PontGestionnairePsr15;
use App\Extras\Http\Psr\PontMiddlewarePsr15;
use App\Perso\Http\MiddlewareInterface;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;

final class RequireApiToken implements MiddlewareInterface
{
    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        if ($requete->enTete('X-Api-Token') !== getenv('API_TOKEN')) {
            $reponse->preparerJson(['erreur' => 'jeton requis'], 401);
            return;
        }
        $next();
    }
}

$handler = new PontGestionnairePsr15(
    static function (RequetePerso $requete, ReponsePerso $reponse): void {
        $reponse->preparerJson(['ok' => true, 'chemin' => $requete->chemin()]);
    }
);

$middleware = new PontMiddlewarePsr15(new RequireApiToken());
$response = $middleware->process($psrRequest, $handler);
```

Full details and caveats: [PSR.md](PSR.md).

## 7. Enable worker mode (optional)

`public/index.php` is unchanged. To use FrankenPHP worker mode, deploy
`public/worker.php`:

```bash
composer worker
# frankenphp php-server --root public --worker public/worker.php
```

Caddyfile:

```caddyfile
{
    frankenphp
}

{$SERVER_NAME:localhost} {
    root * public/
    encode zstd br gzip
    php_server {
        worker {
            file public/worker.php
            num 4
        }
    }
}
```

What changes in worker mode:

- `public/worker.php` defines `MABDJULU_WORKER` and resets `ContexteExecution`,
  `Conteneur`, model counters, debug toolbar, session state and output buffers
  after each request;
- `ReponsePerso::rediriger()`, `RouteurPerso::to()`, `location()` and 404/415
  pages throw `App\Perso\ArretRequete` instead of calling `exit()`, caught by
  the worker so redirects do not kill the worker;
- direct calls to `exit()` / `die()` in application code still terminate the
  worker process; replace them with normal returns or buffered responses;
- request-specific data must not be stored in custom static properties.

See [WORKER.md](WORKER.md) and French [Mode worker](../../docs/WORKER.md).

## 8. Security policy and publication

- Supported versions: 1.x on PHP 8.2 – 8.6; older versions are not maintained.
- Report vulnerabilities privately through GitHub advisories on
  `arnaudmabika/mabdjulu`; response targets are 72 working hours, 7 working
  days for triage, 30 days for a fix and 90 days for coordinated disclosure.
- Review [SECURITY.md](SECURITY.md) and the deployment checklist before
  going to production.
- To publish a release, tag the commit `v1.0.0` and submit the repository URL
  to Packagist; Composer picks up tagged versions automatically.

## 9. Integrate modules (MabDJULU 1.3, kit v2)

Version 1.3 adds external Composer modules (`type: mabdjulu-module`). Nothing
changes for existing applications until a module is installed.

```bash
composer require mabdjulu/mabjulu-utilisateurs
php mabika module:list
php mabika module:check
php mabika module:install utilisateurs
php mabika module:migrate utilisateurs
```

- Installed modules are discovered automatically from
  `vendor/composer/installed.json`; `app/Modules.php` (customizable zone)
  declares local development modules (`chemins`) or hides one (`desactiver`).
- `module:check` validates manifests, controller namespaces, FR/EN dictionaries
  (`{name}_` prefix) and menu keys.
- `module:install` / `module:update` publish assets to
  `public/assets/modules/{name}/`; declared styles are linked by `header.php`,
  declared scripts are exposed by `Registre::scripts()`.
- `module:migrate [name]` runs module migrations recorded under the
  `module:{name}` group; back up the database first.
- Controllers, views, dictionaries, menu entries and `acces_non_admin` are
  resolved through the 1.3 extension points; `App\Extras\EventDispatcher`
  exposes `auth.login`, `auth.login.failed` and `http.error`.
- `php mabika create module:nom` scaffolds a local module. See the full guide:
  [MODULES.md](MODULES.md) and the French [guide des modules](../../docs/MODULES.md).

## Upgrade checklist

```bash
composer validate --no-check-publish
composer update --with-all-dependencies
composer lint
composer analyse
composer test
php mabika status
```

Then check your deployment:

- [ ] PHP 8.2 – 8.6 on every server;
- [ ] no local `phpstan-baseline.neon` reference;
- [ ] encryption error handling catches `RuntimeException` (not only `\Error`);
- [ ] PSR adapters wired where needed, with tests;
- [ ] `public/worker.php` protected if worker mode is enabled;
- [ ] modules installed from trusted sources, checked with `module:check`,
  assets published and migrations backed up; workers restarted in worker mode;
- [ ] secrets and `writable/` outside the web root, `APP_DEBUG=false` in
  production.
