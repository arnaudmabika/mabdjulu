# Guide de démarrage

MabDJULU est un framework PHP MVC volontairement simple : routage par segments
d'URL, middlewares, formulaires, validation, Query Builder, migrations et CLI.

## Prérequis

- PHP **8.2 à 8.6** (extensions `pdo_sqlite`, `sqlite3`, `mbstring`,
  `openssl`, `intl`)
- Composer

## Installation et démarrage

```bash
# Installation dans un nouveau dossier :
composer create-project mabika/mabdjulu mon-blog
cd mon-blog
php mabika serve            # http://127.0.0.1:8000 (ou composer serve)

# Ou par clonage direct du dépôt GitHub :
git clone https://github.com/arnaudmabika/mabdjulu.git mon-blog
cd mon-blog
composer install
php mabika init             # génère .env et lance les migrations du cœur
php mabika serve            # http://127.0.0.1:8000 (ou composer serve)

# Ou dans un dépôt existant :
composer install
php mabika init             # génère .env et lance les migrations du cœur
php mabika status           # état des migrations cœur et application
php mabika serve            # http://127.0.0.1:8000 (ou composer serve)
```

`php mabika serve` lance `php -S 127.0.0.1:8000 -t public public/index.php`.
Une autre adresse peut être passée en argument, par exemple
`php mabika serve 127.0.0.1:8080`.

## Commandes utiles

| Commande | Rôle |
|---|---|
| `composer lint` | vérification syntaxique de tous les fichiers PHP |
| `composer analyse` | analyse statique PHPStan (niveau 8, tout `app/`, sans baseline) |
| `composer test` | suite PHPUnit |
| `composer check` | lint + analyse + tests |
| `composer worker` | lance FrankenPHP en mode worker (`public/worker.php`) |
| `php mabika init` | génère .env (secrets inclus) et migre le cœur |
| `php mabika status` | état des migrations |
| `php tools/coverage-threshold.php build/coverage/clover.xml 40` | vérifie le seuil de couverture en CI |
| `php mabika create migration:Nom` | nouvelle migration d'application |
| `php mabika migrate` / `rollback` | applique / annule les migrations |
| `php mabika doctor` | diagnostic de l'environnement (PHP, extensions, .env) |
| `php mabika reset` | supprime la base puis réinitialise |
| `php mabika db:backup [dest]` | sauvegarde les bases SQLite |
| `php mabika db:restore [fichier]` | restaure une base depuis une sauvegarde |
| `php mabika create module:nom` | génère un module (scaffolding) |
| `php mabika module:list` | liste les modules actifs |
| `php mabika module:check` | vérifie manifestes et dictionnaires |
| `php mabika module:install nom` / `module:update nom` | publie ou republie les assets d'un module |
| `php mabika module:migrate [nom]` | applique les migrations d'un module ou de tous |
| `php mabika module:remove nom` | retire les assets publiés d'un module |
| `php mabika serve [adresse]` | serveur PHP de développement (défaut 127.0.0.1:8000) |
| `composer serve` | équivalent de `php mabika serve` (http://127.0.0.1:8000) |
| `composer dev` | init puis serveur de développement |

## Migrations par dialecte

Le SGBD cible est lu dans `.env` : `DB_SGBD` (`mysql|mariadb`, `pgsql`, …) avec
un `DB_NAME` renseigné active le dialecte correspondant, sinon **SQLite**
(défaut). Chaque dialecte a son sous-dossier dédié ; les migrations SQLite
sont le jeu par défaut proposé à tous les autres SGBD.

| Élément | SQLite (défaut) | SGBD choisi (MariaDB, PostgreSQL, …) |
|---|---|---|
| Table de suivi | `migrations` (SQLite) | `migrations` (syntaxe du driver PDO) |
| Migrations du CORE | `app/Perso/Database/Migrations/data/` | `data/<Dossier>/` s'il existe, sinon `data/` |
| Migrations de l'application | `app/Database/Migrations/SQLite/`, sinon dossier plat | `app/Database/Migrations/<Dossier>/` s'il existe, sinon SQLite |
| `php mabika migrate` | cœur + application SQLite | cœur + application du dialecte actif |

Dossiers dédiés : `MariaDB` (mysql/mariadb), `PostgreSQL` (pgsql), `SQLite`,
ou `ucfirst(dialecte)` pour un autre SGBD. La syntaxe SQL du suivi (identifiants,
table de suivi, horodatage, transactions) suit le driver PDO réel.

Pour repartir d'une base existante, un outil génère une migration par table
(`CREATE TABLE IF NOT EXISTS`) dans le dossier du dialecte actif :

```bash
php tools/generer-migrations.php                 # toutes les tables
php tools/generer-migrations.php 'notes_backup_%' # motif de table à exclure
```

## Intégration des modules

Un module est un paquet Composer `type: mabdjulu-module` (kit v2, Bootstrap 5,
HTMX, CSS, dictionnaires FR/EN). Il est détecté automatiquement après
`composer require` : aucune route ni aucun fichier du CORE n'est à modifier.

```bash
composer require mabdjulu/mabjulu-utilisateurs
php mabika module:list
php mabika module:check
php mabika module:install utilisateurs
php mabika module:migrate utilisateurs
```

- `module:check` valide le manifeste `extra.mabdjulu.module`, les dictionnaires
  préfixés `{nom}_` (FR/EN) et les contrôleurs.
- `module:install` publie les assets dans `public/assets/modules/{nom}/`.
- `module:migrate` applique les migrations du module (groupe `module:{nom}`).
- Les contrôleurs, vues (`vue('nom/chemin')`), dictionnaires (`laLang()`), menus
  et permissions sont intégrés par les points d'extension du framework.
- `app/Modules.php` (zone personnalisable) déclare des modules locaux en
  développement (`chemins`) ou en désactive (`desactiver`).

Guide complet : [Modules et intégration](MODULES.md) et
[English modules guide](en/MODULES.md).

## Interopérabilité PSR

Les ponts PSR se trouvent dans `app/Extras/Http/Psr/` :

- PSR-7/17 : `PontPsr7`, `PontReponsePsr7` et
  `Nyholm\Psr7\Factory\Psr17Factory` ;
- PSR-11 : `ConteneurPsr11` (adaptateur de `Conteneur`) ;
- PSR-15 : `PontMiddlewarePsr15`, `PontGestionnairePsr15`.

Exemple de résolution par le conteneur PSR-11 :

```php
$psr11 = new \App\Extras\Http\Psr\ConteneurPsr11();
$traducteur = $psr11->get(\App\Extras\Services\TranslatorInterface::class);
```

Guide complet : [PSR (anglais)](en/PSR.md).

## Mode worker FrankenPHP

Le script `public/worker.php` garde l'application en mémoire entre les
requêtes et réinitialise l'état de requête à chaque fois.

```bash
composer worker
# équivaut à :
frankenphp php-server --root public --worker public/worker.php
```

Voir [Mode worker](WORKER.md) et [Worker mode (anglais)](en/WORKER.md).

## Structure

- `app/Controllers` : contrôleurs applicatifs (dont `BaseControllers`, `Login`).
- `app/Models` : modèles (`BaseModels`, `UsersModels`).
- `app/Views` : vues et gabarits.
- `app/Perso` : cœur du framework (HTTP, routage, session, sécurité, formulaires,
  Query Builder, CLI, erreurs, logs).
- `app/Extras` : briques transverses optionnelles (cache, auth, validation,
  grammaires SQL, contexte d'exécution, conteneur, ponts PSR).
- `app/Extras/EventDispatcher.php` : dispatcheur d'événements (`on`, `off`,
  `dispatch`, `reinitialiser`). Événements cœur : `auth.login`,
  `auth.login.failed`, `http.error`.
- `app/AppConfigurations.php` : configuration personnalisable de l'application
  (rôles, préférences de session, pagination, devise par défaut, CSRF).
- `app/AppLanguage.php` : dictionnaire français/anglais.
- `app/Modules.php` : configuration des modules (`chemins`, `desactiver`).
- `modules/` : modules locaux en développement (optionnel).
- `packages/module-kit/` : kit des modules externes v2.
- `public/` : point d'entrée (`index.php`, `worker.php`) et assets.

## Aller plus loin

- [Architecture et cycle de vie d'une requête](ARCHITECTURE.md)
- [Décisions d'architecture (ADR)](ADR.md)
- [Modules et intégration](MODULES.md)
- [Mode worker](WORKER.md)
- [Documentation anglaise](../README.en.md)

## Couverture

La CI produit `build/coverage/clover.xml` avec PCOV et échoue sous **40 %** de
lignes couvertes (`tools/coverage-threshold.php`). Le seuil se règle dans
`.github/workflows/ci.yml` ou via `COVERAGE_MIN`.
