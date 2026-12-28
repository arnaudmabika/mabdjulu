# FrankenPHP worker mode

MabDJULU runs in classic mode (`public/index.php`) or in FrankenPHP worker mode
(`public/worker.php`). In worker mode, FrankenPHP starts the script once and
calls the request handler for every request, so the autoloader, constants and
classes stay in memory.

## Enable worker mode

### Command line

```bash
composer worker
# same as:
frankenphp php-server --root public --worker public/worker.php
```

For development, add `--watch` to restart the worker when a PHP file changes.

### Caddyfile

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
            # Development only:
            # watch public/ app/
        }
    }
}
```

Serve only `public/` as the web root. If your web server configuration executes
PHP files directly, deny HTTP access to `/worker.php`: it is a FrankenPHP
worker entry point, not a public URL.

## Request lifecycle

```text
frankenphp_handle_request($traiterRequete)
  → reset headers and HTTP status
  → require app/Perso/Configs.php (autoload, env, constants, $app)
  → BaseControllers::run()
      → RequetePerso → MiddlewarePipeline → controller → ReponsePerso
  → close session (session_write_close + session_id(''))
  → ContexteExecution::reinitialiser()
  → Conteneur::reinitialiser()
  → reset BaseModels counters and DebugToolbar
  → flush remaining output buffers
  → gc_collect_cycles()
```

`public/worker.php` defines the `MABDJULU_WORKER` constant.

## State reset between requests

- session: closed (`session_write_close()`) and its ID cleared
  (`session_id('')`) so the next request reads the session cookie again;
- `ContexteExecution`: session, router, request and response are forgotten;
- `Conteneur`: instances and factories are reset to defaults;
- `BaseModels::$queriesParModele` and the global SQL counter;
- debug toolbar: collectors reset;
- HTTP headers, status and output buffers.

FrankenPHP itself replaces superglobals (`$_SERVER`, `$_GET`, `$_POST`,
`$_COOKIE`, `$_FILES`) for each request.

## Redirects and request termination

`ReponsePerso::rediriger()`, `RouteurPerso::to()`, `location()` and 404/415
error pages call `terminerRequete()`. In worker mode this function throws
`App\Perso\ArretRequete`, which `public/worker.php` catches: the response is
sent and the worker stays alive. In classic mode it calls `exit()` as before.

If application code calls `exit()` or `die()` directly, the worker process
terminates and FrankenPHP restarts it for the next request. Avoid these calls
in code executed in worker mode.

## Data that persists

Between two requests, memory keeps in particular:

- classes loaded by the autoloader;
- environment variables loaded by `loadEnv()`;
- static `LogsPerso` instances, the `CachePerso` index and the static PDO
  connection of `SQLPerso`;
- the module registry (`MabDJULU\ModuleKit\Registre`) and its merged
  dictionaries;
- listeners registered in `App\Extras\EventDispatcher`.

Do not store user- or request-specific data in custom static properties. When
installing, updating, disabling or changing the manifest of a module, restart
the workers to reload the registry and classes. If an
application switches database per request (multi-tenant), check the `SQLPerso`
connection before relying on this cache.

## Deployment and security

- `APP_ENV=production`, `APP_DEBUG=false`;
- restart workers on every deployment (`--watch` is for development only);
- run worker processes as non-root; `writable/` writable only by the app user;
- HTTPS enabled and `/worker.php` blocked at the web-server level;
- see [SECURITY.md](SECURITY.md) and the French [Mode worker](../../docs/WORKER.md).

## Troubleshooting

- Check `writable/logs/php_error.log` and Caddy/FrankenPHP logs.
- Without FrankenPHP (classic PHP or tests), `public/worker.php` handles one
  request then stops, like `public/index.php`.
- `php mabika` remains a classic CLI command: do not run it inside the worker.
