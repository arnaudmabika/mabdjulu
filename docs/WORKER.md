# Mode worker FrankenPHP

MabDJULU fonctionne en mode classique (`public/index.php`) ou en mode worker
FrankenPHP (`public/worker.php`). En mode worker, FrankenPHP démarre le script
une seule fois et appelle le gestionnaire à chaque requête : l'autoload, les
constantes et les classes restent en mémoire.

## Activer le mode worker

### Ligne de commande

```bash
composer worker
# équivaut à :
frankenphp php-server --root public --worker public/worker.php
```

En développement, ajoutez `--watch` pour redémarrer le worker quand un fichier
PHP change.

### Caddyfile

```caddyfile
{
    frankenphp
}

{$SERVER_NAME:localhost} {
    root * public/
    encode zstd br gzip
    php_server {
        worker {
            file public/worker.php
            num 4
            # Développement uniquement :
            # watch public/ app/
        }
    }
}
```

Ne servez que `public/` comme racine web. Si votre configuration exécute les
fichiers PHP directement, bloquez l'accès HTTP à `/worker.php` : ce script est
un point d'entrée pour FrankenPHP, pas une URL publique.

## Cycle d'une requête

```text
frankenphp_handle_request($traiterRequete)
  → remise à zéro des en-têtes et du statut HTTP
  → require app/Perso/Configs.php (autoload, env, constantes, $app)
  → BaseControllers::run()
      → RequetePerso → MiddlewarePipeline → contrôleur → ReponsePerso
  → fermeture de session (session_write_close + session_id(''))
  → ContexteExecution::reinitialiser()
  → Conteneur::reinitialiser()
  → compteurs BaseModels et DebugToolbar remis à zéro
  → vidage des buffers de sortie restants
  → gc_collect_cycles()
```

La constante `MABDJULU_WORKER` est définie par `public/worker.php`.

## État réinitialisé entre deux requêtes

- session : fermée (`session_write_close()`) et identifiant vidé
  (`session_id('')`) pour que la requête suivante relise le cookie ;
- `ContexteExecution` : session, routeur, requête et réponse oubliés ;
- `Conteneur` : instances et fabriques remises à l'état par défaut ;
- `BaseModels::$queriesParModele` et compteur SQL global ;
- barre de debug : collecteurs remis à zéro ;
- en-têtes HTTP, statut et buffers de sortie.

FrankenPHP remplace lui-même les superglobales (`$_SERVER`, `$_GET`, `$_POST`,
`$_COOKIE`, `$_FILES`) à chaque requête.

## Redirections et fins de requête

`ReponsePerso::rediriger()`, `RouteurPerso::to()`, `location()` et les pages
d'erreur 404/415 appellent `terminerRequete()`. En mode worker, cette fonction
lève `App\Perso\ArretRequete`, interceptée par `public/worker.php` : la réponse
est envoyée et le worker reste vivant. En mode classique, elle appelle `exit()`
comme avant.

Si votre code applicatif appelle directement `exit()` ou `die()`, le processus
worker se termine et FrankenPHP le redémarre pour la requête suivante. Évitez
ces appels dans le code exécuté en mode worker.

## Données qui persistent

Entre deux requêtes, restent en mémoire notamment :

- les classes chargées par l'autoload ;
- les variables d'environnement chargées par `loadEnv()` ;
- les instances statiques de `LogsPerso`, l'index de `CachePerso` et la
  connexion PDO statique de `SQLPerso` ;
- le registre des modules (`MabDJULU\ModuleKit\Registre`) et ses dictionnaires
  fusionnés ;
- les écouteurs enregistrés dans `App\Extras\EventDispatcher`.

Ne stockez pas de données propres à un utilisateur ou à une requête dans des
propriétés statiques personnalisées. Lors d'une installation, mise à jour,
désactivation ou modification du manifeste d'un module, redémarrez les workers
pour recharger le registre et les classes. Si une application change de base par
requête (multi-locataire), vérifiez la connexion `SQLPerso` avant de vous
appuyer sur ce cache.

## Déploiement et sécurité

- `APP_ENV=production`, `APP_DEBUG=false` ;
- redémarrez les workers à chaque déploiement (`--watch` est réservé au
  développement) ;
- processus worker non root, `writable/` accessible en écriture uniquement ;
- HTTPS et blocage de `/worker.php` côté serveur web ;
- voir [SECURITY.md](../SECURITY.md) et [docs/en/WORKER.md](en/WORKER.md).

## Dépannage

- Vérifiez `writable/logs/php_error.log` et les journaux Caddy/FrankenPHP.
- Sans FrankenPHP (PHP classique ou tests), `public/worker.php` traite une
  seule requête puis s'arrête, comme `public/index.php`.
- `php mabika` reste une commande CLI classique : ne l'exécutez pas dans le
  worker.
