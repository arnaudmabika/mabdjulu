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
composer serve              # http://127.0.0.1:8000

# Ou dans un dépôt existant :
composer install
php mabika init             # génère .env et lance les migrations du cœur
php mabika status           # état des migrations cœur et application
composer serve              # http://127.0.0.1:8000
```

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
| `php mabika make:migration nom` | nouvelle migration cœur |
| `php mabika migrate` / `rollback` | applique / annule les migrations |
| `php mabika doctor` | diagnostic de l'environnement (PHP, extensions, .env) |
| `php mabika reset` | supprime la base puis réinitialise |
| `php mabika db:backup [dest]` | sauvegarde les bases SQLite |
| `php mabika db:restore [fichier]` | restaure une base depuis une sauvegarde |
| `php mabika create module:nom` | génère un module (scaffolding) |
| `php mabika module:search [terme]` | cherche des modules sur Packagist |
| `composer dev` | init puis serveur de développement |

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
- `public/` : point d'entrée (`index.php`, `worker.php`) et assets.

## Aller plus loin

- [Architecture et cycle de vie d'une requête](ARCHITECTURE.md)
- [Décisions d'architecture (ADR)](ADR.md)
- [Mode worker](WORKER.md)
- [Documentation anglaise](../README.en.md)

## Couverture

La CI produit `build/coverage/clover.xml` avec PCOV et échoue sous **40 %** de
lignes couvertes (`tools/coverage-threshold.php`). Le seuil se règle dans
`.github/workflows/ci.yml` ou via `COVERAGE_MIN`.
