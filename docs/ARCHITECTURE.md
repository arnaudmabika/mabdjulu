# Architecture et cycle de vie d'une requête

## Couches

1. **Point d'entrée** (`public/index.php`) : charge l'autoload, `Configs.php`,
   l'application et appelle `$app->run()`. En mode worker FrankenPHP,
   `public/worker.php` fait la même chose dans une boucle
   `frankenphp_handle_request()`.
2. **Routeur et pipeline HTTP** (`BaseControllers`) : résout le contrôleur et la
   méthode depuis les segments d'URL (sans query string), construit une
   `RequetePerso` et exécute les middlewares. Le contrôleur est cherché dans
   les modules actifs (`MabDJULU\ModuleKit\Registre`) avant
   `App\Controllers\...`.
3. **Middlewares** : `SecurityHeadersMiddleware`, `ThrottleMiddleware`,
   `CsrfMiddleware`, `AuthMiddleware`, etc. Ils préparent la réponse
   (`preparerHtml()`, `preparerJson()`, `preparerTexte()`) puis le pipeline
   appelle `ReponsePerso::envoyer()` une seule fois. `AuthMiddleware` lit le
   contexte via `RouteContextInterface` (implémenté par `BaseControllers`) et
   délègue la politique d'accès à `Extras\Auth\AuthorizationService`.
   `AuthMiddleware` n'est chargé que si `AppConfigurations::PAGE_LOGIN` vaut
   `true` ; à `false`, `/login` affiche l'accueil et aucune session utilisateur
   n'est exigée.
4. **Contrôleur** : valide les entrées (`FormValidationPerso::valider()` →
   `ValidationResult`), interroge les modèles / `MyQueryPerso3`, prépare les
   données et rend une vue.
5. **Vue** : HTML échappé ; les fragments réutilisables vivent dans
   `app/Views/includes/` (ex. `pagination.php`).

## Cycle de vie d'une requête

```
Requête HTTP
  → public/index.php (ou public/worker.php en mode worker)
  → Configs.php (constantes, runtime, session)
  → BaseControllers::run()
      → RequetePerso (méthode, chemin, segments, post, en-têtes)
      → MiddlewarePipeline
          → SecurityHeadersMiddleware
          → ThrottleMiddleware  (RateLimiterInterface)
          → CsrfMiddleware      (formulaires mutants)
          → AuthMiddleware      (routes protégées)
      → go() : action du contrôleur
      → ReponsePerso::envoyer() (émet un éventuel contenu tampon)
  → Réponse HTTP
```

En mode worker, après la réponse : session fermée, `ContexteExecution`,
`Conteneur`, compteurs de modèles et barre de debug réinitialisés, buffers
vidés.

## Services transverses (`app/Extras`)

| Contrat | Implémentation par défaut | Rôle |
|---|---|---|
| `Services\TranslatorInterface` | `Perso\Language` | traduction `laLang()` |
| `Cache\CacheInterface` | `Perso\CachePerso` | cache fichiers/tags/TTL |
| `Auth\AuthInterface` | `Extras\Auth\AuthService` | authentification neutre |
| `Http\RateLimiterInterface` | `Extras\Http\FileRateLimiter` | throttle fichier verrouillé |
| `Logging\LoggerInterface` | `Extras\Logging\LogsPersoLogger` | journal applicatif (adaptateur `LogsPerso`) |
| `Storage\StorageInterface` | `Extras\Storage\LocalStorage` | stockage de fichiers par clé relative (anti-traversée) |
| `Database\DatabaseInterface` | `Extras\Database\PdoDatabase` | accès PDO préparé (requête / exécution) |
| `Auth\AuthorizationService` | service concret | routes publiques, rôle admin, accès non-admin |
| `Http\MiddlewareInterface` | middlewares `app/Perso/Http` | pipeline HTTP |

Les contrats sont résolus par `service(Interface::class)` via
`Extras\Services\Conteneur`. On peut remplacer une implémentation avec
`Conteneur::definir()` ou `Conteneur::lier()`.

## Interopérabilité PSR (`app/Extras/Http/Psr`)

- **PSR-7 / PSR-17** : `PontPsr7` convertit `RequetePerso` ↔
  `ServerRequestInterface` ; `PontReponsePsr7` convertit `ReponsePerso` ↔
  `ResponseInterface`. Les fabriques sont celles de
  `Nyholm\Psr7\Factory\Psr17Factory` (PSR-17).
- **PSR-11** : `ConteneurPsr11` implémente `ContainerInterface` au-dessus de
  `Conteneur` et lève `ServiceIntrouvableException` ou `ServiceException`.
- **PSR-15** : `PontMiddlewarePsr15` expose un middleware MabDJULU comme
  middleware PSR-15 ; `PontGestionnairePsr15` transforme un callable
  `(RequetePerso, ReponsePerso)` en `RequestHandlerInterface`.

`ReponsePerso::contenu()` expose le contenu tamponné pour la conversion PSR.
Voir [docs/en/PSR.md](en/PSR.md).

## Modules externes (kit v2)

Un module est un paquet Composer `type: mabdjulu-module` avec un manifeste
`extra.mabdjulu.module`. Son intégration ne modifie ni le CORE ni les fichiers
initiaux :

```text
app/Modules.php (chemins, desactiver) + vendor/composer/installed.json
  → MabDJULU\ModuleKit\Registre (découverte et cache)
      → Module (validation du manifeste, chemins contenus dans le paquet)
  → points d'extension :
      Language          dictionnaires {nom}_* (FR/EN), priorité à l'application
      vue()             app/Views/ puis views du module (_vue.php, .php)
      BaseControllers   contrôleurs du module avant App\Controllers\...
      AuthorizationService  acces_non_admin
      menus.php         entrées de menu
      header.php        feuilles styles publiées
      mabika            migrations module:{nom}
      EventDispatcher   événements applicatifs et cœur
```

- **Découverte** : paquets installés de type `mabdjulu-module` et chemins de
  `app/Modules.php`. Un module invalide est signalé par `module:check` sans
  casser le registre.
- **Assets** : copiés par `module:install` / `module:update` vers
  `public/assets/modules/{nom}/` ; `header.php` lie les styles déclarés qui
  existent. Les scripts déclarés sont exposés par `Registre::scripts()` et
  publiés au même endroit.
- **Migrations** : dossier `migrations/` du module, namespace
  `{namespace du module}Migrations`, groupe `module:{nom}` ; commande
  `php mabika module:migrate [nom]`.
- **Modèles et services** : conventions `src/Models/` (extends `BaseModels`) et
  `src/Services/` ; ils utilisent le Query Builder `MyQueryPerso3`.
- **Événements** : `App\Extras\EventDispatcher` expose `on()`, `off()`,
  `dispatch()`, `ecouteurs()` et `reinitialiser()`. Événements cœur :
  `auth.login` (utilisateur authentifié), `auth.login.failed` (identifiant),
  `http.error` (`type`, `statut`, `contexte`). Un écouteur en erreur est ignoré.
- **Sécurité** : CSRF sur tous les formulaires mutants du module, segments
  d'URL, Query Builder ; aucun code exécuté par un plugin Composer à
  l'installation.

Guide complet : [MODULES.md](MODULES.md) et [docs/en/MODULES.md](en/MODULES.md).

## Base de données

- `MyQueryPerso3` construit les requêtes et choisit la grammaire adaptée au
  driver (`MysqlGrammar`, `SqliteGrammar`, `PgsqlGrammar`) via
  `SqlGrammarFactory` ; `toSql(?string $driver = null)` permet de générer le SQL
  pour un dialecte donné.
- Les identifiants (tables, colonnes) sont validés par
  `Extras\Database\Identifier`.
- Les statements préparés sont mémorisés par `PreparedStatementCache`.
- `Extras\Config\RuntimeContext` résout les chemins de bases : setter explicite
  → variables `TENANT_DB_PATH` / `TEMP_DB_FILE` → session de transition → repli.

## Seeders et fausses données

`App\Perso\FakerPerso` remplace la dépendance Composer `fakerphp/faker`.
C'est une classe unique, sans dépendance : elle utilise un générateur local
`Mt19937` (seed reproductible), accepte `fr_FR` et `en_US`, et expose
`unique()`, `name()`, `safeEmail()`, `text()`, `uuid()`, etc. `unique()`
s'applique à tous les générateurs aléatoires pour la prochaine valeur, puis se
désactive ; un appel non aléatoire ou invalide annule aussi l'état en attente.
`Seeder` en crée une instance dans `$this->faker` pour les seeders applicatifs.

## Configuration applicative

`app/AppConfigurations.php` centralise ce qui varie d'une application à l'autre :
- `PAGE_LOGIN` (`true` par défaut) pour activer ou couper la page de connexion ;
- `ROLES_HIERARCHIE`, `ROLES_PERMISSIONS` (dont le rôle `programmeur`) ;
- `PREFERENCES_UTILISATEUR` (mapping clé de session → colonne `users`) ;
- `ITEMS_PAR_PAGE`, `DEVISE_FORMAT_DEFAUT` ;
- `FOURNISSEUR_UTILISATEURS`, `CSRF_FIELD`, `CSRF_HEADER`, `CSRF_EXEMPTIONS`.

Le schéma `users` par défaut reste minimal : `id`, `username`, `email`,
`password`, `function`, `picture`, `validite`, `menu_reduit`, `created_at`,
`updated_at`. Les applications ajoutent leurs colonnes via leurs migrations.

## Performance

- Traducteur partagé via le conteneur (une seule instance par requête).
- Statements préparés en cache par SQL et paramètres de type.
- Logger `MyQueryPerso3` créé paresseusement (aucun coût si désactivé).
- `paginate()` compte via `countOptimise()` : le comptage retire ORDER BY,
  LIMIT et tri aléatoire.
- Mode worker FrankenPHP : chargement des classes et constantes une seule fois
  par worker ; voir [WORKER.md](WORKER.md).
- Test de performance anti-régression : `tests/PerformanceTest.php`.
- Pour profiler : collecteur de requêtes intégré à la barre de debug
  (`APP_DEBUG=true`), logs par canal via `logs('application')`.
