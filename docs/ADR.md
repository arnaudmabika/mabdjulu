# Décisions d'architecture (ADR)

## ADR-001 — Framework générique, migrations métier hors CORE

- **Contexte** : le dépôt contenait des migrations et des noms de colonnes
  propres à une application de gestion (comptabilité, GRH, etc.).
- **Décision** : le CORE ne garde que le schéma minimal `users` et des concepts
  génériques. Les migrations métier sont à la charge de l'application.
- **Conséquence** : `php mabika app` ne trouve aucune migration tant que
  l'application n'a pas ajouté les siennes dans `app/Database/Migrations/`.

## ADR-002 — Préférences applicatives dans `AppConfigurations`

- **Contexte** : `Login` codait en dur des colonnes de profil utilisateur
  (`categorie`, `genre`, `police`, `couleur`, `devise`, `tableau`).
- **Décision** : `AuthService` lit un mapping déclaré dans
  `AppConfigurations::PREFERENCES_UTILISATEUR`. Les colonnes absentes du
  schéma sont ignorées.
- **Compatibilité** : `menu_reduit` et `devise` restent acceptés comme concepts
  génériques (préférence d'interface et formatage monétaire).

## ADR-003 — Contrats transverses et conteneur minimal

- **Contexte** : les middlewares et services référençaient directement des
  implémentations concrètes, ce qui rendait les tests et substitutions difficiles.
- **Décision** : introduire des interfaces (`TranslatorInterface`,
  `CacheInterface`, `AuthInterface`, `RateLimiterInterface`) et un conteneur
  sans réflexion, avec liaisons par défaut et Surcharge (`Conteneur::lier()`).
- **Conséquence** : les tests peuvent injecter un faux limiteur ou un faux
  fournisseur d'utilisateurs sans toucher au disque ou à la base.

## ADR-004 — Réponses de middleware tamponnées

- **Contexte** : les middlewares écrivaient directement la sortie, ce qui
  polluait les tests et empêchait d'enrichir la réponse après coup.
- **Décision** : `ReponsePerso` expose `preparerHtml()`, `preparerJson()`,
  `preparerTexte()` puis `envoyer()`. `BaseControllers::run()` appelle
  `envoyer()` à la fin du pipeline.
- **Compatibilité** : `html()`, `json()`, `texte()` conservent leur émission
  immédiate ; les tests historiques restent valides.

## ADR-005 — Grammaires SQL par dialecte

- **Contexte** : `MyQueryPerso3` produisait du SQL spécifique MySQL (`LIMIT
  offset, count`, `ORDER BY RAND()`).
- **Décision** : déléguer la génération à `SqlGrammar` (`MysqlGrammar`,
  `SqliteGrammar`, `PgsqlGrammar`) via `SqlGrammarFactory`. `toSql()` garde
  MySQL par défaut pour la compatibilité ; `toSql($driver)` cible un dialecte.
- **Conséquence** : les requêtes restent identiques sur MySQL et deviennent
  portables sur SQLite/PostgreSQL.

## ADR-006 — Pagination thémable par vue

- **Décision** : `PaginationPerso::render()` délègue le HTML à
  `app/Views/includes/pagination.php`. `toArray()` expose les données pour un
  rendu JSON ou un composant personnalisé.
- **Conséquence** : les classes CSS attendues (`dataTables_paginate`,
  `paginate_button`, `page-item`, etc.) sont conservées dans la vue.

## ADR-007 — Politique d'autorisation portée par un service

- **Contexte** : `AuthMiddleware` mélangeait lecture du routage et règles
  d'accès (routes publiques, rôle admin, accès non-admin).
- **Décision** : extraire ces règles dans `Extras\Auth\AuthorizationService`,
  injectable dans `AuthMiddleware`. Le contexte de routage est décrit par
  `Extras\Http\RouteContextInterface`, implémenté par `BaseControllers`.
- **Compatibilité** : le constructeur garde `object $app` pour les appelants
  existants (tests avec objet anonyme ou `stdClass`).

## ADR-008 — Seuil de couverture en CI

- **Décision** : PCOV produit un rapport Clover ;
  `tools/coverage-threshold.php` échoue si la couverture de lignes est sous
  40 %. Le seuil est réglable dans la CI ou par `COVERAGE_MIN`.

## ADR-009 — Première commande `mabika init`

- **Décision** : `php mabika init` crée les dossiers applicatifs, génère
  `.env` avec des secrets aléatoires (mots de passe seed, clé de chiffrement)
  s'ils manquent, puis lance les migrations du cœur.

## ADR-010 — PHPStan sur tout `app/`, sans baseline (1.0)

- **Décision** : depuis la version 1.0, PHPStan analyse tout `app/` et
  `tools/lint.php` en niveau 8, avec `phpVersion: 80200` pour vérifier la
  compatibilité PHP 8.2. La baseline `phpstan-baseline.neon` a été supprimée
  après résorption des 384 erreurs historiques.
- **Conséquence** : la CI exige zéro erreur ; aucune nouvelle baseline n'est
  ajoutée. Toute dérogation doit être justifiée localement et revue.

## ADR-011 — Ponts PSR-7/11/15/17 sans refonte du cœur

- **Contexte** : le cœur HTTP interne (`RequetePerso`, `ReponsePerso`,
  middlewares à callable `$next`, `Conteneur` statique) doit rester simple et
  compatible avec les applications existantes.
- **Décision** : ajouter des adaptateurs opt-in dans `app/Extras/Http/Psr/` :
  `PontPsr7`, `PontReponsePsr7` (PSR-7/17 via `nyholm/psr7`),
  `ConteneurPsr11` (PSR-11) et `PontMiddlewarePsr15` /
  `PontGestionnairePsr15` (PSR-15). Le cœur n'est pas réécrit.
- **Conséquence** : les dépendances PSR deviennent des dépendances runtime ;
  les applications peuvent consommer des bibliothèques PSR sans adopter tout
  un écosystème. Voir `docs/en/PSR.md`.

## ADR-012 — Mode worker FrankenPHP opt-in

- **Contexte** : FrankenPHP permet de garder l'application en mémoire entre
  requêtes, mais les statics, sessions et buffers PHP persistent.
- **Décision** : fournir `public/worker.php` en complément de
  `public/index.php` (inchangé). Le worker réinitialise entre chaque requête
  `ContexteExecution`, `Conteneur`, les compteurs de modèles et la barre de
  debug, ferme la session et vide son identifiant. Les fins de requête
  (`rediriger()`, `to()`, `location()`, erreurs 404/415) passent par
  `terminerRequete()` / `ArretRequete` au lieu de `exit()` en mode worker.
- **Conséquence** : le mode worker est activable sans modifier le code
  applicatif ; les applications qui appellent directement `exit()` ou stockent
  des données de requête dans des statiques doivent être adaptées. Voir
  `docs/WORKER.md`.

## ADR-013 — Page de connexion optionnelle (`PAGE_LOGIN`)

- **Contexte** : le framework est générique et peut servir un site vitrine ou
  une API sans compte utilisateur. Imposer `/login` dès le démarrage n'a pas
  de sens pour ces applications.
- **Décision** : ajouter `AppConfigurations::PAGE_LOGIN`, à `true` par défaut.
  À `false`, `AuthMiddleware` n'est pas chargé dans `MIDDLEWARE_GLOBAUX`,
  `/login` affiche l'accueil et le menu masque Connexion/Déconnexion. La
  session PHP et le CSRF restent actifs.
- **Conséquence** : avec `PAGE_LOGIN=false`, aucune session utilisateur n'est
  exigée et les rôles ne sont pas contrôlés par le pipeline. Les contrôles
  explicites du CORE (`exigerRole()`, `exigerPermission()`, etc.) restent
  disponibles pour les applications qui les appellent volontairement.

## ADR-014 — Modules externes (MabDJULU 1.3, kit v2)

- **Contexte** : les applications MabDJULU doivent pouvoir ajouter des
  fonctionnalités par paquets Composer, sans modifier le CORE ni les fichiers
  initiaux, et en gardant Bootstrap 5, HTMX et CSS comme socle d'interface.
- **Décision** : ajouter un manifeste `extra.mabdjulu.module` (paquet
  `type: mabdjulu-module`), une classe `Module` de validation et un registre
  `Registre` qui découvre les paquets installés (`installed.json`) et les
  chemins de `app/Modules.php` (`chemins`, `desactiver`). Les points
  d'extension sont : `Language` (dictionnaires FR/EN préfixés `{nom}_`),
  `vue()` (vues `{nom}/chemin`), `BaseControllers::go()` (contrôleurs),
  `mabika` (migrations `module:{nom}`), `menus.php` (menu),
  `header.php` (styles publiés), `AuthorizationService` (`acces_non_admin`)
  et `App\Extras\EventDispatcher` (événements). Les modèles suivent la
  convention `src/Models/` (extends `BaseModels`) et les services
  `src/Services/`. Les assets sont publiés dans
  `public/assets/modules/{nom}/` par les commandes explicites
  `php mabika module:install|update|remove` ; `module:check` valide les
  manifestes ; aucun plugin Composer n'exécute de code à l'installation.
- **Conséquence** : la version 1.3 accueille les modules v2. Un dictionnaire de
  module n'écrase jamais `AppLanguage::TRADUCTIONS`. Les tables d'un module
  restent en base après `module:remove` ; l'intégration complète (installation,
  assets, migrations, routes, permissions, événements, développement local) est
  décrite dans `docs/MODULES.md` et `docs/en/MODULES.md`.

## ADR-015 — Événements applicatifs sans modifier le CORE

- **Contexte** : les applications et modules doivent pouvoir réagir aux actions
  du framework (connexion, erreur HTTP) sans modifier `app/Perso/`.
- **Décision** : fournir `App\Extras\EventDispatcher` avec des écouteurs
  statiques par nom d'événement : `on()`, `off()`, `dispatch()`,
  `ecouteurs()`, `reinitialiser()`. Le dispatcheur émet `auth.login` (objet
  utilisateur), `auth.login.failed` (identifiant) et `http.error`
  (`type`, `statut`, `contexte`). Un écouteur qui lève une exception est
  ignoré ; les autres continuent d'être appelés. Il n'y a pas de hook de
  démarrage automatique de module : les écouteurs sont enregistrés dans
  `app/Common.php` ou par un service appelé par l'application.
- **Conséquence** : les modules restent découplés du CORE et peuvent étendre le
  comportement par événements. En mode worker, les écouteurs enregistrés
  restent en mémoire entre les requêtes : ne pas y stocker de données propres à
  un utilisateur ou à une requête.

## ADR-016 — Migrations par dialecte (générique, repli SQLite)

- **Contexte** : le Migrator SQLite historique ne savait piloter que SQLite,
  alors que les applications MariaDB, PostgreSQL ou tout autre SGBD doivent
  aussi suivre leur schéma par migrations, sans coder un SGBD en dur.
- **Décision** : `App\Perso\Database\Migrations\Dialecte` choisit le
  dialecte depuis `.env` : `DB_SGBD` normalisé (`mysql|mariadb` → `mariadb`,
  `pgsql|postgres|postgresql` → `pgsql`, autre valeur conservée telle quelle)
  dès que `DB_NAME` est renseigné, sinon `sqlite`. Les migrations d'un groupe
  vivent dans `<base>/<Dossier du dialecte>` (`MariaDB`, `PostgreSQL`,
  `SQLite`, `ucfirst(dialecte)` pour un autre SGBD) s'il existe ; sinon les
  migrations SQLite (`<base>/SQLite` s'il existe, à défaut `<base>`) sont
  proposées au SGBD choisi. La syntaxe SQL du suivi suit le driver PDO réel
  (`sqlite`, `mysql`, `pgsql`) : identifiants, table de suivi, horodatage
  (`datetime(unixepoch)`, `FROM_UNIXTIME`, `to_timestamp`) et transactions
  (SQLite seulement, DDL à commit implicite ailleurs). `php mabika migrate`
  applique le cœur puis l'application du dialecte actif.
  `tools/generer-migrations.php` produit une migration idempotente par table
  depuis la base existante du dialecte actif (SQLite, MariaDB/MySQL,
  PostgreSQL).
- **Conséquence** : ajouter un SGBD ne demande aucun code : son dossier dédié
  suffit, sinon le jeu SQLite est utilisé par défaut. Les migrations SQLite
  servent de base commune ; une migration non portable doit être surchargée
  dans le dossier du SGBD concerné.
