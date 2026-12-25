# Modules MabDJULU 1.3 (kit v2)

Un module est un paquet Composer de type `mabdjulu-module`. Il est développé
avec MabDJULU (contrôleurs, modèles, vues, `laLang()`, migrations) et publié
sur Packagist. L'application l'ajoute par `composer require`, puis par une
commande explicite `php mabika module:*`.

Aucun plugin Composer n'exécute de code à l'installation.

## 1. Priorités d'interface

- **Bootstrap 5** : grille, cartes, formulaires, tableaux, modales.
- **HTMX** : les actions renvoient des fragments HTML (`hx-get`, `hx-post`,
  `hx-target`). Script présent : `public/assets/js/htmx.min.js`.
- **CSS** : `public/assets/modules/{nom}/css/...` ; aucun npm, aucun bundler.
- Le jeton CSRF reste obligatoire : champ `le__csrf` dans le formulaire, ou
  en-tête `X-CSRF-Token` pour HTMX.

## 2. Manifeste (`composer.json` du paquet)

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

Règles vérifiées par `php mabika module:check` :

- nom en minuscules (`a-z`, `0-9`, tirets) ; version `x.y.z` ;
- `framework` compatible avec MabDJULU 1.3 (`^1.3`, `>=1.3`, `1.3.*`) ;
- chaque contrôleur est dans le namespace du module ;
- dictionnaire : clés préfixées par `{nom}_`, FR et EN non vides ;
- chaque clé de menu existe dans le dictionnaire ;
- chemins contenus dans le dossier du module.

## 3. Dictionnaires jumelés FR/EN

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

## 4. Points d'extension 1.3

| Point | Fonctionnement |
|---|---|
| Dictionnaires | `Language` fusionne `AppLanguage::TRADUCTIONS` et les dictionnaires des modules actifs |
| Vues | `vue('messagerie/index')` cherche `app/Views/` puis le module (`index_vue.php`, `index.php`) |
| Contrôleurs | `BaseControllers::go()` résout la classe via le registre avant `App\Controllers\...` |
| Migrations | `php mabika module:migrate [nom]` (groupe `module:{nom}`) |
| Assets | `public/assets/modules/{nom}/`, publiés par `module:install` / `module:update` |
| Menu | `app/Views/includes/menus.php` boucle sur les entrées des modules |
| Accès | `acces_non_admin: true` ouvre les routes du module aux comptes non administrateurs |
| Modèles | les modèles du module vont dans `src/Models/` (étendent `BaseModels`) |
| Événements | `App\Extras\EventDispatcher` : `on()`, `off()`, `dispatch()` ; événements cœur : `auth.login`, `auth.login.failed`, `http.error` |
| CSS/JS | `styles` et `scripts` déclarés sont liés par `header.php` si les fichiers publiés existent |

## 5. Commandes

```bash
php mabika module:list
php mabika module:check
php mabika module:install messagerie
php mabika module:update messagerie
php mabika module:migrate messagerie
php mabika module:remove messagerie
php mabika module:search [terme]   Chercher des modules sur Packagist
```

## 6. Découverte des modules

- Paquets Composer installés de type `mabdjulu-module` (`vendor/composer/installed.json`).
- `app/Modules.php` (zone personnalisable) : `chemins` pour un module en
  développement, `desactiver` pour en masquer un sans le désinstaller.

