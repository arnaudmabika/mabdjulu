# MabDJULU 1.3 modules (kit v2)

A module is a Composer package of type `mabdjulu-module`. It is built with
MabDJULU (controllers, models, views, `laLang()`, migrations, events) and
published on Packagist. The host application adds it with `composer require`,
then with explicit `php mabika module:*` commands.

No Composer plugin runs code at install time. A module never modifies the CORE
(`app/Perso/`) or the framework's initial files.

Public examples: `mabdjulu/mabjulu-utilisateurs`, `mabdjulu/mabjulu-blog`,
`mabdjulu/mabjulu-messagerie`.

## 1. Interface priorities

- **Bootstrap 5**: grid, cards, forms, tables, modals.
- **HTMX**: actions return HTML fragments (`hx-get`, `hx-post`, `hx-target`).
  Script shipped: `public/assets/js/htmx.min.js`.
- **CSS**: `public/assets/modules/{name}/css/...`; no npm, no bundler.
- The CSRF token stays mandatory: `le__csrf` field or `X-CSRF-Token` header
  for HTMX.

## 2. Integrating a module into an application

### 2.1 Install the package

```bash
composer require mabdjulu/mabjulu-utilisateurs
```

An installed package of type `mabdjulu-module` is discovered automatically
through `vendor/composer/installed.json`: no `app/Modules.php` entry is
needed. The `mabdjulu/module-kit` dependency is installed with the module.

### 2.2 Check discovery and manifest

```bash
php mabika module:list
php mabika module:check
```

`module:check` validates manifests, controller namespaces, dictionaries
(`{name}_` prefix, non-empty FR and EN), menu keys and duplicate declarations
between modules. Fix the reported violations before going further.

### 2.3 Publish assets

```bash
php mabika module:install utilisateurs
# after updating the package:
php mabika module:update utilisateurs
```

Files from the module's `assets/` folder are copied to
`public/assets/modules/{name}/`. Stylesheets declared in `styles` are linked
automatically by `app/Views/includes/header.php` when the published file
exists. Files declared in `scripts` are published at the same place and exposed
by `Registre::scripts()`; link them from a module view or a customized fragment
in `app/Views/includes/` using `$app->assets(...)`.

### 2.4 Run the module migrations

```bash
php mabika module:migrate utilisateurs
# or every active module:
php mabika module:migrate
```

Module migrations live in the module's `migrations/` folder (namespace
`{module namespace}Migrations`). They are recorded in the `migrations` table
under the `module:{name}` group. Back up the database before migrating
(`php mabika db:backup`).

### 2.5 Routes, menu and access

The router resolves a module controller from the key declared in
`controleurs`. For example `/utilisateurs/index`, `/blog/index`,
`/messagerie/index`. No explicit route table has to be created.

Entries in `menu` are added automatically to the menu shown to signed-in
users. The `permission` field is declarative: the module controller must
enforce rights with the framework helpers (`refuserSiNonAdmin()`,
`exigerPermission('blog_ecrire')`, etc.). To grant module permissions to roles,
add them to `AppConfigurations::ROLES_PERMISSIONS`.

`acces_non_admin: true` opens the module routes to non-admin accounts; when
`false` (the default), only administrators pass the pipeline check. With
`PAGE_LOGIN = false`, no user session is required and roles are not checked by
the pipeline.

### 2.6 Dictionaries, views and models

- `laLang('utilisateurs_titre')` reads the module dictionary merged with
  `AppLanguage::TRADUCTIONS`. Application keys keep priority.
- `vue('blog/index')` looks in `app/Views/` first, then in the module
  (`index_vue.php` then `index.php`).
- Module models live in `src/Models/`, extend
  `App\Models\BaseModels` and use `MyQueryPerso3`.
- Module views may call `viewsAll('blog/index', [...])` to reuse the
  application chrome (header, menu, footer).

### 2.7 Disable or uninstall

To hide a module without uninstalling it, add its name to `app/Modules.php`:

```php
return [
    'chemins' => [],
    'desactiver' => ['messagerie'],
];
```

To remove it completely:

```bash
php mabika module:remove messagerie
composer remove mabdjulu/mabjulu-messagerie
```

`module:remove` only deletes published assets from
`public/assets/modules/{name}/`. Tables and data created by migrations remain
in the database: take a backup before any manual removal.

### 2.8 Developing and integrating a local module

Scaffold a module:

```bash
php mabika create module:nom
```

The scaffold creates `modules/{name}/` with `composer.json`, a controller, a
`src/Models/` folder, a view, a dictionary, a CSS file, `migrations/` and
French/English documentation. To make the module classes autoloadable, the
simplest path is to install it through a Composer path repository:

```bash
composer config repositories.{nom} path modules/{nom}
composer require mabdjulu/{nom}:@dev
php mabika module:check
php mabika module:install {nom}
php mabika module:migrate {nom}
```

You may also declare the path in `app/Modules.php` (`chemins`) and add the
module PSR-4 mapping to the application `composer.json`, then run
`composer dump-autoload`. After changing a manifest, view, dictionary or
configuration, clear OPcache if needed and restart FrankenPHP workers.

## 3. Writing a module

### 3.1 Manifest (package `composer.json`)

```json
{
    "name": "mabdjulu/mabjulu-messagerie",
    "version": "3.0.0",
    "type": "mabdjulu-module",
    "autoload": {
        "psr-4": {
            "MabDJULU\\Modules\\Messagerie\\": "src/",
            "MabDJULU\\Modules\\Messagerie\\Migrations\\": "migrations/"
        }
    },
    "extra": {
        "mabdjulu": {
            "module": {
                "nom": "messagerie",
                "framework": "^1.3",
                "namespace": "MabDJULU\\Modules\\Messagerie\\",
                "controleurs": { "messagerie": "MabDJULU\\Modules\\Messagerie\\Controllers\\Messagerie" },
                "vues": "views",
                "dictionnaire": "dictionnaire.php",
                "migrations": "migrations",
                "assets": "assets",
                "menu": [{ "cle": "messagerie_titre", "route": "messagerie/index", "permission": "messagerie_lire" }],
                "permissions": ["messagerie_lire", "messagerie_ecrire"],
                "styles": ["css/messagerie.css"],
                "scripts": ["js/messagerie.js"],
                "acces_non_admin": true
            }
        }
    }
}
```

Rules checked by `php mabika module:check`:

- lowercase name (`a-z`, `0-9`, dashes); `x.y.z` version;
- `framework` constraint compatible with MabDJULU 1.3 (`^1.3`, `>=1.3`, `1.3.*`);
- each controller lives in the module namespace;
- dictionary: keys prefixed with `{name}_`, FR and EN non-empty;
- each menu key exists in the dictionary;
- paths stay inside the module folder;
- no controller key or dictionary key declared by two modules.

### 3.2 Paired FR/EN dictionaries

The module ships `dictionnaire.php` in the framework format:

```php
return [
    'messagerie_titre' => ['Messagerie', 'Messaging'],
];
```

- `laLang('messagerie_titre')` reads the module dictionary.
- Application keys (`AppLanguage::TRADUCTIONS`) keep priority.
- `TranslatorInterface::ajouterDictionnaire()` adds translations without
  overwriting existing ones.
- Module documentation exists in French (`docs/README.md`) and English
  (`docs/en/README.md`).

### 3.3 Typical module layout

```
modules/{name}/
  composer.json          extra.mabdjulu.module manifest
  dictionnaire.php       keys {name}_* => [FR, EN]
  src/Controllers/       controllers (module namespace)
  src/Models/            models extending BaseModels
  src/Services/          module-specific services (optional)
  views/                 *_vue.php / *.php views
  migrations/            module migrations
  assets/css/            published stylesheets
  assets/js/             published scripts
  docs/README.md         module documentation (French)
  docs/en/README.md      module documentation (English)
```

### 3.4 Events

The `App\Extras\EventDispatcher` lets an application or module react to
framework events without modifying the CORE:

```php
use App\Extras\EventDispatcher;

EventDispatcher::on('auth.login', static function (object $utilisateur): void {
    // log the login, update a statistic...
});

EventDispatcher::on('http.error', static function (array $charge): void {
    // $charge contains type, statut and contexte
});

EventDispatcher::off('auth.login'); // remove all listeners
```

Core events and payload:

| Event | Payload |
|---|---|
| `auth.login` | authenticated user object |
| `auth.login.failed` | submitted identifier (string) |
| `http.error` | `array{type: string, statut: int, contexte: array}` |

Methods: `on()`, `off()`, `dispatch()`, `ecouteurs()`,
`reinitialiser()`. A listener that throws is ignored so it does not block the
others. There is no automatic module boot hook yet: register listeners in
`app/Common.php` (customizable zone) or in a service explicitly called by the
application.

## 4. 1.3 extension points

| Point | Behaviour |
|---|---|
| Dictionaries | `Language` merges `AppLanguage::TRADUCTIONS` and active module dictionaries |
| Views | `vue('messagerie/index')` looks in `app/Views/` then in the module (`index_vue.php`, `index.php`) |
| Controllers | `BaseControllers::go()` resolves the class through the registry before `App\Controllers\...` |
| Models | module models live in `src/Models/` and extend `App\Models\BaseModels` |
| Migrations | `php mabika module:migrate [name]` (group `module:{name}`) |
| Assets | `public/assets/modules/{name}/`, published by `module:install` / `module:update` |
| Styles | declared `styles` linked by `header.php` when the published file exists |
| Scripts | declared `scripts` published and exposed by `Registre::scripts()` (link from a view) |
| Menu | `app/Views/includes/menus.php` loops over module entries |
| Access | `acces_non_admin: true` opens module routes to non-admin accounts |
| Events | `App\Extras\EventDispatcher`: `on()`, `off()`, `dispatch()`; events `auth.login`, `auth.login.failed`, `http.error` |

## 5. Commands

```bash
php mabika module:list              # list active modules
php mabika module:check             # validate manifests and dictionaries
php mabika module:install {name}    # publish module assets
php mabika module:update {name}     # republish assets after an update
php mabika module:migrate [name]    # run module migrations (one or all)
php mabika module:remove {name}     # delete published assets
php mabika create module:nom        # scaffold a new module
```

## 6. Module discovery and configuration

- Installed Composer packages of type `mabdjulu-module`
  (`vendor/composer/installed.json`): automatic discovery.
- `app/Modules.php` (customizable zone):
  - `chemins`: absolute or relative paths of other modules present on disk
    (development modules);
  - `desactiver`: list of module names to hide without uninstalling them.

```php
return [
    'chemins' => [
        dirname(__DIR__) . '/modules/utilisateurs',
    ],
    'desactiver' => [],
];
```

## 7. Security and integration rules

- CSRF token in every mutating module form (`le__csrf`) and `X-CSRF-Token`
  header for HTMX. Do not disable the CSRF middleware.
- Route by segments (`/module/method/param`), never require a query string.
- Use `MyQueryPerso3` with bound parameters; a module does not add an ORM.
- Do not modify `app/Perso/`: the module lives in its own package and
  integrates through the extension points above.
- Never publish secrets or user files under
  `public/assets/modules/{name}/`; uploads belong in `writable/`.
- Install only trusted modules: they run in the application process with the
  same privileges as the application itself.
- In FrankenPHP worker mode, restart workers after any module, manifest or
  `app/Modules.php` change.

See also [ARCHITECTURE.md](ARCHITECTURE.md), [ADR.md](ADR.md) and the
[French version](../../docs/MODULES.md).
