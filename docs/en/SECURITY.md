# Security policy

## Supported versions

MabDJULU follows semantic versioning. The **1.x** branch (from version 1.0.0)
receives security fixes.

| Version | PHP | Security support |
|---|---|---|
| 1.x (1.0.0 and later) | 8.2 – 8.6 | Yes |
| Versions before 1.0 | — | No |

## Reporting a vulnerability

Please **do not open a public issue** for a security flaw. Use a private GitHub
security advisory ("Report a vulnerability") at
`https://github.com/arnaudmabika/mabdjulu/security/advisories/new`, including:

- the MabDJULU version and PHP version concerned;
- relevant configuration (database, server, worker mode or not);
- reproduction steps, with a minimal request or script;
- estimated impact and, when possible, a proof of concept;
- a suggested fix, if you have one.

### Response timeline

- acknowledgement within **72 working hours**;
- initial assessment and triage within **7 working days**;
- fix or remediation plan communicated within **30 days**;
- coordinated disclosure within **90 days** at most, unless both parties agree
  to a different timeline.

Please allow reasonable time for a fix before any public disclosure. Good-faith
reports following this process are handled constructively; credit can be added
to the changelog on request.

## Scope

In scope:

- the `app/Perso/` core: routing, HTTP requests/responses, middleware, sessions,
  CSRF, rate limiting, authentication, roles, encryption, cache, logs, forms,
  Query Builder, `mabika` CLI;
- `app/Extras/` services: authentication, authorization, storage, Redis cache,
  database, uploads, PSR bridges;
- the worker entry point `public/worker.php` and state reset between requests;
- dependencies declared in `composer.json` (also report upstream to the
  affected project).

Out of scope:

- applications built with MabDJULU and their business code;
- deployment misconfiguration (`APP_DEBUG=true` in production, exposed
  `writable/`, secrets committed to the repository);
- outdated PHP or web-server versions;
- volumetric denial-of-service or social-engineering attacks;
- sample files under `examples/`, provided for educational purposes.

## Deployment best practices

- `APP_ENV=production` and `APP_DEBUG=false`;
- web root limited to `public/`; keep `writable/` and `.env` outside the
  web-accessible directory;
- HTTPS required; security headers enabled (provided middleware); session
  cookies `HttpOnly`, `SameSite=Strict` and `Secure` behind HTTPS;
- `DB_CRYPT_KEY` random, long (`openssl rand -hex 32`) and stored outside the
  repository; remove `DB_CRYPT_KEY_OLD` after a successful key rotation;
- behind a proxy, declare only trusted proxies in
  `AppConfigurations::TRUSTED_PROXIES` (otherwise the client IP can be spoofed);
- keep PHP updated within the 8.2 – 8.6 range and check dependencies with
  `composer audit`;
- test backups before any key rotation or migration;
- minimal permissions on `writable/` (logs, sessions, cache);
- FrankenPHP worker mode: run processes as non-root, restart workers on every
  deployment, block direct access to `/worker.php` at the web-server level, and
  keep `--watch` for development only;
- do not store objects whose destructor produces output or sets headers in
  `$_SESSION` (FrankenPHP worker-mode recommendation).

## Worker mode robustness

`public/worker.php` resets the HTTP context (`ContexteExecution`), the service
container, model counters and the debug toolbar after each request, closes the
session and clears its ID. Request termination (`rediriger()`, `to()`,
`location()`, 404/415 pages) uses `terminerRequete()` / `ArretRequete` instead
of `exit()` so it does not terminate the worker process.

## French version

La politique de sécurité en français est disponible dans
[SECURITY.md](../../SECURITY.md).
