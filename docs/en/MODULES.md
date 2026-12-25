# MabDJULU 1.3 modules (kit v2)

A module is a Composer package of type `mabdjulu-module`. It is built with
MabDJULU (controllers, models, views, `laLang()`, migrations) and published on
Packagist. An application adds it with `composer require`, then with an explicit
`php mabika module:*` command.

No Composer plugin runs code at install time.

## 1. Interface priorities

- **Bootstrap 5**: grid, cards, forms, tables, modals.
- **HTMX**: actions return HTML fragments (`hx-get`, `hx-post`, `hx-target`).
  Script shipped: `public/assets/js/htmx.min.js`.
- **CSS**: `public/assets/modules/{name}/css/...`; no npm, no bundler.
- The CSRF token stays mandatory: `le__csrf` field or `X-CSRF-Token` header
  for HTMX.

## 2. Manifest (package `composer.json`)

```json
{
    "name": "mabdjulu/messagerie",
    "version": "2.0.0",
    "type": "mabdjulu-module",
    "autoload": {
        "psr-4": { "MabDJULU\\Modules\\Messagerie\\": "src/" }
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
- paths stay inside the module folder.

## 3. Paired FR/EN dictionaries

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

## 4. 1.3 extension points

| Point | Behaviour |
|---|---|
| Dictionaries | `Language` merges `AppLanguage::TRADUCTIONS` and active module dictionaries |
| Views | `vue('messagerie/index')` looks in `app/Views/` then in the module (`index_vue.php`, `index.php`) |
| Controllers | `BaseControllers::go()` resolves the class through the registry before `App\Controllers\...` |
| Migrations | `php mabika module:migrate [name]` (group `module:{name}`) |
| Assets | `public/assets/modules/{name}/`, published by `module:install` / `module:update` |
| Menu | `app/Views/includes/menus.php` loops over module entries |
| Access | `acces_non_admin: true` opens the module routes to non-admin accounts |
| CSS/JS | declared `styles` and `scripts` are linked by `header.php` when published files exist |

## 5. Commands

```bash
php mabika module:list
php mabika module:check
php mabika module:install messagerie
php mabika module:update messagerie
php mabika module:migrate messagerie
php mabika module:remove messagerie
```

## 6. Module discovery

- Installed Composer packages of type `mabdjulu-module` (`vendor/composer/installed.json`).
- `app/Modules.php` (customizable zone): `chemins` for a development module,
  `desactiver` to hide one without uninstalling it.

## 7. Pilot module: `mabdjulu/messagerie` v2

See `modules/messagerie/` in this repository: controller, `MyQueryPerso3`
model, Bootstrap 5 + HTMX views, FR/EN dictionary, `messages` migration, CSS
assets and bilingual documentation.
