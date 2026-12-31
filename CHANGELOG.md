# Journal des changements

## [Non publié] - 2026-12-28

### Migrations

- Migrator générique par dialecte : le SGBD cible est lu dans `.env`
  (`DB_SGBD` normalisé — `mysql|mariadb` → `mariadb`, `pgsql|postgres|postgresql`
  → `pgsql`, autre valeur conservée — dès que `DB_NAME` est renseigné, sinon
  SQLite). Nouvelle classe `App\Perso\Database\Migrations\Dialecte`
  (`actif()`, `nomDossier()`, `dossier()`).
- Migrations par dialecte dans `<base>/<Dossier>` (`MariaDB/`, `PostgreSQL/`,
  `SQLite/`, `ucfirst(dialecte)`) quand ce sous-dossier existe ; sinon les
  migrations SQLite (`SQLite/` s'il existe, à défaut le dossier plat
  historique) sont proposées au SGBD choisi.
- Syntaxe SQL du suivi selon le driver PDO réel : identifiants (backticks ou
  guillemets), table de suivi `migrations`/`seeds` (`AUTO_INCREMENT`,
  `SERIAL`, `AUTOINCREMENT`), horodatage (`FROM_UNIXTIME`, `to_timestamp`,
  `datetime(unixepoch)`), transactions limitées à SQLite (commit implicite du
  DDL ailleurs), PDO du Migrator injecté aux migrations.
- `php mabika migrate` et `php mabika all` appliquent le cœur puis
  l'application du dialecte actif ; `php mabika core` reste le cœur seul.
- Nouvel outil générique `tools/generer-migrations.php` : génère dans le dossier
  du dialecte actif une migration `CREATE TABLE IF NOT EXISTS` par table de la
  base existante (SQLite, MariaDB/MySQL via `SHOW CREATE TABLE`, PostgreSQL via
  `information_schema`), avec motifs de tables exclus en arguments.

### Nettoyage

- Suppression des fichiers de l'application de numérisation
  (`Documents.php`, `Dossiers.php`, `Document.php`, vues `documents/` et
  `dossiers/`) et remise à zéro générique de `app/Modules.php`.

### Tests

- Les tests des modules blog et utilisateurs utilisent des modules factices
  internes (`tests/Fixtures/modules/`) au lieu des dépôts voisins : la suite
  et le contrôle des chiffres de la documentation sont identiques partout.
- Un job CI « Modules réels » clone les dépôts `mabdjulu-mabjulu-blog` et
  `mabdjulu-mabjulu-utilisateurs` et lance leurs tests via
  `MABDJULU_MODULE_BLOG_DIR` et `MABDJULU_MODULE_UTILISATEURS_DIR`.
- Les tests des modules lisent la version du framework via
  `Registre::versionFramework()` au lieu de `'1.3.3'` en dur.

### CLI

- Nouvelle commande `php mabika serve [adresse]`, équivalente à
  `composer serve` : lance `php -S 127.0.0.1:8000 -t public public/index.php`
  (adresse par défaut `127.0.0.1:8000`, personnalisable en argument).
- L'aide CLI et les étapes suivant `php mabika init` mentionnent
  `php mabika serve`.

### Sécurité

- Cookie de session en mode HTTPS : le drapeau `Secure` n'est plus activé
  lorsque `$_SERVER['HTTPS']` vaut `off`.
- `FileRateLimiter` stocke par défaut ses compteurs dans
  `writable/tmp/throttle/` (dossier créé en 0700) au lieu du dossier
  temporaire système partagé, et refuse les fichiers symboliques.

### Documentation

- Ajout de la méthode d'installation par clonage GitHub
  (`git clone https://github.com/arnaudmabika/mabdjulu.git`) dans les guides
  français et anglais, `mabdjulu.html` et `mabdjulu.pdf`.
- Documentation actualisée sur tous les supports : `README.md`,
  `README.en.md`, `docs/DEMARRAGE.md`, `docs/ARCHITECTURE.md`, `docs/ADR.md`,
  `docs/MODULES.md`, `docs/WORKER.md`, guides anglais (`docs/en/*`),
  `SECURITY.md`, `docs/en/SECURITY.md`, `packages/module-kit/README.md`,
  `app/Extras/README.md`, `mabdjulu.html` et `mabdjulu.pdf`.
- Nouvelle section d'intégration des modules : installation Composer,
  `module:check`, publication des assets, migrations `module:{nom}`, routes,
  menu, permissions et `acces_non_admin`, dictionnaires, vues, modèles,
  événements, découverte via `app/Modules.php`, développement local avec
  `create module:nom`, désactivation et désinstallation.
- Ajout d'ADR-015 sur `App\Extras\EventDispatcher` (événements `auth.login`,
  `auth.login.failed`, `http.error`).
- Commandes de migration corrigées et compteurs du guide HTML et du PDF
  mis à jour via `tools/verifier-chiffres-doc.php`.

### Outillage

- `tools/generer-pdf.php` régénère `mabdjulu.pdf` depuis `mabdjulu.html`
  avec Edge, Chrome ou Chromium (option `--navigateur`, variable
  `MABDJULU_BROWSER`).
- `tools/verifier-chiffres-doc.php` accepte `--junit=chemin` pour lire les
  totaux du rapport JUnit sans relancer PHPUnit, et `--maj` pour mettre à jour
  les chiffres du guide HTML.

## [1.3.3] - 2026-12-25

### CLI et outillage

- `php mabika init` affiche les secrets generes (mots de passe seed) a la fin.
- `php mabika doctor` : diagnostic d'environnement.
- `php mabika reset` : supprime la base puis reinitialise.
- `php mabika db:restore [fichier]` : restauration depuis une sauvegarde.
- `php mabika create module:nom` : generation d'un module (scaffolding).
- `php mabika module:list`, `module:check`, `module:install`, `module:update`, `module:migrate`, `module:remove` : gestion des modules (kit v2).
- Dispatcheur d'evenements leger (App\Extras\EventDispatcher).
- Script `composer dev` (init + serve).
- Job CI de fumee d'installation.
- Support de langues supplementaires (de, it, pt).

## [1.3.2] - 2026-12-25

### Installation

- `php mabika init` génère désormais `.env` à partir de `.env.example` s'il
  est absent, remplit les secrets manquants (mots de passe seed,
  `DB_CRYPT_KEY`) par des valeurs aléatoires, puis lance les migrations du
  cœur. `composer create-project mabika/mabdjulu` fonctionne de bout en bout
  sans mot de passe manquant.
- `composer.json` : ajout du hook `post-create-project-cmd` qui lance
  `php mabika init`.
- Documentation et aide CLI mises à jour.
- Version `MABDJULU_VERSION` = `1.3.2`.

## [1.3.1] - 2026-12-25

### Nettoyage

- Suppression du dossier `examples/application-metier/` (migrations métier
d'exemple) et du module pilote `modules/messagerie/`, désormais fournis par
le paquet externe `mabdjulu/mabjulu-messagerie`.
- `composer.json` : retrait du dépôt `path` `modules/messagerie` et du
mapping PSR-4 `MabDJULU\\Modules\\Messagerie\\`.
- Documentation et tests mis à jour en conséquence.
- Version `MABDJULU_VERSION` = `1.3.1`.

## [1.3.0] - 2026-12-25

### Modules externes (kit v2)

- Nouveau kit `mabdjulu/module-kit` v2 (`packages/module-kit/`) : manifeste
  `extra.mabdjulu.module`, registre des modules actifs, validation
  (`php mabika module:check`), publication des assets dans
  `public/assets/modules/{nom}/` (`module:install`, `module:update`,
  `module:remove`).
- Dictionnaires de modules jumelés FR/EN : préfixe `{nom}_` obligatoire,
  fusion dans `Language` sans écraser `AppLanguage::TRADUCTIONS`,
  `TranslatorInterface::ajouterDictionnaire()`.
- Résolution des vues (`vue('module/chemin')`) et des contrôleurs de modules
  depuis `BaseControllers::go()` ; entrées de menu des modules dans
  `app/Views/includes/menus.php` ; feuilles de style déclarées liées par
  `header.php`.
- Migrations de modules : `php mabika module:migrate [nom]` (groupe
  `module:{nom}` dans la table `migrations`).
- Accès non administrateur opt-in par module (`acces_non_admin`).
- Découverte automatique des paquets Composer `type: mabdjulu-module` et
  configuration `app/Modules.php` (`chemins`, `desactiver`).
- Module pilote `mabdjulu/messagerie` v2 (`modules/messagerie/`) : Bootstrap 5,
  HTMX, CSS, dictionnaire FR/EN, migration `messages`, documentation FR/EN.
- Documentation : `docs/MODULES.md`, `docs/en/MODULES.md`, ADR-014 ; CLI
  `mabika` en v1.3 ; constante `MABDJULU_VERSION` = `1.3.0`.
- Tests : `tests/ModulesTest.php`.

### Compatibilité PHP 8.6

- SQLite : `SQLPerso` ouvre les bases avec `Pdo\Sqlite` et appelle
  `Pdo\Sqlite::createFunction()` sur PHP 8.4+ ; il garde `PDO` et
  `PDO::sqliteCreateFunction()` avant. Plus de dépréciations à l'écran.

### Authentification optionnelle

- `AppConfigurations::PAGE_LOGIN` (`true` par défaut) : à `false`,
  `AuthMiddleware` n'est plus chargé, `/login` affiche l'accueil, aucune session
  utilisateur n'est exigée et le menu masque Connexion/Déconnexion. Le CSRF et
  la session PHP restent actifs. Voir `docs/ADR.md` (ADR-013).
- Tests automatisés : `tests/PageLoginTest.php` vérifie `/login`, la redirection,
  la présence ou l'absence d'`AuthMiddleware` et le CSRF dans les deux états.

## [1.0.0] - 2026-12-24

Première version publique de MabDJULU (licence MIT).

### Publication et compatibilité

- Version **1.0.0** prête pour GitHub et Packagist ; métadonnées Composer,
  licence MIT et versionnage sémantique.
- Compatibilité **PHP 8.2 – 8.6** : contrainte `php >=8.2`, PHPStan ciblé
  `phpVersion: 80200`, matrice CI `8.2`, `8.3`, `8.4`, `8.5`, `8.6`.
- `SQLPerso` n'utilise plus `Pdo\Sqlite` : SQLite passe par `new PDO()` et
  `sqliteCreateFunction()` sur toutes les versions supportées.

### Interopérabilité PSR

- Dépendances runtime ajoutées : `nyholm/psr7`, `psr/http-message`,
  `psr/http-factory`, `psr/container`, `psr/http-server-handler`,
  `psr/http-server-middleware`.
- Ponts PSR-7/17 : `PontPsr7` (requêtes) et `PontReponsePsr7` (réponses),
  fabriques `Nyholm\Psr7\Factory\Psr17Factory`.
- Adaptateur PSR-11 : `ConteneurPsr11` avec exceptions
  `ServiceIntrouvableException` et `ServiceException`.
- Adaptateurs PSR-15 : `PontMiddlewarePsr15` et `PontGestionnairePsr15`.
- Tests dédiés : `tests/PsrCompatibiliteTest.php`.

### Mode worker FrankenPHP

- `public/worker.php` : boucle `frankenphp_handle_request()`, point d'entrée
  de repli hors FrankenPHP, constante `MABDJULU_WORKER`.
- `ContexteExecution` : session, routeur, requête et réponse par requête,
  avec `reinitialiser()` appelé par le worker.
- Réinitialisation entre requêtes : conteneur, compteurs de modèles, barre de
  debug, session fermée et identifiant de session vidé, buffers vidés.
- `terminerRequete()` et `ArretRequete` : les redirections et fins de requête
  (`rediriger()`, `to()`, `location()`, erreurs 404/415) n'appellent plus
  `exit()` en mode worker.
- Documentation : `docs/WORKER.md` et `docs/en/WORKER.md` ; script Composer
  `worker`.

### Qualité statique

- **Baseline PHPStan supprimée** (`phpstan-baseline.neon`) : niveau 8 sur
  `app/` et `tools/lint.php`, cible PHP 8.2, zéro erreur.
- Typage et docblocks corrigés sur l'ensemble du cœur : exceptions, migrations,
  seeders, vues, collecteurs de debug, `MyQueryPerso3`, `SQLPerso`,
  `FormValidationPerso`, `CachePerso`, `FileEncryptor`, `CollectionPerso`,
  `SessionArrayAccess`, `RolesPerso`, `CryptagesPerso`,
  `CryptagesArchivesPerso`, `Forge`, `LogsPerso`, `Conteneur`.
- `CryptagesPerso` et `CryptagesArchivesPerso` lèvent désormais des
  `RuntimeException` explicites au lieu d'un `Exception` non importé qui
  provoquait une erreur fatale `\Error`.
- `ReponsePerso::contenu()` expose le contenu tamponné pour les ponts PSR.
- Test de performance anti-régression : `tests/PerformanceTest.php` (génération
  SQL, construction de `RequetePerso`, `FakerPerso`) avec seuils généreux.

### Documentation et sécurité

- Documentation anglaise : `README.en.md`, `docs/en/GETTING_STARTED.md`,
  `ARCHITECTURE.md`, `ADR.md`, `MIGRATION.md`, `PSR.md`, `WORKER.md`,
  `SECURITY.md`.
- Guide de migration 1.0 : `docs/en/MIGRATION.md` avec exemples réels
  (PSR-11, PSR-15, worker, exceptions, PHPStan).
- `SECURITY.md` complété : versions 1.x, plage PHP 8.2 – 8.6, délais de
  traitement (72 h / 7 jours / 30 jours / 90 jours), périmètre, bonnes
  pratiques de déploiement et robustesse du worker.
- Outils : `tools/lint.php` et `tools/verifier-chiffres-doc.php` incluent
  désormais `public/`.

## Pré-1.0 — 2026-12-21

### Généricité

- Schéma `users` réduit aux colonnes génériques ; les 54 migrations métier sont
  déplacées dans `examples/application-metier/Migrations/`.
- Suppression des termes et préférences métier dans le CORE, `Login` et
  `app/Extras` (garde-fou automatisé : `tests/GeneriqueEtenduTest.php`).
- `AppConfigurations` centralise rôles, permissions, préférences utilisateur,
  pagination, devise par défaut, fournisseur d'utilisateurs et CSRF.
- `AuthService` + `UserProviderInterface` découplent l'authentification du
  modèle `UsersModels`.
- Macros jQuery obsolètes (`infoFlash`, `dangerFlash`, `enregistrementLog`,
  notifications gritter) retirées du CORE ; notifications HTML simples.
- `DEVELOPPEMENT` et les options d'affichage dépendent de l'environnement
  (`APP_ENV`, `APP_DEBUG`) et non du rôle en session.

### Performance et architecture

- Query Builder : grammaires MySQL/SQLite/PostgreSQL, validation d'identifiants,
  cache de statements préparés, logger paresseux, `toSql(?string $driver)`.
- `RuntimeContext` découple les chemins de bases de la session.
- Contrats transverses (`TranslatorInterface`, `CacheInterface`,
  `AuthInterface`, `RateLimiterInterface`) et liaisons dans `Conteneur`.
- `ReponsePerso` : `preparerHtml()`, `preparerJson()`, `preparerTexte()` et
  `envoyer()` ; les middlewares n'écrivent plus directement la sortie.
- `ThrottleMiddleware` accepte un `RateLimiterInterface` injectable
  (`FileRateLimiter` par défaut).
- Traducteur partagé via `service(Language::class)` pour formulaires et erreurs.

### Simplicité et qualité

- `App\Perso\FakerPerso` remplace `fakerphp/faker` : générateur autonome
  (seed reproductible, locales FR/EN, `unique()`), utilisé par `Seeder`.
- `FakerPerso::unique()` couvre tous les générateurs aléatoires et se
  désactive après un appel non pris en charge ou invalide.
- Dépendance dev `fakerphp/faker` retirée de `composer.json` / `composer.lock`.
- `FormValidationPerso::valider()` / `validerFormulaire()` retournent un
  `ValidationResult` typé ; `ajoutForm()` injecte automatiquement le jeton CSRF.
- Pagination thémable : vue `app/Views/includes/pagination.php` et
  `PaginationPerso::toArray()`.
- Langues normalisées via `AppLanguage::LANGUES` ; nouvelles clés de traduction
  pour erreurs CSRF/throttle, pagination, PDF et formulaires.
- PHPStan étendu à tout `app/` (niveau 8) avec baseline temporaire.
- `composer.json` : type `project`, script `serve` ; `public/index.php` nettoyé
  des lignes de debug commentées ; `.freebuff/` ignoré.
- Documentation : `docs/DEMARRAGE.md`, `docs/ARCHITECTURE.md`, `docs/ADR.md` et
  README neutralisé.

## Pré-1.0 — 2026-12-15

### Assets et CSS

- Le dépôt ne contient plus que `public/assets/css/theme.css` comme feuille de
  style, `js/htmx*.js` comme scripts, `images/favicon.png` et les avatars.
-   `app/Views/includes/header.php` ne lie que `css/theme.css` (avec garde
  `is_file()`), conserve le style de repli quand `vendors/styles/core.css` est
  absent et ne charge plus jQuery. À partir de 900 px, la rangée des cartes
  d'accueil (`cartes-accueil`) ne passe plus à la ligne ; en dessous, les cartes
  reviennent à la ligne normalement.
- Repli du tableau de bord sans Bootstrap : icônes texte (⌂, ⏋, →) dans le
  menu, liens `Fr | An` rattachés au menu, quatre cartes sur une ligne (dès
  900 px de large ; à 990 px vérifié dans le navigateur, même hauteur) et de
  même hauteur, en-tête blanc fixe avec ombre, styles pour `pd-20`, `h-100`,
  `fw-semibold`, `ms-3` et `text-decoration-none`. Vérifié après une vraie
  connexion admin dans le navigateur.
- Page d'accueil : carte Modèles ajoutée (`app/Models`). Le démarrage rapide
  met en avant `php mabika create all:Nom-du-controleur`, qui crée le
  contrôleur, le modèle et la vue en une seule commande. Textes FR/EN dans
  `app/AppLanguage.php`.
- `app/Views/includes/footer.php` ne charge plus les scripts `vendors/scripts/*`
  absents.
- `app/Views/login/mbolo_vue.php` lie `css/theme.css` au lieu de Bootstrap et
  Font Awesome absents ; les scripts supprimés ne sont plus référencés.
  Repli sans Bootstrap : conteneur de 420 px centré, champs et bouton pleine
  largeur, groupes d'entrée en ligne, icônes texte (✉, ⚿, →) à la place des
  icônes Font Awesome absentes, marge du corps retirée (plus de défilement
  parasite), pied de page lisible sur fond sombre. Vérifié dans le navigateur.
  `theme.css` ne charge toujours aucun fichier.
- `app/Views/erreurs/template_erreur.php` continue de lier `css/theme.css`.
- `public/assets/css/theme.css` : les `url()` vers les images supprimées
  (`pattern*.png`, `bg-1.jpg`, `MabCOMPTA_fond4.png`, `Preloader_3.gif`…) sont
  remplacés par des couleurs de repli. La feuille ne charge plus aucun fichier.

### Migrations

- `AddUsersPreferences::up()` ne fait rien si la table `users` n'existe pas.
  `php mabika migrate` réussit ainsi sur une base vide ; `CreateUsersTable` crée
  la table avec la colonne `menu_reduit`.

### Documentation

- Documentation réécrite de zéro : `mabdjulu.html` et `mabdjulu.pdf` (guide
  complet), `README.md`, `AGENTS.md`, `CHANGELOG.md`.
- Arborescence et tailles mesurées le 15/12/2026 : 8,5 Mo hors `vendor/` et
  `writable/`, 122 Mo au total ; `app/` = 160 fichiers / 1,5 Mo, `public/` =
  19 fichiers / 401 Ko, `tests/` = 56 fichiers / 364 Ko, `app/Database/`
  = 54 migrations.

### Qualité (état vérifié)

- `php tools/lint.php` : 202 fichiers PHP OK.
- PHPStan niveau 8 : 0 erreur.
- PHPUnit : 412 tests, 2 009 assertions.
- `php mabika status` : OK.

### Correctifs précédents conservés

- PHPStan niveau 8 étendu aux fichiers hérités `Communs.php`,
  `TraitsCommuns.php`, `BaseControllers.php`, `Login.php`,
  `RouteurPerso.php` : typage ajouté, `service()` générique, `pdo()` non nulle.
- Langue : `Accueil::langue()` lit le paramètre d'URL ; `Login::index()` gère
  `/login/langue/fr|en` ; sélecteur FR/EN sur la connexion et le menu.
- Sécurité : déconnexion du menu en POST avec CSRF ; `login/logout` n'accepte
  que POST.
- Pages d'erreur : boucle mémoire de la page 415 corrigée ; 405 rendu par
  `ErreurPage` ; `<html lang>`, lien de retour et libellé des détails traduits.
- Alertes et flash : styles de `ErreursPerso::genererAlerte()` corrigés ;
  `alerte_fermer` traduit (« Fermer ») ; messages d'échec de connexion
  traduits ; flashs affichés une fois dans `includes/menus.php`.
- `public/index.php` : fichiers statiques servis en `php -S` ; 404 texte pour
  un asset absent.
- `APP_URL=http://127.0.0.1:8000` dans `.env` et `.env.example`.

## 3.2.0 — 2026-12-15

- Dictionnaire FR/EN dans `app/AppLanguage.php` (zone personnalisable) ;
  `laLang()` et `new Language()` inchangés.
- Clé de session `lang` unifiée ; messages de validation, d'erreur, de
  connexion et flashs déplacés dans `AppLanguage`.
- Séparation CORE / zones personnalisables ; migrations métier dans
  `app/Database/Migrations/` ; `SlugsCli` dans `app/Database/Tools/`.
- Architecture à deux étages : services dans `app/Extras/`, façade globale mince.
- Pipeline de middlewares déclaré dans `AppConfigurations::MIDDLEWARE_GLOBAUX`.
- Cache Redis optionnel (`CACHE_DRIVER=redis`) avec repli fichier automatique.
- Chiffrement AES-256-GCM des colonnes sensibles avec rotation de clés.
- PHPStan niveau 8 et PHPUnit dans la CI ; `phpstan/phpstan` en dépendance dev.
- `APP_URL` aligné sur le serveur de développement ; `php -S` sert les assets.
