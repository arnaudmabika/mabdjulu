# Politique de sécurité

## Versions prises en charge

MabDJULU suit le versionnage sémantique. La branche **1.x** (à partir de la
version 1.0.0) reçoit les correctifs de sécurité.

| Version | PHP | Support sécurité |
|---|---|---|
| 1.x (1.0.0 et suivantes) | 8.2 – 8.6 | Oui |
| Versions antérieures à 1.0 | — | Non |

## Signaler une vulnérabilité

Merci de **ne pas ouvrir d'issue publique** pour une faille de sécurité.
Utilisez un avis de sécurité privé GitHub (« Report a vulnerability ») sur
`https://github.com/arnaudmabika/mabdjulu/security/advisories/new`, en
précisant :

- la version de MabDJULU et la version de PHP concernées ;
- la configuration utile (base de données, serveur, mode worker ou non) ;
- les étapes de reproduction, avec une requête ou un script minimal ;
- l'impact estimé et, si possible, une preuve de concept ;
- une proposition de correctif, si vous en avez une.

### Délais de traitement

- accusé de réception sous **72 heures ouvrées** ;
- première évaluation et classification sous **7 jours ouvrés** ;
- correctif ou plan de correction communiqué sous **30 jours** ;
- divulgation coordonnée sous **90 jours** au maximum, sauf accord mutuel
  pour un délai différent.

Merci de laisser un délai raisonnable pour publier un correctif avant toute
divulgation publique. Les signalements de bonne foi respectant cette
procédure sont traités de manière constructive ; le crédit peut être ajouté
au journal des changements si vous le souhaitez.

## Portée

Sont dans le périmètre :

- le cœur `app/Perso/` : routage, requêtes/réponses HTTP, middlewares,
  sessions, CSRF, limitation de débit, authentification, rôles, chiffrement,
  cache, journaux, formulaires, Query Builder, CLI `mabika` ;
- les services `app/Extras/` : authentification, autorisation, stockage,
  cache Redis, base de données, téléversements, PSR ;
- le point d'entrée worker `public/worker.php` et la réinitialisation d'état
  entre requêtes ;
- les dépendances déclarées dans `composer.json` (signaler aussi en amont au
  projet concerné).

Ne sont pas dans le périmètre :

- les applications construites avec MabDJULU et leur code métier ;
- une mauvaise configuration de déploiement (`APP_DEBUG=true` en production,
  `writable/` exposé, secrets dans le dépôt) ;
- les versions de PHP ou de serveur web obsolètes ;
- les attaques par déni de service volumétrique ou d'ingénierie sociale ;
- les fichiers d'exemple sous `examples/` fournis à titre pédagogique.

## Bonnes pratiques de déploiement

- `APP_ENV=production` et `APP_DEBUG=false` ;
- racine web limitée à `public/` ; `writable/` et `.env` hors du répertoire
  accessible par le web ;
- HTTPS obligatoire ; en-têtes de sécurité activés (middlewares fournis) ;
  cookies de session `HttpOnly`, `SameSite=Strict` et `Secure` derrière HTTPS ;
- `DB_CRYPT_KEY` aléatoire, long (`openssl rand -hex 32`) et stocké hors du
  dépôt ; `DB_CRYPT_KEY_OLD` retiré après rotation réussie ;
- derrière un proxy, déclarer uniquement les proxies de confiance dans
  `AppConfigurations::TRUSTED_PROXIES` (sinon l'IP client peut être usurpée) ;
- PHP maintenu à jour dans la plage 8.2 – 8.6 et dépendances vérifiées avec
  `composer audit` ;
- sauvegardes testées avant toute rotation de clé ou migration ;
- permissions minimales sur `writable/` (journaux, sessions, cache) ;
- en mode worker FrankenPHP : processus non root, redémarrage des workers à
  chaque déploiement, accès direct à `/worker.php` bloqué par le serveur web,
  `--watch` réservé au développement ;
- ne pas stocker dans `$_SESSION` d'objets dont le destructeur produit une
  sortie ou pose des en-têtes (recommandation FrankenPHP en mode worker).

## Robustesse du mode worker

Le script `public/worker.php` réinitialise à chaque requête le contexte HTTP
(`ContexteExecution`), le conteneur de services, les compteurs de modèles et
la barre de debug, ferme la session et vide l'identifiant de session. Les fins
normales de requête (`rediriger()`, `to()`, `location()`, pages 404/415)
passent par `terminerRequete()` / `ArretRequete` au lieu de `exit()` afin de
ne pas terminer le processus worker.

## English version

The English security policy is available in
[docs/en/SECURITY.md](docs/en/SECURITY.md).
