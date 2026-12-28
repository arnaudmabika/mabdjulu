# mabdjulu/module-kit v2

Kit de modules pour **MabDJULU 1.3**.

## Contenu

- Manifeste dans le `composer.json` du module : `extra.mabdjulu.module`
  (paquet de type `mabdjulu-module`).
- `MabDJULU\ModuleKit\Module` : lecture et validation du manifeste
  (nom, version, contrainte `framework`, namespace, contrôleurs, vues,
  dictionnaire, migrations, assets, menu, permissions, styles, scripts,
  `acces_non_admin`).
- `MabDJULU\ModuleKit\Registre` : découverte des modules actifs depuis
  `vendor/composer/installed.json` et `app/Modules.php` (`chemins`,
  `desactiver`), résolution des vues et contrôleurs, dictionnaires fusionnés,
  menu, styles/scripts, migrations, publication des assets.
- `MabDJULU\ModuleKit\CliModules` : commandes `module:list`, `module:check`,
  `module:install`, `module:update`, `module:remove`.
- `MabDJULU\ModuleKit\ErreurModule` : erreurs de manifeste ou de module.

## Commandes

```bash
php mabika module:list              # modules actifs
php mabika module:check             # manifestes et dictionnaires
php mabika module:install {nom}     # publie les assets dans public/assets/modules/{nom}
php mabika module:update {nom}      # republie les assets
php mabika module:remove {nom}      # retire les assets publiés
php mabika module:migrate [nom]     # migrations du module (groupe module:{nom})
php mabika create module:nom        # squelette de module local
```

## Intégration

- Dictionnaires : format `'cle' => [FR, EN]`, clés préfixées par le nom du
  module (`messagerie_...`), chargés par `laLang()` ; les clés de
  l'application gardent la priorité.
- Vues : `vue('nom/chemin')` cherche dans `app/Views/` puis dans le module
  (`chemin_vue.php` ou `chemin.php`).
- Contrôleurs : `BaseControllers::go()` résout la clé du manifeste avant
  `App\Controllers\...`.
- Modèles : convention `src/Models/` (extends `BaseModels`).
- Assets : publiés dans `public/assets/modules/{nom}/` ; les styles déclarés
  sont liés par `header.php`, les scripts sont exposés par
  `Registre::scripts()`.
- Accès : `acces_non_admin` ouvre les routes du module aux non-administrateurs.
- Événements : `App\Extras\EventDispatcher` (`on`, `off`, `dispatch`).

Guide complet : `docs/MODULES.md` (français) et `docs/en/MODULES.md`
(anglais) du framework MabDJULU.
