<?php

declare(strict_types=1);

namespace App;

/**
 * Configuration des URL et des règles d'entrée HTTP.
 *
 * Ce fichier est le SEUL endroit où l'on déclare :
 *   - le renommage des segments d'URL vers les classes de contrôleurs ;
 *   - le renommage des segments d'URL vers les méthodes ;
 *   - les routes publiques (accessibles sans authentification) ;
 *   - les extensions d'URL autorisées ;
 *   - les verbes HTTP autorisés par action (facultatif) ;
 *   - les exemptions CSRF et le périmètre du throttle.
 *
 * Le routeur (App\Perso\RouteurPerso) ne contient plus aucune table de
 * correspondance : il ne fait qu'appliquer ces règles. On peut donc changer
 * une URL sans toucher au moteur de routage.
 *
 * Le routage reste « intelligent » : /classe/methode/param1/param2, avec
 * transformation automatique des tirets et underscores en CamelCase.
 *
 * ZONE PERSONNALISABLE : contrairement au reste du CORE (app/Perso/), ce
 * fichier est prévu pour être adapté à chaque application. Il est le point
 * d'entrée unique de la configuration des URL.
 */
final class AppConfigurations
{
    // ─────────────────────────────────────────────────────────────
    // Identité de l'application
    // ─────────────────────────────────────────────────────────────

    /**
     * Nom public de l'application, repris dans les vues, les PDF exportés et
     * les pages d'erreur. Changer ce nom ne demande aucune autre modification.
     */
    public const NOM_APPLICATION = 'MabDJULU';

    /**
     * Nom du fichier de la base SQLite principale (sans l'extension .db),
     * placé dans PRIVATE_DB_PATH. Les bases secondaires gardent leur
     * propre nom, choisi au moment de leur création.
     */
    public const NOM_BASE_PRINCIPALE = 'mabdjulu';

    /** Nombre d'éléments par page par défaut (pagination générique). */
    public const ITEMS_PAR_PAGE = 15;

    /** Devise d'affichage par défaut quand aucune préférence n'est fournie. */
    public const DEVISE_FORMAT_DEFAUT = 'EUR';

    // ─────────────────────────────────────────────────────────────
    // Valeurs par défaut du routeur
    // ─────────────────────────────────────────────────────────────

    /** Contrôleur utilisé quand l'URL ne contient aucun segment. */
    public const CONTROLEUR_DEFAUT = 'accueil';

    /** Méthode utilisée quand l'URL ne contient qu'un segment. */
    public const METHODE_DEFAUT = 'index';

    /**
     * Active la page de connexion et l'authentification obligatoire.
     *
     * true  : un visiteur non connecté est redirigé vers /login et doit se
     *         connecter. Les rôles et les restrictions non-admin s'appliquent.
     * false : la page /login est désactivée et renvoie vers l'accueil. Aucune
     *         session utilisateur n'est exigée : les routes sont accessibles
     *         sans connexion et les rôles ne sont pas contrôlés. La session PHP
     *         reste utilisée pour le CSRF, la langue et les messages flash.
     */
    public const PAGE_LOGIN = true;

    /** Contrôleur de la page de connexion. */
    public const LOGIN = 'login';

    /** Contrôleur du tableau de bord après connexion. */
    public const DASHBOARD = 'accueil';

    // ─────────────────────────────────────────────────────────────
    // Renommage des segments d'URL
    // ─────────────────────────────────────────────────────────────

    /**
     * Alias de classe selon PAGE_LOGIN.
     *
     * 0 : sans page de connexion, /login affiche l'accueil.
     * 1 : /login reste le contrôleur de connexion.
     *
     * @var array<int, array<string, string>>
     */
    private const RENOMMAGES_LOGIN = [
        0 => [self::LOGIN => self::DASHBOARD],
        1 => [],
    ];

    /**
     * Segment d'URL => nom réel de la classe contrôleur.
     *
     * Vide par défaut : /factures/... appelle App\Controllers\Factures.
     * Exemple d'alias d'URL :
     *   'facturation' => 'factures',
     *
     * @var array<string, string>
     */
    public const RENOMMAGE_CLASSES = [
        // 'facturation' => 'factures',
    ];

    /**
     * Segment d'URL => nom réel de la méthode.
     *
     * Exemple :
     *   'edition' => 'editer',
     *
     * @var array<string, string>
     */
    public const RENOMMAGE_METHODES = [
        // 'edition' => 'editer',
    ];

    // ─────────────────────────────────────────────────────────────
    // Analyse des segments
    // ─────────────────────────────────────────────────────────────

    /**
     * Premiers segments interprétés comme des filtres de liste.
     *
     * /articles/q/foo/page/2 doit appeler Articles::index(q=foo, page=2)
     * et non Articles::q(). Ces segments sont donc réinjectés en paramètres.
     *
     * Vocabulaire générique ; une application peut en ajouter (ce fichier
     * est une zone personnalisable).
     *
     * @var list<string>
     */
    public const SEGMENTS_FILTRES = [
        'q', 'page', 'tout', 'tri', 'sens', 'tri2', 'sens2',
        'type', 'statut', 'annee', 'mois', 'date',
    ];

    /**
     * Extensions de fichier acceptées en fin d'URL.
     * Toute autre extension provoque une réponse 415.
     *
     * @var list<string>
     */
    public const EXTENSIONS_AUTORISEES = ['.mab', ''];

    // ─────────────────────────────────────────────────────────────
    // Routes publiques (sans authentification)
    // ─────────────────────────────────────────────────────────────

    /**
     * Contrôleurs accessibles sans être connecté.
     *
     * Source de vérité unique : AuthMiddleware et RouteurPerso lisent tous
     * les deux cette liste (auparavant elle était dupliquée dans les deux).
     *
     * @var list<string>
     */
    public const ROUTES_PUBLIQUES = [
        'login',
        'authenticate',
        'forgot-password',
        'reset-password',
    ];

    // ─────────────────────────────────────────────────────────────
    // Verbes HTTP par action (facultatif)
    // ─────────────────────────────────────────────────────────────

    /**
     * Verbes autorisés pour une action donnée.
     *
     * Clé   : 'controleur/methode' (noms réels, après renommage).
     * Valeur: liste de verbes acceptés.
     *
     * Une action absente de cette table est restreinte automatiquement si
     * son nom figure dans VERBES_DEFAUT_MUTANTS (POST uniquement). Les autres
     * actions conservent le comportement historique (GET et POST acceptés).
     *
     * Exemple :
     *   'articles/supprimer' => ['POST'],
     *   'factures/creer'     => ['GET', 'POST'],
     *
     * @var array<string, list<string>>
     */
    public const VERBES_ACTIONS = [
        'login/authenticate' => ['POST'],
        'login/logout'       => ['POST'],
    ];

    /**
     * Noms d'actions considérées comme des écritures : par défaut POST seulement.
     *
     * @var list<string>
     */
    public const VERBES_DEFAUT_MUTANTS = [
        'enregistrer', 'sauvegarder', 'supprimer', 'traiter',
        'update', 'store', 'save', 'insert', 'delete', 'destroy',
    ];

    // ─────────────────────────────────────────────────────────────
    // CSRF
    // ─────────────────────────────────────────────────────────────

    /** Nom du champ caché portant le jeton CSRF dans les formulaires. */
    public const CSRF_FIELD = 'le__csrf';

    /** En-tête accepté pour les requêtes AJAX / htmx. */
    public const CSRF_HEADER = 'X-CSRF-Token';

    /** Verbes soumis à la vérification CSRF. */
    public const CSRF_VERBES_PROTEGES = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Routes exemptées de CSRF.
     *
     * Formats acceptés : '*' (tout), 'classe' (toutes ses méthodes),
     * 'classe/methode'. À utiliser uniquement pour des points d'entrée
     * réellement non authentifiés (webhooks signés, etc.).
     *
     * @var list<string>
     */
    public const CSRF_EXEMPTIONS = [
        // 'webhooks/externe',
    ];

    // ─────────────────────────────────────────────────────────────
    // Limitation de débit (throttle)
    // ─────────────────────────────────────────────────────────────

    /**
     * Contrôleurs soumis au throttle (routes d'authentification par défaut).
     *
     * @var list<string>
     */
    public const THROTTLE_ROUTES = [
        'login', 'authenticate', 'forgot-password', 'reset-password',
    ];

    /** Nombre maximal de requêtes dans la fenêtre. */
    public const THROTTLE_MAX = 12;

    /** Durée de la fenêtre, en secondes. */
    public const THROTTLE_FENETRE = 60;

    /**
     * Middlewares globaux quand la page de connexion est active.
     *
     * @var list<class-string<\App\Perso\Http\MiddlewareInterface>>
     */
    private const MIDDLEWARES_AVEC_AUTH = [
        \App\Perso\Http\ThrottleMiddleware::class,
        \App\Perso\Http\CsrfMiddleware::class,
        \App\Perso\Http\AuthMiddleware::class,
        \App\Perso\Http\SecurityHeadersMiddleware::class,
        \App\Perso\Http\CacheHeadersMiddleware::class,
        \App\Extras\Http\ActivationDebugParDefautMiddleware::class,
        \App\Perso\Http\DebugToolbarMiddleware::class,
    ];

    /**
     * Middlewares globaux quand la page de connexion est désactivée.
     *
     * @var list<class-string<\App\Perso\Http\MiddlewareInterface>>
     */
    private const MIDDLEWARES_SANS_AUTH = [
        \App\Perso\Http\ThrottleMiddleware::class,
        \App\Perso\Http\CsrfMiddleware::class,
        \App\Perso\Http\SecurityHeadersMiddleware::class,
        \App\Perso\Http\CacheHeadersMiddleware::class,
        \App\Extras\Http\ActivationDebugParDefautMiddleware::class,
        \App\Perso\Http\DebugToolbarMiddleware::class,
    ];

    /**
     * Middlewares globaux, exécutés dans cet ordre pour chaque requête.
     *
     * Zone personnalisable : ajouter, retirer ou réordonner un middleware ne
     * demande aucune modification du CORE. Une sous-classe de BaseControllers
     * peut aussi surcharger enregistrerMiddlewaresGlobaux().
     *
     * Le throttle n'est posé que si la classe courante est concernée par
     * THROTTLE_ROUTES. AuthMiddleware n'est chargé que si PAGE_LOGIN=true.
     */
    // @phpstan-ignore ternary.alwaysTrue
    public const MIDDLEWARE_GLOBAUX = self::PAGE_LOGIN
        ? self::MIDDLEWARES_AVEC_AUTH
        : self::MIDDLEWARES_SANS_AUTH;

    // ─────────────────────────────────────────────────────────────
    // Autorisations des comptes non administrateurs
    // ─────────────────────────────────────────────────────────────

    /**
     * Accès ouverts aux comptes non administrateurs.
     *
     * Chaque entrée est « controleur » (toutes ses méthodes) ou
     * « controleur/methode ». Les noms sont les VRAIS noms de classes et de
     * méthodes (après renommage par RENOMMAGE_CLASSES / RENOMMAGE_METHODES).
     *
     * Les règles portant sur les données de l'utilisateur (sa fiche, sa photo)
     * restent du ressort de AuthMiddleware, qui compare l'identifiant d'URL à
     * celui de l'utilisateur connecté.
     *
     * @var list<string>
     */
    public const ACCES_NON_ADMIN = [
        // 'profil',
        // 'profil/editer',
        // 'preferences',
    ];

    // ─────────────────────────────────────────────────────────────
    // Méthodes du moteur non routables
    // ─────────────────────────────────────────────────────────────

    /**
     * Méthodes publiques du moteur (routeur, contrôleur de base) qu'une URL
     * ne doit jamais pouvoir déclencher.
     *
     * Le routeur refuse par défaut toute méthode déclarée par BaseControllers
     * ou RouteurPerso ; cette liste couvre en plus les méthodes « magiques »
     * et les utilitaires exposés par les traits.
     *
     * @var list<string>
     */
    /**
     * Rôles intégrés et leur niveau hiérarchique (le plus élevé en premier).
     *
     * @var array<string, int>
     */
    public const ROLES_HIERARCHIE = [
        'programmeur' => 4,
        'admin'       => 3,
        'utilisateur' => 2,
        'invite'      => 1,
    ];

    /**
     * Matrice de permissions par rôle ('*' = toutes les permissions).
     *
     * @var array<string, list<string>>
     */
    public const ROLES_PERMISSIONS = [
        'programmeur' => ['*'],
        'admin'       => ['*'],
        'utilisateur' => ['lire', 'creer', 'modifier', 'exporter', 'demander'],
        'invite'      => ['lire'],
    ];

    /**
     * Préférences optionnelles lues sur l'utilisateur à la connexion.
     *
     * clé de session => colonne de la table users, ou
     * ['colonne' => 'nom', 'type' => 'bool_oui'] pour un indicateur 'Y'.
     * Une colonne absente est simplement ignorée.
     *
     * @var array<string, string|array{colonne: string, type: string}>
     */
    public const PREFERENCES_UTILISATEUR = [
        'image_user' => 'picture',
        'menu_user'  => ['colonne' => 'menu_reduit', 'type' => 'bool_oui'],
        // Préférences supplémentaires d'une application (colonnes ajoutées par
        // ses migrations), par exemple :
        // 'langue_user' => 'langue',
        // 'theme_user'  => 'theme',
    ];

    /**
     * Classe du fournisseur d'utilisateurs pour l'authentification.
     *
     * Doit implémenter App\Extras\Auth\UserProviderInterface.
     *
     * @var class-string
     */
    public const FOURNISSEUR_UTILISATEURS = \App\Models\UsersModels::class;

    public const ACTIONS_INTERDITES = [
        'actions', 'run', 'go',
        'to', 'with', 'requete', 'reponse', 'pdo', 'pdoGle',
        'classe', 'methode', 'param', 'extension', 'ext',
        'login', 'dashboard', 'favicon', 'url', 'base_url',
        'assets', 'images', 'getDirectory', 'fichierControleur',
        'isPublicRoute', 'getMiddlewarePipeline', 'isConnected',
        'methodeHttp', 'estGet', 'estPost', 'estAjax', 'estHtmx',
        'enTeteHttp', 'input', 'etatListe', 'argent', 'views', 'view',
        'erreurControleur', 'erreurMethode', 'refuserSiNonAdmin',
        'refuserSiNonAutorise', 'exigerRole', 'exigerPermission',
    ];

    // ─────────────────────────────────────────────────────────────
    // Proxys de confiance
    // ─────────────────────────────────────────────────────────────

    /**
     * Adresses IP des proxys autorisés à fournir X-Forwarded-For.
     *
     * Vide = on ne fait confiance qu'à REMOTE_ADDR (recommandé sans proxy).
     *
     * @var list<string>
     */
    public const TRUSTED_PROXIES = [
        // '127.0.0.1',
    ];

    // ─────────────────────────────────────────────────────────────
    // API (NE PAS MODIFIER)
    // ─────────────────────────────────────────────────────────────

    /**
     * Applique le renommage de classe.
     *
     * @param string $segment Segment d'URL brut (1er segment).
     * @return string Nom réel du contrôleur (sans majuscule forcée).
     */
    public static function classe(string $segment): string
    {
        /** @var array<string, string> $renommages */
        $renommages = self::RENOMMAGES_LOGIN[(int) self::PAGE_LOGIN]
            + self::RENOMMAGE_CLASSES;
        return $renommages[$segment] ?? $segment;
    }

    /**
     * Applique le renommage de méthode.
     *
     * @param string $methode Segment d'URL brut (2e segment).
     * @return string Nom réel de la méthode.
     */
    public static function methode(string $methode): string
    {
        /** @var array<string, string> $renommages */
        $renommages = self::RENOMMAGE_METHODES;
        return $renommages[$methode] ?? $methode;
    }

    /**
     * Une méthode est-elle interdite au routage (moteur, méthode magique) ?
     */
    public static function actionInterdite(string $methode): bool
    {
        $methode = strtolower($methode);

        if (str_starts_with($methode, '__')) {
            return true;
        }

        foreach (self::ACTIONS_INTERDITES as $interdite) {
            if (strtolower($interdite) === $methode) {
                return true;
            }
        }

        return false;
    }

    /**
     * La route est-elle publique (aucune authentification requise) ?
     *
     * @param string $classe Nom réel du contrôleur (après renommage).
     */
    public static function estRoutePublique(string $classe): bool
    {
        return in_array($classe, self::ROUTES_PUBLIQUES, true);
    }

    /**
     * Verbes autorisés pour une action, ou null si aucune restriction.
     *
     * @param string $classe  Nom réel du contrôleur.
     * @param string $methode Nom réel de la méthode.
     * @return list<string>|null
     */
    public static function verbesAutorises(string $classe, string $methode): ?array
    {
        $cle = $classe . '/' . $methode;
        if (isset(self::VERBES_ACTIONS[$cle])) {
            return self::VERBES_ACTIONS[$cle];
        }

        if (in_array(strtolower($methode), self::VERBES_DEFAUT_MUTANTS, true)) {
            return ['POST'];
        }

        return null;
    }

    /**
     * La route est-elle exemptée de la vérification CSRF ?
     *
     * @param string $classe  Nom réel du contrôleur.
     * @param string $methode Nom réel de la méthode.
     */
    public static function csrfExempte(string $classe, string $methode): bool
    {
        /** @var list<string> $exemptions */
        $exemptions = self::CSRF_EXEMPTIONS;
        foreach ($exemptions as $regle) {
            if ($regle === '*' || $regle === $classe || $regle === $classe . '/' . $methode) {
                return true;
            }
        }

        return false;
    }

    /**
     * Le contrôleur est-il soumis au throttle ?
     */
    public static function throttleConcerne(string $classe): bool
    {
        return in_array($classe, self::THROTTLE_ROUTES, true);
    }

    /**
     * L'accès est-il explicitement ouvert aux comptes non administrateurs ?
     *
     * @param string $classe  Nom réel du contrôleur.
     * @param string $methode Nom réel de la méthode.
     */
    public static function accesNonAdminAutorise(string $classe, string $methode): bool
    {
        $methode = strtolower($methode);

        /** @var list<string> $acces */
        $acces = self::ACCES_NON_ADMIN;
        foreach ($acces as $regle) {
            $regle = strtolower($regle);

            if ($regle === $classe || $regle === $classe . '/' . $methode) {
                return true;
            }
        }

        return false;
    }

    /**
     * Vérifie l'appartenance d'une méthode à une liste configurée, sans
     * tenir compte de la casse (le routeur accepte « marquerLu » comme
     * « marquerlu »).
     *
     * @param list<string> $liste   Liste de référence.
     * @param string       $methode Nom réel de la méthode.
     */
    public static function methodeDansListe(array $liste, string $methode): bool
    {
        return in_array(strtolower($methode), array_map('strtolower', $liste), true);
    }

    /**
     * Décompose un chemin d'URL en [classe, méthode] selon les règles
     * de renommage et de filtres, sans instancier le routeur.
     *
     * Utilisé par les middlewares (CSRF, throttle) qui ne reçoivent que la
     * requête HTTP, pas le routeur.
     *
     * @param string $chemin Chemin brut (ex. '/articles/editer/12').
     * @return array{0: string, 1: string} [classe réelle, méthode réelle]
     */
    public static function decomposerChemin(string $chemin): array
    {
        $chemin = (string) parse_url($chemin, PHP_URL_PATH);
        $segments = array_values(array_filter(explode('/', $chemin), static fn(string $s): bool => $s !== ''));

        $classe = self::classe($segments[0] ?? self::CONTROLEUR_DEFAUT);

        // Un filtre ou un numéro en 2e position signifie « index » avec des
        // paramètres. Le reste du chemin est transmis au contrôleur sous le
        // même nom qu'avec le routeur ($param1, $param2, …), afin que la
        // décomposition et le routage ne puissent pas diverger.
        if (in_array($segments[1] ?? '', self::SEGMENTS_FILTRES, true) || is_numeric($segments[1] ?? '')) {
            $methode = self::METHODE_DEFAUT;
        } else {
            $methode = $segments[1] ?? self::METHODE_DEFAUT;
        }

        return [self::classe($classe), self::methode($methode)];
    }

    /**
     * Décompose un chemin d'URL en [classe, méthode, paramètres].
     *
     * Variante de decomposerChemin() conservant tous les paramètres utiles :
     * les filtres « index » sont absorbés, les extensions autorisées sont
     * retirées et le nom de méthode reçoit le même formatage camelCase que
     * dans le routeur (dessin-du-jour → dessinDuJour).
     *
     * @param string $chemin Chemin brut (ex. '/articles/dessin-du-jour/12').
     * @return array{0: string, 1: string, 2: list<string>}
     */
    public static function decomposerCheminComplet(string $chemin): array
    {
        $chemin = (string) parse_url($chemin, PHP_URL_PATH);
        $segments = array_values(array_filter(explode('/', $chemin), static fn(string $s): bool => $s !== ''));

        $classe = $segments[0] ?? self::CONTROLEUR_DEFAUT;
        array_shift($segments);

        $methode = $segments[0] ?? self::METHODE_DEFAUT;
        if (!empty($segments) && !in_array($methode, self::SEGMENTS_FILTRES, true) && !is_numeric($methode)) {
            array_shift($segments);
            $methode = self::formatSegment($methode, false);
        } else {
            $methode = self::METHODE_DEFAUT;
        }

        $parametres = [];
        foreach ($segments as $segment) {
            if (in_array($segment, self::SEGMENTS_FILTRES, true)) {
                continue;
            }
            $parametres[] = self::retirerExtension($segment);
        }

        return [self::classe($classe), self::methode($methode), $parametres];
    }

    /**
     * Retire l'extension d'un segment si elle figure dans la liste blanche.
     */
    private static function retirerExtension(string $segment): string
    {
        $extension = pathinfo($segment, PATHINFO_EXTENSION);

        if ($extension !== '' && in_array('.' . strtolower($extension), self::EXTENSIONS_AUTORISEES, true)) {
            return pathinfo($segment, PATHINFO_FILENAME);
        }

        return $segment;
    }

    /**
     * Transforme un segment « en-tirets » ou « en_underscores » en CamelCase.
     *
     * Même règle que RouteurPerso::formatSegment(), dupliquée ici pour que
     * les middlewares puissent normaliser une méthode sans instancier le
     * routeur.
     *
     * @param string $segment Segment d'URL.
     * @param bool   $ucFirst Mettre la première lettre en majuscule.
     */
    private static function formatSegment(string $segment, bool $ucFirst): string
    {
        if (!str_contains($segment, '-') && !str_contains($segment, '_')) {
            return $ucFirst ? ucfirst($segment) : $segment;
        }

        $delimiter = str_contains($segment, '-') ? '-' : '_';
        $formatted = array_map('ucfirst', explode($delimiter, $segment));

        return $ucFirst
            ? implode('', $formatted)
            : lcfirst(implode('', $formatted));
    }
}
