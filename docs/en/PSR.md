# PSR integration (PSR-7, PSR-11, PSR-15, PSR-17)

MabDJULU keeps its internal HTTP objects (`RequetePerso`, `ReponsePerso`,
`Conteneur`) and exposes opt-in adapters in `app/Extras/Http/Psr/`. The core
does not depend on an external framework: only the PSR interfaces and
`nyholm/psr7` are required at runtime.

## Packages and interfaces

| Standard | Package | Used by |
|---|---|---|
| PSR-7 | `psr/http-message`, `nyholm/psr7` | `PontPsr7`, `PontReponsePsr7` |
| PSR-11 | `psr/container` | `ConteneurPsr11` |
| PSR-15 | `psr/http-server-handler`, `psr/http-server-middleware` | `PontMiddlewarePsr15`, `PontGestionnairePsr15` |
| PSR-17 | `psr/http-factory`, `nyholm/psr7` | `Nyholm\Psr7\Factory\Psr17Factory` |

`Nyholm\Psr7\Factory\Psr17Factory` implements all six PSR-17 factory interfaces:
`RequestFactoryInterface`, `ResponseFactoryInterface`,
`ServerRequestFactoryInterface`, `StreamFactoryInterface`,
`UploadedFileFactoryInterface` and `UriFactoryInterface`.

## PSR-7 requests

Convert an incoming PSR-7 request to a `RequetePerso`:

```php
use App\Extras\Http\Psr\PontPsr7;

$requete = PontPsr7::depuisPsr($psrRequest);

$methode = $requete->methode();   // GET, POST, ...
$chemin  = $requete->chemin();    // /articles/12
$page    = $requete->query('page');
$json    = $requete->json();
```

The conversion reads the body without consuming it when the stream is
seekable, maps headers to `HTTP_*` server entries, joins multiple header values
with `, ` and converts `UploadedFileInterface` entries to the `$_FILES` array
shape.

The reverse conversion:

```php
$psrRequest = PontPsr7::versPsr($requete);

// Reuse an explicit PSR-17 factory if needed:
$fabrique = new \Nyholm\Psr7\Factory\Psr17Factory();
$psrRequest = PontPsr7::versPsr($requete, $fabrique);
```

## PSR-7 responses

```php
use App\Extras\Http\Psr\PontReponsePsr7;

$reponse = (new \App\Perso\Http\ReponsePerso())
    ->preparerJson(['ok' => true], 201)
    ->enTete('X-Request-Id', 'abc123');

$psrResponse = PontReponsePsr7::versPsr($reponse);
// 201, application/json; charset=utf-8, body {"ok":true}
```

`PontReponsePsr7::depuisPsr()` converts a PSR-7 response back to a
`ReponsePerso` whose content is buffered (`contenu()`), ready for `envoyer()`.
Only buffered content (`preparerHtml`, `preparerJson`, `preparerTexte`) is
exposed by `ReponsePerso::contenu()`; immediate `html()`/`json()` calls write
directly to output and are outside the PSR bridge.

## PSR-11 container

`ConteneurPsr11` wraps `App\Extras\Services\Conteneur`:

```php
use App\Extras\Http\Psr\ConteneurPsr11;
use App\Extras\Services\TranslatorInterface;

$psr11 = new ConteneurPsr11();

if ($psr11->has(TranslatorInterface::class)) {
    $translator = $psr11->get(TranslatorInterface::class);
}
```

- `has($id)` returns `true` for registered instances, linked interfaces,
  factories, existing classes, and default bindings.
- `get($id)` throws `ServiceIntrouvableException` (implements
  `Psr\Container\NotFoundExceptionInterface`) when the service is unknown.
- A factory that fails throws `ServiceException` (implements
  `Psr\Container\ContainerExceptionInterface`), with the original exception as
  `getPrevious()`.

Register or override services with the existing static API:

```php
use App\Extras\Services\Conteneur;

Conteneur::definir('app.mailer', $mailer);
Conteneur::fournir('app.report', static fn (): object => new \stdClass());
Conteneur::lier(MyInterface::class, MyImplementation::class);
```

## PSR-15 handler

`PontGestionnairePsr15` adapts a callable
`function (RequetePerso $requete, ReponsePerso $reponse): mixed` to
`RequestHandlerInterface`:

```php
use App\Extras\Http\Psr\PontGestionnairePsr15;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;
use Nyholm\Psr7\Factory\Psr17Factory;

$fabrique = new Psr17Factory();

$gestionnaire = new PontGestionnairePsr15(
    static function (RequetePerso $requete, ReponsePerso $reponse): void {
        $reponse->preparerJson(['chemin' => $requete->chemin()]);
    }
);

$requete = $fabrique->createServerRequest('GET', 'http://localhost/articles/12');
$psrResponse = $gestionnaire->handle($requete);
// 200, application/json; charset=utf-8, body {"chemin":"\/articles\/12"}
```

The callable may also return a PSR-7 `ResponseInterface` directly. Output
written with `echo` is captured into the response body. If the callable only
writes output and sets no buffered content, the response body is that output
and `Content-Type` defaults to `text/html; charset=utf-8`.

## PSR-15 middleware

`PontMiddlewarePsr15` adapts an existing
`App\Perso\Http\MiddlewareInterface`:

```php
use App\Extras\Http\Psr\PontMiddlewarePsr15;

final class ApiTokenMiddleware implements \App\Perso\Http\MiddlewareInterface
{
    public function handle(
        \App\Perso\Http\RequetePerso $requete,
        \App\Perso\Http\ReponsePerso $reponse,
        callable $next
    ): void {
        if ($requete->enTete('X-Api-Token') !== 'secret') {
            $reponse->preparerJson(['erreur' => 'jeton requis'], 401);
            return; // short-circuit
        }
        $next();
    }
}

$middlewarePsr15 = new PontMiddlewarePsr15(new ApiTokenMiddleware());
$psrResponse = $middlewarePsr15->process($requete, $gestionnaire);
```

Behavior:

- if the middleware short-circuits without calling `$next`, the response is
  built from `ReponsePerso` (status, headers, buffered content or captured
  output);
- if it calls `$next`, the next PSR-15 handler runs and its
  `ResponseInterface` is returned, with headers/status added to
  `ReponsePerso` merged in;
- `ArretRequete` (worker-mode redirect/termination) is not swallowed by the
  bridge; handle it at the server/kernel boundary as `public/worker.php` does.

## Compatibility notes

- `ReponsePerso::statut()` and `ReponsePerso::flushHeaders()` still call PHP
  header functions when used in classic mode; the PSR bridge only reads the
  buffered state and does not emit headers by itself.
- In classic mode, `rediriger()`, `to()` and `location()` end the script with
  `exit()`. In worker mode they throw `ArretRequete`; see [WORKER.md](WORKER.md).
- PSR adapters are covered by `tests/PsrCompatibiliteTest.php` and analysed by
  PHPStan level 8 without a baseline.
