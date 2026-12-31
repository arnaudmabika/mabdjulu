# MabDJULU 1.3

Framework PHP MVC léger et générique (PHP 8.2–8.6) : routage par segments,
middlewares (sécurité, CSRF, throttle, authentification), formulaire et
validation, Query Builder multi-dialecte, sessions, cache, logs, migrations,
CLI `mabika`, ponts PSR-7/11/15/17, mode worker FrankenPHP et modules externes
Composer (kit v2, Bootstrap 5 + HTMX + CSS, dictionnaires FR/EN). Voir
[docs/MODULES.md](docs/MODULES.md).

## Démarrage rapide

Installation dans un nouveau dossier :

```bash
composer create-project mabika/mabdjulu mon-blog
cd mon-blog
php mabika serve        # http://127.0.0.1:8000 (ou composer serve)
```

Ou par clonage direct du dépôt GitHub :

```bash
git clone https://github.com/arnaudmabika/mabdjulu.git mon-blog
cd mon-blog
composer install
php mabika init         # génère .env (secrets) et migre le cœur
php mabika serve        # http://127.0.0.1:8000 (ou composer serve)
```

Ou dans un dépôt existant :

```bash
composer install
php mabika init             # génère .env (secrets) et migre le cœur
php mabika status
php mabika serve        # http://127.0.0.1:8000 (ou composer serve)
```

## Intégration des modules

Les modules sont des paquets Composer `type: mabdjulu-module` (Bootstrap 5,
HTMX, CSS, dictionnaires FR/EN). Exemple avec le module Utilisateurs :

```bash
composer require mabdjulu/mabjulu-utilisateurs
php mabika module:list
php mabika module:check
php mabika module:install utilisateurs
php mabika module:migrate utilisateurs
```

Un module est détecté automatiquement ; `app/Modules.php` sert à déclarer des
modules locaux en développement (`chemins`) ou à en désactiver (`desactiver`).
Voir [docs/MODULES.md](docs/MODULES.md) (français) et
[docs/en/MODULES.md](docs/en/MODULES.md) (anglais).

## Vérifications

```bash
composer lint           # syntaxe PHP de tous les fichiers
composer analyse        # PHPStan niveau 8 sur app/
composer test           # PHPUnit
composer check          # lint + analyse + tests
```

L'analyse statique couvre l'ensemble de `app/` en niveau 8, cible PHP 8.2,
**sans baseline** : zéro erreur est exigée. Toute nouvelle erreur bloque la CI.

## Interopérabilité PSR

Dépendances runtime : `nyholm/psr7`, `psr/http-message`, `psr/http-factory`,
`psr/container`, `psr/http-server-handler`, `psr/http-server-middleware`.

- `App\Extras\Http\Psr\PontPsr7` : conversion `RequetePerso` ↔ PSR-7.
- `App\Extras\Http\Psr\PontReponsePsr7` : conversion `ReponsePerso` ↔ PSR-7.
- `App\Extras\Http\Psr\ConteneurPsr11` : adaptateur PSR-11 de `Conteneur`.
- `App\Extras\Http\Psr\PontMiddlewarePsr15` : middleware MabDJULU → PSR-15.
- `App\Extras\Http\Psr\PontGestionnairePsr15` : callable HTTP → PSR-15.
- PSR-17 : `Nyholm\Psr7\Factory\Psr17Factory` implémente les six fabriques.

Voir [PSR](docs/en/PSR.md).

## Mode worker FrankenPHP

`public/worker.php` traite les requêtes en mode worker ; l'état de requête
(session, contexte, conteneur, buffers) est réinitialisé entre chaque requête.

```bash
composer worker         # frankenphp php-server --root public --worker public/worker.php
```

Voir [Mode worker](docs/WORKER.md) (français) et [Worker mode](docs/en/WORKER.md)
(anglais).

## Composer le framework

- `App\AppConfigurations` : rôles, préférences de session, pagination, devise,
  CSRF, fournisseur d'utilisateurs.
- `App\AppLanguage` : dictionnaire français/anglais (`laLang()`).
- `App\Extras\Auth\AuthService` : authentification neutre via
  `UserProviderInterface` (implémenté par `UsersModels`).
- `App\Extras\Services\ValidationResult` et `FormValidationPerso::valider()` :
  validation typée.
- `App\Extras\Database\*` : grammaires MySQL/SQLite/PostgreSQL, validateurs
  d'identifiants, cache de statements préparés.
- `App\Extras\Config\RuntimeContext` : résolution des chemins de bases
  (setter, variables d'environnement, session de transition, repli).
- `App\Extras\Services\Conteneur` : service container minimal avec liaisons
  d'interfaces (`TranslatorInterface`, `CacheInterface`, `AuthInterface`,
  `RateLimiterInterface`) et adaptateur PSR-11.
- `App\Perso\Http\ReponsePerso` : réponses tamponnées (`preparerHtml`,
  `preparerJson`, `preparerTexte`, `envoyer`).
- `App\Perso\FakerPerso` : générateur de fausses données sans dépendance
  (`new FakerPerso('fr_FR', 42)`, `$this->faker` dans les seeders).
- `App\Perso\ContexteExecution` : contexte HTTP par requête, réinitialisé en
  mode worker.
- `App\Extras\EventDispatcher` : événements applicatifs (`on`, `off`,
  `dispatch`) ; événements cœur `auth.login`, `auth.login.failed`, `http.error`.
- `MabDJULU\ModuleKit\Registre` et `Module` : découverte et validation des
  modules externes (kit v2).

## Migrations

Le CORE fournit uniquement le schéma minimal `users`. Les migrations d'une
application vivent dans `app/Database/Migrations/`.

Le dialecte est choisi par `.env` : `DB_SGBD` (`mysql|mariadb`, `pgsql`, …) avec
un `DB_NAME` renseigné → migrations du SGBD choisi ; sinon SQLite (défaut).
Chaque dialecte a son sous-dossier dédié, et les migrations SQLite servent de
jeu par défaut proposé à tous les autres SGBD :

- `app/Database/Migrations/<Dossier>/` : `MariaDB/`, `PostgreSQL/`, `SQLite/`…
  utilisé s'il existe pour le SGBD choisi ;
- sinon les migrations SQLite : `app/Database/Migrations/SQLite/` s'il existe,
  à défaut le dossier plat historique (`app/Database/Migrations/`) ;
- `app/Perso/Database/Migrations/data/` : migrations SQLite du CORE, proposées
  par défaut (surchargées par `data/MariaDB/`, `data/PostgreSQL/`, … si présents).

```bash
php mabika create migration:CreerTable
php mabika migrate              # SGBD actif : cœur + application
php mabika app                  # application seule
php mabika rollback
php mabika module:migrate [nom]
php tools/generer-migrations.php   # migrations du dialecte actif depuis une base existante
```

## Structure

```
app/
  Controllers/        BaseControllers, Login
  Models/             BaseModels, UsersModels
  Views/              vues et fragments (dont includes/pagination.php)
  Perso/              cœur du framework
  Extras/             briques transverses optionnelles (dont Http/Psr)
  AppConfigurations.php
  AppLanguage.php
  Modules.php         configuration des modules (chemins, desactiver)
  Database/Migrations/  migrations applicatives (vide par défaut)
modules/              modules locaux en développement (optionnel)
packages/module-kit/  kit de modules v2 (source locale)
public/               point d'entrée (index.php, worker.php) et assets
tests/                suite PHPUnit
docs/                 guide, architecture, ADR (français)
docs/en/              documentation anglaise
```

## Documentation

- [Guide de démarrage](docs/DEMARRAGE.md)
- [Architecture et cycle de vie d'une requête](docs/ARCHITECTURE.md)
- [Décisions d'architecture](docs/ADR.md)
- [Modules et intégration](docs/MODULES.md)
- [Mode worker FrankenPHP](docs/WORKER.md)
- [Politique de sécurité](SECURITY.md)
- [English documentation](README.en.md)
- [English modules guide](docs/en/MODULES.md)
- [English migration guide](docs/en/MIGRATION.md)
- [Journal des changements](CHANGELOG.md)
