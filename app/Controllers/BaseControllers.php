<?php

declare(strict_types=1);

namespace App\Controllers;

use App\AppConfigurations;
use App\Perso\RouteurPerso;
use App\Perso\TraitsCommuns;
use App\Perso\TraitsPostsCommuns;
use App\Perso\LogsPerso;
use App\Perso\Http\MiddlewarePipeline;
use App\Perso\Http\MiddlewareInterface;

use App\Perso\LoggerInterface;

/**
 * Contrôleur de base pour toutes les pages.
 */
class BaseControllers extends RouteurPerso implements \App\Extras\Http\RouteContextInterface
{
    protected LoggerInterface $logger;

    /** @var MiddlewarePipeline Pipeline de middlewares HTTP */
    protected MiddlewarePipeline $middlewarePipeline;

    use TraitsCommuns;
    use TraitsPostsCommuns;

    public function __construct()
    {
        parent::__construct();
        require_once dirname(__FILE__, 2) . '/Perso/Communs.php';
        defined('WRITABLE_PATH') || define('WRITABLE_PATH', dirname(__FILE__,3).'/writable/');

        // Initialisation du logger MabDJULU (LogsPerso, type Monolog)
        $this->logger = new LogsPerso('mabdjululogs', WRITABLE_PATH . 'logs/', LogsPerso::WARNING, 'logs_errors');

        // Pipeline de middlewares (vide par défaut, peuplé par les middlewares globaux)
        $this->middlewarePipeline = new MiddlewarePipeline();
        $this->enregistrerMiddlewaresGlobaux();
    }

    /**
     * Enregistre les middlewares globaux appliqués à toutes les requêtes.
     * Les sous-classes peuvent surcharger cette méthode pour ajouter des middlewares.
     */
    protected function enregistrerMiddlewaresGlobaux(): void
    {
        foreach (AppConfigurations::MIDDLEWARE_GLOBAUX as $classeMiddleware) {
            $middleware = $this->creerMiddleware($classeMiddleware);
            if ($middleware instanceof MiddlewareInterface) {
                $this->middlewarePipeline->pipe($middleware);
            }
        }
    }

    /**
     * Instancie un middleware configuré.
     *
     * Seuls ThrottleMiddleware et AuthMiddleware ont besoin d'un contexte ;
     * tout autre middleware est instancié sans argument, ce qui permet
     * d'ajouter un middleware d'application en une ligne de configuration.
     */
    protected function creerMiddleware(string $classeMiddleware): ?MiddlewareInterface
    {
        return match ($classeMiddleware) {
            \App\Perso\Http\ThrottleMiddleware::class => AppConfigurations::throttleConcerne($this->classe())
                ? new \App\Perso\Http\ThrottleMiddleware(
                    AppConfigurations::THROTTLE_MAX,
                    AppConfigurations::THROTTLE_FENETRE,
                    WRITABLE_PATH . 'cache/throttle/'
                )
                : null,
            \App\Perso\Http\AuthMiddleware::class => new \App\Perso\Http\AuthMiddleware($this),
            default => class_exists($classeMiddleware) && is_subclass_of($classeMiddleware, MiddlewareInterface::class)
                ? new $classeMiddleware()
                : null,
        };
    }


    /**
     * Retourne le pipeline de middlewares (pour configuration).
     */
    public function getMiddlewarePipeline(): MiddlewarePipeline
    {
        return $this->middlewarePipeline;
    }

    /**
     * Lance le contrôleur approprié en fonction de l'URL et de l'authentification.
     *
     * Utilise des clauses de garde (guard clauses) pour un flux linéaire et lisible :
     *   1. Vérifie l'existence du fichier contrôleur.
     *   2. Gère les utilisateurs non connectés (route publique → page login, sinon → redirection login).
     *   3. Exécute le contrôleur pour les routes privées, ou redirige vers l'accueil pour les routes publiques.
     */
    public function run(): void
    {
        // AuthMiddleware gère : vérification contrôleur, auth, restrictions non-admins
        $this->middlewarePipeline->run(
            $this->requete(),
            $this->reponse(),
            function (): void {
                $this->go();
            }
        );
        $this->reponse()->envoyer();
    }

    /**
     * Vérifie si l'utilisateur est connecté.
     */
    public function isConnected(): bool
    {
        return getSess('CONNEXION') === 'oui';
    }

    /**
     * Instancie le contrôleur et exécute la méthode demandée.
     */
    protected function go(): mixed
    {
        $controleur = $this->formatControleur();
        $classe = null;
        if (class_exists(\MabDJULU\ModuleKit\Registre::class)) {
            // MabDJULU 1.3 : contrôleur fourni par un module actif.
            $classe = \MabDJULU\ModuleKit\Registre::obtenir()->resoudreControleur($controleur);
        }
        $classe ??= '\\App\\Controllers\\' . ucfirst($controleur);
        $methode = $this->methode();

        if (!class_exists($classe)) {
            $this->erreurControleur();
            return null;
        }

        // Contrôle du verbe HTTP si l'action est déclarée dans AppConfigurations.
        $verbes = AppConfigurations::verbesAutorises($this->classe(), $methode);
        if ($verbes !== null && !in_array($this->requete()->methode(), $verbes, true)) {
            $this->reponse()->statut(405)
                ->enTete('Allow', implode(', ', $verbes))
                ->sansCache();
            $app = $this;
            $type = '405';
            $contexte = [];
            $gabarit = dirname(__FILE__, 2) . '/Views/erreurs/template_erreur.php';
            if (is_file($gabarit)) {
                require $gabarit;
            } else {
                echo '<h1>405</h1>';
            }
            return null;
        }

        $instance = new $classe();
        $methode = $methode !== '' ? $methode : AppConfigurations::METHODE_DEFAUT;

        if (!$this->methodeRoutable($instance, $methode)) {
            $this->erreurMethode();
            return null;
        }

        $instance->$methode();

        return null;
    }

    /**
     * La méthode demandée peut-elle être exposée par l'URL ?
     *
     * Seules les méthodes déclarées par le contrôleur lui-même sont
     * routables : les méthodes du moteur (RouteurPerso, BaseControllers), les
     * méthodes magiques et les utilitaires des traits ne le sont jamais.
     *
     * Un contrôleur peut restreindre davantage en définissant
     * public function actions(): array (liste blanche explicite).
     */
    protected function methodeRoutable(object $instance, string $methode): bool
    {
        if (AppConfigurations::actionInterdite($methode) || !is_callable([$instance, $methode])) {
            return false;
        }

        if (method_exists($instance, 'actions')) {
            $autorisees = $instance->actions();
            if (is_array($autorisees)) {
                $autorisees = array_map(static fn($a): string => strtolower((string) $a), $autorisees);
                return in_array(strtolower($methode), $autorisees, true);
            }
        }

        try {
            $reflexion = new \ReflectionMethod($instance, $methode);
        } catch (\ReflectionException) {
            return false;
        }

        return !in_array(
            $reflexion->getDeclaringClass()->getName(),
            [\App\Perso\RouteurPerso::class, self::class],
            true
        );
    }

    /**
     * Affiche une erreur 404 (contrôleur introuvable).
     */
    protected function erreurControleur(): mixed
    {
        $this->reponse()->statut(404)->sansCache();
        $app = $this;
        if (defined('ERREUR_CONTROLEUR') && is_file(ERREUR_CONTROLEUR)) {
            require ERREUR_CONTROLEUR;
        } else {
            echo '<h1>404 — Contrôleur introuvable</h1>';
        }
        \terminerRequete();
    }

    /**
     * Affiche une erreur 404 (méthode introuvable).
     */
    protected function erreurMethode(): mixed
    {
        $this->reponse()->statut(404)->sansCache();
        $app = $this;
        if (defined('ERREUR_METHODE') && is_file(ERREUR_METHODE)) {
            require ERREUR_METHODE;
        } else {
            echo '<h1>404 — Méthode introuvable</h1>';
        }
        \terminerRequete();
    }

    /**
     * Affiche une vue.
     *
     * @param string $lien   Chemin de la vue.
     * @param mixed  $donnees Données à passer à la vue.
     */
    public function views(string $lien = "", $donnees = null): mixed
    {
        return views($lien, $donnees);
    }

    /**
     * Lit l'état d'une liste en fusionnant les entrées de la requête
     * (input(), GET + POST) avec l'état mémorisé en session, puis mémorise
     * l'état normalisé (section 33 — persistance de l'état des listes).
     *
     * Un chargement sans aucun paramètre de liste (menu, nouvel onglet,
     * reconnexion) restaure le dernier état : recherche, filtres, tri et
     * page sont retrouvés tels quels.
     *
     * @param string $cle     Clé de mémorisation (ex. 'articles').
     * @param array<string, mixed>  $defauts Défauts : clé d'état => valeur par défaut.
     * @param array<string, string> $champs  Entrée de requête => clé d'état.
     * @return array<string, mixed> État normalisé (clés d'état => valeur).
     */
    protected function etatListe(string $cle, array $defauts, array $champs): array
    {
        $memoire = (array) session()->get('etat_liste_' . $cle, []);
        $segments = $this->lireSegmentsAssoc();
        $etat = [];
        foreach ($champs as $entree => $cleEtat) {
            // Priorité : segments d'URL (param) > input (GET/POST/JSON) > mémoire > défaut
            $valeur = $segments[$entree] ?? $this->input($entree);
            // Pour 'page' on accepte aussi le cas positionnel legacy /index/2 ou /index/tout
            if ($valeur === null && $cleEtat === 'page' && isset($segments['page'])) {
                $valeur = $segments['page'];
            }
            $etat[$cleEtat] = $valeur !== null ? $valeur : ($memoire[$cleEtat] ?? $defauts[$cleEtat]);
        }
        // Gestion du flag 'tout' (segment sans valeur) : si présent, on le propage via 'tout' dans l'état
        if (isset($segments['tout'])) {
            $etat['_tout'] = true;
        } elseif ($this->input('tout') !== null) {
            $etat['_tout'] = true;
        }
        session()->set('etat_liste_' . $cle, $etat);
        return $etat;
    }

    /**
     * Helper pour les listes ayant déjà migré pagination en segments.
     * Retourne [page, tout] en tenant compte de /page/N et /tout.
     *
     * @param array<string, mixed> $etat
     * @return array{0: int, 1: bool}
     */
    protected function pageEtToutDepuisSegments(array $etat, int $defautPage = 1): array
    {
        $segments = $this->lireSegmentsAssoc();
        $tout = isset($segments['tout']) || $this->input('tout') !== null || ($etat['_tout'] ?? false);
        // Page depuis segments 'page' ou positionnel param(1) legacy
        $pageSeg = $segments['page'] ?? null;
        if ($pageSeg === null) {
            $p1 = $this->param(1);
            if ($p1 === 'tout') {
                $tout = true;
                $pageSeg = $this->param(2);
            } elseif (is_numeric($p1)) {
                $pageSeg = $p1;
            }
        }
        $page = $tout ? 1 : max(1, (int) ($pageSeg ?? $etat['page'] ?? $defautPage));
        return [$page, $tout];
    }

    /**
     * Le connecté a-t-il tous les droits?
     */
    public function isProgrammeur(): bool
    {
        return isProgrammeur();
    }

    /**
     * Rôle courant de l'utilisateur connecté, normalisé ('programmeur', 'admin',
     * 'utilisateur' ou 'invite') — lu dans la session (section 34).
     */
    public function role(): string
    {
        return \App\Perso\RolesPerso::role();
    }

    /**
     * L'utilisateur connecté a-t-il l'un des rôles donnés (hiérarchie incluse) ?
     */
    public function estRole(string ...$roles): bool
    {
        return \App\Perso\RolesPerso::estRole(...$roles);
    }

    /**
     * L'utilisateur connecté a-t-il la permission demandée ?
     */
    public function peut(string $permission): bool
    {
        return \App\Perso\RolesPerso::peut($permission);
    }

    /**
     * Bloque l'action (flash + redirection) si le rôle est insuffisant.
     */
    public function exigerRole(string ...$roles): void
    {
        \App\Perso\RolesPerso::exigerRole(...$roles);
    }

    /**
     * Bloque l'action (flash + redirection) si la permission est absente.
     */
    public function exigerPermission(string $permission): void
    {
        \App\Perso\RolesPerso::exigerPermission($permission);
    }

    /**
     * Refuse la mutation si l'utilisateur n'est pas administrateur.
     *
     * @return bool true si l'action doit être interrompue (accès refusé).
     */
    protected function refuserSiNonAdmin(): bool
    {
        if (\App\Perso\RolesPerso::estAdmin()) {
            return false;
        }
        if ($this->estHtmx()) {
            echo '<div class="alert alert-danger">' . (new \App\Perso\Language())->laLang('refus_admin_seuls') . '</div>';
        } else {
            setFlash('erreur', \App\Perso\ErreursPerso::danger((new \App\Perso\Language())->laLang('refus_droits_insuffisants')));
            if (function_exists('redirect')) {
                redirect()->to($this->dashboard());
            }
        }
        return true;
    }

    /**
     * Objet PDO particulier
     */
    public function pdo(): \PDO
    {
        $pdo = \App\Perso\SQLPerso::sqlite3(getSess('choix_bdd'));
        if (!$pdo instanceof \PDO) {
            throw new \RuntimeException((new \App\Perso\Language())->laLang('db_connexion_impossible'));
        }
        return $pdo;
    }

    /**
     * Objet PDO général
     */
    public function pdoGle(): \PDO
    {
        $pdo = \App\Perso\SQLPerso::sqlite3();
        if (!$pdo instanceof \PDO) {
            throw new \RuntimeException((new \App\Perso\Language())->laLang('db_connexion_impossible'));
        }
        return $pdo;
    }
}