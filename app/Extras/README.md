# app/Extras

Dossier réservé aux **fichiers de framework supplémentaires** qu'une application
développée sur MabDJULU peut exiger : helpers, services, traits, classes
transverses, collectors, etc.

## Pourquoi ce dossier ?

Le dossier `app/Perso/` contient le CORE du framework : aucun nouveau fichier ne
doit y être créé. Lorsqu'une application a besoin d'une fonctionnalité qui
ressemble à du framework (un helper global, un service transverse, un trait), on
la place ici plutôt que dans `app/Perso/`.

## Ce qui ne va PAS ici

- Les contrôleurs : `app/Controllers/` (le routeur CORE n'instancie que
  `App\Controllers\...`).
- Les modèles : `app/Models/`.
- Les vues et fragments : `app/Views/`.
- Les assets : `public/assets/`.
- Les fonctions globales légères : `app/Common.php`, zone personnalisable prévue
  pour cela.

## Zones personnalisables

Ces fichiers/dossiers initiaux sont **modifiables** :

| Zone | Rôle |
|---|---|
| `app/AppConfigurations.php` | Configuration des URL : routes publiques, alias, actions interdites, filtres. |
| `app/Common.php` | Master helper : fonctions procédurales globales. |
| `app/Views/includes/**` | `header.php`, `footer.php`, `menus.php`, fragments partagés. |
| `app/Database/Migrations/**` | Migrations propres à l'application. |
| `public/assets/**` | `css/`, `js/`, `images/`, `plugins/`, `uploads/`, `vendors/`. |

Partout ailleurs, un fichier initial du framework ne se modifie pas et ne se
supprime pas.

## Organisation de `app/Extras/`

| Dossier | Contenu |
|---|---|
| `Services/` | `Conteneur` (instances paresseuses), `Echappeur` (échappement HTML), `Formatteur` (nombres, montants, dates), `Periode` (période configurable). |
| `Cache/` | `RedisClientInterface`, `RedisClient` (RESP en PHP pur), `CacheRedis` (même API que `CachePerso`, activé par `CACHE_DRIVER=redis`). |
| `Security/` | `CryptageAes` (AES-256-GCM, rotation de clé via `DB_CRYPT_KEY_OLD`). |
| `Http/` | `ErreurPage` (pages 403/404/415/500 : message public neutre, détails en développement). |

Les fonctions globales correspondantes ne sont qu'une façade : `escape()`,
`formatMil()`, `montant()`… délèguent au service via `service(...)`.

Les outils propres à une application (par exemple l'ancienne commande
`slugs:convert`) vivent dans `app/Database/Tools/`, jamais dans le CORE.

## Règles

- Ne jamais modifier ni supprimer un fichier initial hors zones personnalisables.
- Les nouveaux fichiers créés ici peuvent être supprimés librement.
- Espace de noms cohérent : `App\Extras\Helpers\...`, `App\Extras\Services\...`,
  etc. Le mapping PSR-4 `App\` vers `app/` les charge automatiquement.
- Tout formulaire POST doit contenir le jeton CSRF (`session()->csrfToken()`
  dans `le__csrf`).
- Privilégier le Query Builder `MyQueryPerso3` et les segments d'URL (jamais de
  query string).