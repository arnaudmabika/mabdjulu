# Messaging module v2 (MabDJULU 1.3)

Shared message thread: Bootstrap 5 form, HTMX updates, FR/EN dictionary,
migration and menu entry.

## Installation

```bash
composer config repositories.messagerie path modules/messagerie
composer require mabdjulu/messagerie
php mabika module:check
php mabika module:install messagerie
php mabika module:migrate messagerie
```

Route: `/messagerie/index`. The menu shows “Messagerie” when the user is signed
in (or when `PAGE_LOGIN=false`).

## Package contents

| Item | Path | Role |
|---|---|---|
| Manifest | `composer.json` (`extra.mabdjulu.module`) | name, version, controllers, views, dictionary, migrations, assets |
| Controller | `src/Controllers/Messagerie.php` | page, fragment, create, delete |
| Model | `src/Models/Message.php` | `MyQueryPerso3` query builder |
| Views | `views/index_vue.php`, `views/liste_vue.php` | Bootstrap 5 + HTMX |
| Dictionary | `dictionnaire.php` | `messagerie_*` keys, FR and EN |
| Migration | `migrations/CreateMessagesTable.php` | `messages` table |
| Assets | `assets/css/messagerie.css` | published to `public/assets/modules/messagerie/` |

## Rules followed

- No CORE file is changed by the module.
- CSRF token in every mutating form (`le__csrf`); the `X-CSRF-Token` header is
  accepted by the middleware for HTMX.
- URL segments only, never a query string.
- No npm, no bundler: Bootstrap 5, HTMX and CSS only.

## Uninstall

```bash
php mabika module:remove messagerie
composer remove mabdjulu/messagerie
```
