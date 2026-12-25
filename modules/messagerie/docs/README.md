# Module Messagerie v2 (MabDJULU 1.3)

Fil de messages partagé : formulaire Bootstrap 5, mise à jour par HTMX,
dictionnaire FR/EN, migration et entrée de menu.

## Installation

```bash
composer config repositories.messagerie path modules/messagerie
composer require mabdjulu/messagerie
php mabika module:check
php mabika module:install messagerie
php mabika module:migrate messagerie
```

Route : `/messagerie/index`. Le menu affiche « Messagerie » quand l'utilisateur
est connecté (ou quand `PAGE_LOGIN=false`).

## Contenu du paquet

| Élément | Chemin | Rôle |
|---|---|---|
| Manifeste | `composer.json` (`extra.mabdjulu.module`) | nom, version, contrôleurs, vues, dictionnaire, migrations, assets |
| Contrôleur | `src/Controllers/Messagerie.php` | page, fragment, envoi, suppression |
| Modèle | `src/Models/Message.php` | Query Builder `MyQueryPerso3` |
| Vues | `views/index_vue.php`, `views/liste_vue.php` | Bootstrap 5 + HTMX |
| Dictionnaire | `dictionnaire.php` | clés `messagerie_*`, FR et EN |
| Migration | `migrations/CreateMessagesTable.php` | table `messages` |
| Assets | `assets/css/messagerie.css` | publiés dans `public/assets/modules/messagerie/` |

## Règles respectées

- Aucun fichier du CORE n'est modifié par le module.
- Jeton CSRF dans chaque formulaire mutant (`le__csrf`) et en-tête
  `X-CSRF-Token` accepté par le middleware pour HTMX.
- Segments d'URL, jamais de query string.
- Pas de npm ni de bundler : Bootstrap 5, HTMX et CSS uniquement.

## Désinstallation

```bash
php mabika module:remove messagerie
composer remove mabdjulu/messagerie
```
