# Modules MabDJULU 1.3 (kit v2)

Un module est un paquet Composer de type `mabdjulu-module`. Il est développé
avec MabDJULU (contrôleurs, modèles, vues, `laLang()`, migrations, events) et
publié sur Packagist. L'application hôte l'ajoute par `composer require`, puis
par des commandes explicites `php mabika module:*`.

Aucun plugin Composer n'exécute de code à l'installation. Un module ne modifie
jamais le CORE (`app/Perso/`) ni les fichiers initiaux du framework.

Exemples de modules publics : `mabdjulu/mabjulu-utilisateurs`,
`mabdjulu/mabjulu-blog`, `mabdjulu/mabjulu-messagerie`.

## 1. Priorités d'interface

- **Bootstrap 5** : grille, cartes, formulaires, tableaux, modales.
- **HTMX** : les actions renvoient des fragments HTML (`hx-get`, `hx-post`,
  `hx-target`). Script présent : `public/assets/js/htmx.min.js`.
- **CSS** : `public/assets/modules/{nom}/css/...` ; aucun npm, aucun bundler.
- Le jeton CSRF reste obligatoire : champ `le__csrf` dans le formulaire, ou
  en-tête `X-CSRF-Token` pour HTMX.

## 2. Intégrer un module dans une application

### 2.1 Installer le paquet

```bash
composer require mabdjulu/mabjulu-utilisateurs
```

Un paquet installé de type `mabdjulu-module` est détecté automatiquement via
`vendor/composer/installed.json` : aucune entrée dans `app/Modules.php` n'est
nécessaire. La dépendance `mabdjulu/module-kit` est installée avec le module.

### 2.2 Vérifier la découverte et le manifeste

```bash
php mabika module:list
php mabika module:check
```

`module:check` contrôle les manifestes, les namespaces de contrôleurs, les
dictionnaires (préfixe `{nom}_`, FR et EN non vides), les clés de menu et
l'absence de doublons entre modules. Corrigez les erreurs signalées avant
d'aller plus loin.

### 2.3 Publier les assets

```bash
php mabika module:install utilisateurs
# après une mise à jour du paquet :
php mabika module:update utilisateurs
```

Les fichiers du dossier `assets/` du module sont copiés dans
`public/assets/modules/{nom}/`. Les feuilles déclarées dans `styles` sont
liées automatiquement par `app/Views/includes/header.php` lorsqu'elles
existent. Les fichiers déclarés dans `scripts` sont publiés au même endroit et
exposés par `Registre::scripts()` ; liez-les dans une vue du module ou dans un
fragment personnalisé de `app/Views/includes/` avec `$app->assets(...)`.

### 2.4 Appliquer les migrations du module

```bash
php mabika module:migrate utilisateurs
# ou tous les modules actifs :
php mabika module:migrate
```

Les migrations du module vivent dans son dossier `migrations/` (namespace
`{namespace du module}Migrations`). Elles sont enregistrées dans la table
`migrations` sous le groupe `module:{nom}`. Sauvegardez la base avant toute
migration (`php mabika db:backup`).

### 2.5 Routes, menu et accès

Le routeur résout un contrôleur de module par la clé déclarée dans
`controleurs`. Par exemple `/utilisateurs/index`, `/blog/index`,
`/messagerie/index`. Aucune table de routes explicite n'est à créer.

Les entrées de `menu` sont ajoutées automatiquement au menu des utilisateurs
connectés. Le champ `permission` est déclaratif : le contrôleur du module doit
vérifier les droits avec les helpers du framework (`refuserSiNonAdmin()`,
`exigerPermission('blog_ecrire')`, etc.). Pour accorder des permissions de
module à des rôles, ajoutez-les dans `AppConfigurations::ROLES_PERMISSIONS`.

`acces_non_admin: true` ouvre les routes du module aux comptes non
administrateurs ; à `false` (valeur par défaut), seuls les administrateurs
passent le contrôle du pipeline. Avec `PAGE_LOGIN = false`, aucune session
utilisateur n'est exigée et les rôles ne sont pas contrôlés par le pipeline.

### 2.6 Dictionnaires, vues et modèles

- `laLang('utilisateurs_titre')` lit le dictionnaire du module fusionné avec
  `AppLanguage::TRADUCTIONS`. Les clés de l'application gardent la priorité.
- `vue('blog/index')` cherche d'abord dans `app/Views/`, puis dans le module
  (`index_vue.php` puis `index.php`).
- Les modèles du module vivent dans `src/Models/`, étendent
  `App\Models\BaseModels` et utilisent `MyQueryPerso3`.
- Les vues du module peuvent appeler `viewsAll('blog/index', [...])` pour
  réutiliser le chrome de l'application (header, menu, footer).

### 2.7 Désactiver ou désinstaller

Pour masquer un module sans le désinstaller, ajoutez son nom dans
`app/Modules.php` :

```php
return [
    'chemins' => [],
    'desactiver' => ['messagerie'],
];
```

Pour le retirer complètement :

```bash
php mabika module:remove messagerie
composer remove mabdjulu/mabjulu-messagerie
```

`module:remove` supprime uniquement les assets publiés dans
`public/assets/modules/{nom}/`. Les tables et données créées par les migrations
restent en base : faites une sauvegarde avant toute suppression manuelle.

### 2.8 Développer et intégrer un module local

Générez un squelette :

```bash
php mabika create module:nom
```

Le scaffold crée `modules/{nom}/` avec `composer.json`, un contrôleur, un
dossier `src/Models/`, une vue, un dictionnaire, un CSS, les dossiers
`migrations/` et la documentation FR/EN. Pour que les classes du module soient
autoloadées, le plus simple est de l'installer via un dépôt Composer path :

```bash
composer config repositories.{nom} path modules/{nom}
composer require mabdjulu/{nom}:@dev
php mabika module:check
php mabika module:install {nom}
php mabika module:migrate {nom}
```

Vous pouvez aussi déclarer le chemin dans `app/Modules.php` (`chemins`) et
ajouter le mapping PSR-4 du module dans `composer.json` de l'application, puis
lancer `composer dump-autoload`. Après une modification du manifeste, des
vues, des dictionnaires ou de la configuration, videz les caches OPcache le cas
échéant et redémarrez les workers FrankenPHP.

## 3. Écrire un module

### 3.1 Manifeste (`composer.json` du paquet)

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

Règles vérifiées par `php mabika module:check` :

- nom en minuscules (`a-z`, `0-9`, tirets) ; version `x.y.z` ;
- `framework` compatible avec MabDJULU 1.3 (`^1.3`, `>=1.3`, `1.3.*`) ;
- chaque contrôleur est dans le namespace du module ;
- dictionnaire : clés préfixées par `{nom}_`, FR et EN non vides ;
- chaque clé de menu existe dans le dictionnaire ;
- chemins contenus dans le dossier du module ;
- pas de clé de contrôleur ou de clé de dictionnaire déclarée par deux modules.

### 3.2 Dictionnaires jumelés FR/EN

Le module fournit `dictionnaire.php` au format du framework :

```php
return [
    'messagerie_titre' => ['Messagerie', 'Messaging'],
];
```

- `laLang('messagerie_titre')` lit le dictionnaire du module.
- Les clés de l'application (`AppLanguage::TRADUCTIONS`) gardent la priorité.
- `TranslatorInterface::ajouterDictionnaire()` ajoute des traductions sans
  écraser l'existant.
- La documentation du module existe en français (`docs/README.md`) et en
  anglais (`docs/en/README.md`).

### 3.3 Arborescence type d'un module

```
modules/{nom}/
  composer.json          manifeste extra.mabdjulu.module
  dictionnaire.php       clés {nom}_* => [FR, EN]
  src/Controllers/       contrôleurs (namespace du module)
  src/Models/            modèles étendant BaseModels
  src/Services/          services propres au module (facultatif)
  views/                 vues *_vue.php / *.php
  migrations/            migrations du module
  assets/css/            feuilles publiées
  assets/js/             scripts publiés
  docs/README.md         documentation française du module
  docs/en/README.md      documentation anglaise du module
```

### 3.4 Événements

Le dispatcheur `App\Extras\EventDispatcher` permet à une application ou à un
module de réagir aux événements du framework sans modifier le CORE :

```php
use App\Extras\EventDispatcher;

EventDispatcher::on('auth.login', static function (object $utilisateur): void {
    // journaliser la connexion, mettre à jour une statistique...
});

EventDispatcher::on('http.error', static function (array $charge): void {
    // $charge contient type, statut et contexte
});

EventDispatcher::off('auth.login'); // retire tous les écouteurs
```

Événements cœur et charge transmise :

| Événement | Charge |
|---|---|
| `auth.login` | objet utilisateur authentifié |
| `auth.login.failed` | identifiant saisi (chaîne) |
| `http.error` | `array{type: string, statut: int, contexte: array}` |

Méthodes : `on()`, `off()`, `dispatch()`, `ecouteurs()`,
`reinitialiser()`. Un écouteur qui lève une exception est ignoré pour ne pas
bloquer les autres. Il n'existe pas encore de hook de démarrage automatique de
module : enregistrez les écouteurs dans `app/Common.php` (zone personnalisable)
ou dans un service appelé explicitement par l'application.

## 4. Points d'extension 1.3

| Point | Fonctionnement |
|---|---|
| Dictionnaires | `Language` fusionne `AppLanguage::TRADUCTIONS` et les dictionnaires des modules actifs |
| Vues | `vue('messagerie/index')` cherche `app/Views/` puis le module (`index_vue.php`, `index.php`) |
| Contrôleurs | `BaseControllers::go()` résout la classe via le registre avant `App\Controllers\...` |
| Modèles | les modèles du module vont dans `src/Models/` et étendent `App\Models\BaseModels` |
| Migrations | `php mabika module:migrate [nom]` (groupe `module:{nom}`) |
| Assets | `public/assets/modules/{nom}/`, publiés par `module:install` / `module:update` |
| Styles | `styles` déclarés liés par `header.php` si le fichier publié existe |
| Scripts | `scripts` publiés et exposés par `Registre::scripts()` (à lier dans une vue) |
| Menu | `app/Views/includes/menus.php` boucle sur les entrées des modules |
| Accès | `acces_non_admin: true` ouvre les routes du module aux comptes non administrateurs |
| Événements | `App\Extras\EventDispatcher` : `on()`, `off()`, `dispatch()` ; événements `auth.login`, `auth.login.failed`, `http.error` |

## 5. Commandes

```bash
php mabika module:list              # lister les modules actifs
php mabika module:check             # vérifier manifestes et dictionnaires
php mabika module:install {nom}     # publier les assets du module
php mabika module:update {nom}      # republier les assets après mise à jour
php mabika module:migrate [nom]     # appliquer les migrations (module ou tous)
php mabika module:remove {nom}      # retirer les assets publiés
php mabika create module:nom        # générer un nouveau module (scaffolding)
```

## 6. Découverte et configuration des modules

- Paquets Composer installés de type `mabdjulu-module`
  (`vendor/composer/installed.json`) : détection automatique.
- `app/Modules.php` (zone personnalisable) :
  - `chemins` : chemins absolus ou relatifs d'autres modules présents sur
    disque (modules en développement) ;
  - `desactiver` : liste de noms de modules à masquer sans les désinstaller.

```php
return [
    'chemins' => [
        dirname(__DIR__) . '/modules/utilisateurs',
    ],
    'desactiver' => [],
];
```

## 7. Sécurité et règles d'intégration

- Jeton CSRF dans chaque formulaire mutant du module (`le__csrf`) et en-tête
  `X-CSRF-Token` pour HTMX. Ne désactivez pas le middleware CSRF.
- Routez par segments (`/module/methode/param`), jamais par query string
  obligatoire.
- Utilisez `MyQueryPerso3` avec paramètres liés ; un module n'ajoute pas d'ORM.
- Ne modifiez pas `app/Perso/` : le module vit dans son propre paquet et
  s'intègre par les points d'extension ci-dessus.
- Ne publiez jamais de secrets ni de fichiers utilisateur dans
  `public/assets/modules/{nom}/` ; les téléversements vont dans `writable/`.
- Installez uniquement des modules de confiance : ils s'exécutent dans le
  processus de l'application avec les mêmes droits que celle-ci.
- En mode worker FrankenPHP, redémarrez les workers après toute modification de
  module, de configuration `app/Modules.php` ou de manifeste.

Voir aussi [ARCHITECTURE.md](ARCHITECTURE.md), [ADR.md](ADR.md) et
[Documentation anglaise](en/MODULES.md).
