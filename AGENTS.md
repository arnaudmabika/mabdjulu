# Règles obligatoires — projet MabDJULU

Ce fichier est lu automatiquement par les agents IA. **Ces règles sont
impératives.** En cas de doute, s'arrêter et demander à l'utilisateur plutôt
que de contourner une règle.

## Vocabulaire

- **Fichier initial** : fichier présent avant votre intervention. Il appartient
  au framework : ne pas le modifier, ne pas le supprimer — sauf s'il se trouve
  dans une **zone personnalisable**.
- **Nouveau fichier** : fichier créé pour une application développée sur
  MabDJULU. Il peut être supprimé librement.
- **CORE** : `app/Perso/`. Moteur du framework (routeur, query builder,
  middlewares, sessions, configuration, helpers globaux). Aucun nouveau fichier
  n'y est créé, aucun fichier n'y est modifié ou supprimé, sauf l'exception
  documentée à la section 4 (`AddUsersPreferences.php`).
- **Zone personnalisable** : fichier ou dossier initial explicitement prévu
  pour être édité par le développeur. Les fichiers initiaux y sont modifiables.
- `app/Extras/` reçoit les classes transverses du framework (services, cache,
  sécurité, HTTP).

## Zones personnalisables

| Zone | Rôle |
|---|---|
| `app/AppConfigurations.php` | Routes publiques, alias de segments, verbes, CSRF, middlewares, accès. |
| `app/AppLanguage.php` | Dictionnaire FR/EN : `App\AppLanguage::TRADUCTIONS`, lu par `laLang()`. |
| `app/Common.php` | « Master helper » : fonctions procédurales globales. |
| `app/Views/includes/**` | Chrome de l'interface : `header.php`, `footer.php`, `menus.php`. |
| `app/Database/Migrations/**` | Migrations propres à l'application. |
| `public/assets/**` | Assets statiques : `css/`, `js/`, `images/`. |

Dans ces zones, modifier un fichier initial est autorisé. En dehors, tout fichier
initial est en lecture seule.

## 1. CSRF sur tous les formulaires mutants

- Tout formulaire `POST`, `PUT`, `PATCH` ou `DELETE` contient le jeton CSRF :
  champ caché `le__csrf` avec `session()->csrfToken()`, ou en-tête
  `X-CSRF-Token` pour AJAX/htmx.
- Ne jamais désactiver le middleware CSRF, ne jamais ignorer une réponse 419.
- `AppConfigurations::CSRF_EXEMPTIONS` est vide. Si une exemption semble
  nécessaire, s'arrêter et demander.

```php
<input type="hidden" name="le__csrf" value="<?= session()->csrfToken() ?>">
```

## 2. Query Builder MabDJULU en priorité

- Utiliser `MyQueryPerso3` : `select()`, `where()`, `and()`, `or()`, `insert()`,
  `update()`, `delete()`, `orderBy()`, `paginate()`, `execute()`.
- Ne pas interpoler de valeurs dans du SQL brut. Pour un cas complexe, utiliser
  `sqlLibre()` / `opere()` avec des paramètres liés.
- Ne pas ajouter d'ORM ni d'autre builder.

## 3. Segments d'URL, jamais de query string

- Routage par segments : `/controleur/methode/param1/param2`.
- Filtres de liste en segments : `/articles/q/foo/page/2`.
- Lire avec `routeur()->param(n)`, `lireSegmentsAssoc()` ou `etatListe()`.
- Construire les liens avec `routeur()->url()`, `href()` ou `baseUrl()`.
- Ne pas créer de table de routes explicite.

## 4. CORE et fichiers initiaux intouchables

**Interdit : ajouter, modifier ou supprimer** dans `app/Perso/**`.

**Exception explicite (validée le 15/12/2026)** :
`app/Perso/Database/Migrations/data/AddUsersPreferences.php` est modifié pour
ne rien faire si la table `users` n'existe pas encore. Cela permet à
`php mabika migrate` de réussir sur une base vide. Cette exception ne couvre
que ce fichier ; le reste de `app/Perso/**` reste intouchable.

**Interdit : modifier ou supprimer un fichier initial** hors zones
personnalisables. Notamment : contrôleurs, modèles et vues d'origine hors
`includes/`, `public/index.php`, `public/.htaccess`, `tests/bootstrap.php`,
`composer.json`, `composer.lock`, `php.ini`, `phpunit.xml`, `mabika`,
`.env.example`, `LICENSE`, `.gitignore`, `mabdjulu.html`, `mabdjulu.pdf`,
`README.md`, `AGENTS.md`.

## 5. Où créer les nouveaux fichiers

| Besoin | Dossier |
|---|---|
| Contrôleur routable | `app/Controllers/` |
| Modèle | `app/Models/` |
| Vue / fragment | `app/Views/` (fragments partagés : `app/Views/includes/`) |
| Classe transverse de framework | `app/Extras/` |
| Test | `tests/` |
| Asset | `public/assets/` |

Les espaces de noms suivent le dossier (`App\Controllers\...`,
`App\Models\...`, `App\Extras\...`). Le routeur n'instancie que
`App\Controllers\...`.

## Architecture à deux étages

- **Services** : `app/Extras/Services/` (`Conteneur`, `Echappeur`, `Formatteur`,
  `Periode`), `app/Extras/Cache/` (`RedisClient`, `CacheRedis`),
  `app/Extras/Security/` (`CryptageAes`), `app/Extras/Http/` (`ErreurPage`).
- **Façade mince** : les fonctions de `app/Perso/Communs.php` et
  `app/Common.php` délèguent à un service via `service(...)`.
- **Nouveau code** : utiliser `service(NomService::class)` ou l'injection.

## Assets et CSS

- Le **seul CSS présent** est `public/assets/css/theme.css`.
- Les vues ne doivent lier que des fichiers existants, avec une garde
  `is_file()` / `$assetExiste()` : `css/theme.css` dans `header.php`,
  `mbolo_vue.php` et `template_erreur.php`.
- Ne pas réintroduire de liens vers `vendors/styles/*`, `src/plugins/bootstrap/*`,
  `src/scripts/jquery.min.js` ou Font Awesome sans avoir ajouté les fichiers
  correspondants dans `public/assets/`.
- `header.php` garde le style de repli quand `vendors/styles/core.css` est absent : icônes texte dans le menu, quatre cartes sur une ligne (rangée `cartes-accueil` sans retour à la ligne dès 900 px ; à 990 px vérifié dans le navigateur), en-tête fixe.
- `public/index.php` sert les fichiers statiques existants en `php -S` et répond
  404 pour `/assets/*` absent.

## Erreurs et langue

- Les gabarits de `app/Views/erreurs/` passent par `App\Extras\Http\ErreurPage` :
  message neutre en production, détails techniques seulement si `APP_DEBUG=true`
  ou `APP_ENV=development`. Ne jamais réafficher un segment d'URL sans échappement.
- Tout nouveau texte affiché passe par `laLang('clé')` avec une entrée FR et EN
  dans `AppLanguage::TRADUCTIONS`.
- `APP_URL` doit correspondre à l'adresse ouverte (`http://127.0.0.1:8000` en
  développement).

## Vérification avant de terminer

```sh
php tools/lint.php
php vendor/bin/phpstan analyse --no-progress
php vendor/bin/phpunit --no-coverage
php mabika status
```

PHPStan niveau 8 couvre `app/Extras/`, `app/AppLanguage.php`,
`app/Perso/Language.php`, `app/Perso/ErreursPerso.php`,
`app/Perso/Communs.php`, `app/Perso/TraitsCommuns.php`,
`app/Controllers/BaseControllers.php`, `app/Controllers/Login.php`,
`app/Perso/RouteurPerso.php`, `tools/lint.php`
(`Common.php`, `Configs.php`, `Constantes.php` en `scanFiles`).
La CI GitHub Actions exécute lint, PHPStan et PHPUnit sur PHP 8.5.

Une modification qui casse la suite de tests, PHPStan ou le CLI doit être
corrigée avant toute réponse finale.

## Migrations

- Cœur (authentification) : `app/Perso/Database/Migrations/data/` — ne pas y
  ajouter de tables métier. Les migrations s'exécutent par ordre alphabétique ;
  `AddUsersPreferences` ne fait rien si `users` n'existe pas encore.

- Application : `app/Database/Migrations/`, namespace
  `App\Database\Migrations` (54 migrations présentes).
- Commandes : `php mabika migrate`, `php mabika app`, `php mabika all`,
  `php mabika status`, `php mabika rollbackapp`.

## Résumé express

| # | Règle |
|---|---|
| 1 | Jeton CSRF dans tous les formulaires et appels mutants |
| 2 | Query Builder MabDJULU avant SQL brut |
| 3 | Segments d'URL, jamais de query string |
| 4 | `app/Perso/**` intouchable, sauf exception documentée (`AddUsersPreferences.php`) ; fichiers initiaux protégés hors zones personnalisables |
| 5 | Nouveaux fichiers dans les dossiers habituels ; classes de framework dans `app/Extras/` |
| 6 | Logique dans les services, façade globale mince |
| 7 | Uniquement des assets présents (`css/theme.css` seul CSS) |
