# app/Extras

Dossier réservé aux **briques transverses du framework** qu'une application
développée sur MabDJULU peut utiliser ou étendre : services, contrats,
adaptateurs, événements, collecteurs.

## Pourquoi ce dossier ?

Le dossier `app/Perso/` contient le CORE du framework : aucun nouveau fichier ne
doit y être créé. Lorsqu'une application a besoin d'une fonctionnalité qui
ressemble à du framework (helper global, service transverse, trait, adaptateur),
on la place ici plutôt que dans `app/Perso/`.

## Ce qui ne va PAS ici

- Les contrôleurs : `app/Controllers/` (le routeur résout aussi les contrôleurs
  des modules actifs).
- Les modèles : `app/Models/` (les modèles de module vivent dans leur
  `src/Models/`).
- Les vues et fragments : `app/Views/`.
- Les assets : `public/assets/`.
- Les fonctions globales légères : `app/Common.php`, zone personnalisable.
- La configuration des modules : `app/Modules.php`.

## Zones personnalisables

Ces fichiers/dossiers initiaux sont **modifiables** :

| Zone | Rôle |
|---|---|
| `app/AppConfigurations.php` | Routes publiques, alias, verbes, CSRF, middlewares, rôles, permissions, préférences. |
| `app/AppLanguage.php` | Dictionnaire français/anglais des clés de l'application. |
| `app/Common.php` | Master helper : fonctions procédurales globales ; point d'enregistrement des écouteurs d'événements. |
| `app/Modules.php` | Configuration des modules : `chemins` (modules locaux) et `desactiver`. |
| `app/Views/includes/**` | `header.php`, `footer.php`, `menus.php`, fragments partagés. |
| `app/Database/Migrations/**` | Migrations propres à l'application. |
| `public/assets/**` | `css/`, `js/`, `images/`, assets publiés des modules sous `modules/`. |

Partout ailleurs, un fichier initial du framework ne se modifie pas et ne se
supprime pas.

## Organisation de `app/Extras/`

| Dossier / fichier | Contenu |
|---|---|
| `Services/` | `Conteneur` (instances paresseuses, liaisons d'interfaces), `Echappeur`, `Formatteur`, `Periode`, `ValidationResult`, `TranslatorInterface`. |
| `Auth/` | `AuthInterface`, `AuthService`, `AuthorizationService`, `UserProviderInterface`. |
| `Cache/` | `CacheInterface`, `CacheRedis`, `RedisClient`, `RedisClientInterface`. |
| `Config/` | `RuntimeContext` (chemins de bases et variables d'environnement). |
| `Database/` | `DatabaseInterface`, `PdoDatabase`, grammaires SQL (`MysqlGrammar`, `SqliteGrammar`, `PgsqlGrammar`), `Identifier`, `PreparedStatementCache`, builders. |
| `Http/` | `ErreurPage`, `FileRateLimiter`, `RateLimiterInterface`, `RouteContextInterface`, `MiddlewareInterface`, et ponts `Psr/`. |
| `Logging/` | `LoggerInterface`, `LogsPersoLogger`. |
| `Security/` | `CryptageAes` (AES-256-GCM, rotation de clé via `DB_CRYPT_KEY_OLD`). |
| `Storage/` | `StorageInterface`, `LocalStorage` (clé relative, anti-traversée). |
| `EventDispatcher.php` | Dispatcheur d'événements : `on()`, `off()`, `dispatch()`, `ecouteurs()`, `reinitialiser()` ; événements cœur `auth.login`, `auth.login.failed`, `http.error`. |

Les fonctions globales correspondantes ne sont qu'une façade : `escape()`,
`formatMil()`, `montant()`, etc. délèguent au service via `service(...)`.

Les outils propres à une application (par exemple l'ancienne commande
`slugs:convert`) vivent dans `app/Database/Tools/`, jamais dans le CORE.

## Règles

- Ne jamais modifier ni supprimer un fichier initial hors zones personnalisables.
- Les nouveaux fichiers créés ici peuvent être supprimés librement.
- Espace de noms cohérent : `App\Extras\Services\...`,
  `App\Extras\Http\...`, etc. Le mapping PSR-4 `App\` vers `app/` les charge
  automatiquement.
- Tout formulaire POST doit contenir le jeton CSRF (`session()->csrfToken()`
  dans `le__csrf`, ou en-tête `X-CSRF-Token` pour HTMX).
- Privilégier le Query Builder `MyQueryPerso3` et les segments d'URL (jamais de
  query string obligatoire).
- Les modules externes s'intègrent par `app/Modules.php` et les points
  d'extension documentés dans `docs/MODULES.md`, jamais en modifiant le CORE.
