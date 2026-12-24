<?php

declare(strict_types=1);

namespace App\Perso\Http;

use App\AppConfigurations;
use App\Extras\Auth\AuthorizationService;

/**
 * Middleware d'authentification et d'autorisation pour MabDJULU.
 *
 * Ce middleware encapsule la logique d'authentification qui était auparavant
 * dans BaseControllers::run() :
 *   1. Gestion des utilisateurs non connectés (routes publiques vs privées)
 *   2. Restrictions d'accès pour les non-admins (tableau de bord uniquement)
 *
 * Usage :
 *   $pipeline->pipe(new AuthMiddleware($this));
 *
 * Le middleware passe la main ($next) uniquement si l'accès est autorisé.
 * En cas de refus, il redirige ou affiche la page de connexion.
 */
class AuthMiddleware implements MiddlewareInterface
{
    private AuthorizationService $autorisation;

    /**
     * @param object $app Contrôleur en cours (expose classe(), methode(), param()).
     * @param AuthorizationService|null $autorisation Politique d'autorisation injectable.
     */
    public function __construct(
        private object $app,
        ?AuthorizationService $autorisation = null
    ) {
        $this->autorisation = $autorisation ?? new AuthorizationService();
    }

    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        // Contexte de routage décodé une seule fois pour toute la requête.
        $this->contexte ??= $this->extraireContexte($requete);

        // Utilisateurs non connectés
        if (!$this->isConnected()) {
            if ($this->isPublicRoute()) {
                $this->afficherLogin();
            } else {
                $this->redirigerVersLogin();
            }
            return;
        }

        // Restrictions pour les non-admins
        if (!$this->autorisation->estAdmin()) {
            if ($this->doitRefuserAcces()) {
                return;
            }
        }

        // Routes publiques : redirection vers le dashboard si déjà connecté.
        // Une méthode explicitement déclarée (logout, authenticate…) est
        // exécutée ; la méthode par défaut « index » correspond à la page de
        // connexion et redirige donc vers le dashboard.
        if ($this->isPublicRoute()) {
            $methodeDeclaree = method_exists($this->app, 'methode')
                ? strtolower((string) $this->app->methode())
                : '';
            if (!$this->autorisation->doitRedirigerRoutePublique($methodeDeclaree)) {
                $next();
                return;
            }
            $this->redirigerVersDashboard();
            return;
        }

        $next();
    }

    /**
     * Contexte {classe, methode, parametres} de la requête courante.
     *
     * @var array{classe: string, methode: string, parametres: list<string>}|null
     */
    private ?array $contexte = null;

    /**
     * Clé lue dans le contexte de routage, avec repli sur la valeur par
     * défaut si la décomposition n'a pas produit la clé attendue.
     */
    private function contexte(string $cle, string $defaut): string
    {
        $this->chargerContexte();
        $valeur = $this->contexte[$cle] ?? $defaut;

        return is_string($valeur) ? $valeur : $defaut;
    }

    /**
     * Décompose REQUEST_URI si le contexte n'a pas encore été lu.
     *
     * Public pour permettre d'exercer la décomposition hors pipeline
     * (console, tests) sans passer par handle().
     */
    public function chargerContexte(?RequetePerso $requete = null): void
    {
        if ($this->contexte === null || $requete !== null) {
            $this->contexte = $this->extraireContexte($requete ?? new RequetePerso());
        }
    }

    /**
     * Le contrôleur en cours, normalisé comme le routeur le ferait.
     *
     * Le contrôleur est autoritaire : il connaît déjà la classe, la méthode
     * et les paramètres effectifs (extension retirée, filtres absorbés).
     * La décomposition du chemin ne sert que de repli, y compris lorsque le
     * middleware est exercé hors routeur (tests, CLI).
     */
    public function classe(): string
    {
        $classe = method_exists($this->app, 'classe') ? (string) $this->app->classe() : '';

        if ($classe !== '') {
            return $classe;
        }

        $this->chargerContexte();

        return $this->contexte('classe', AppConfigurations::CONTROLEUR_DEFAUT);
    }

    public function methode(): string
    {
        if (method_exists($this->app, 'methode')) {
            $methode = (string) $this->app->methode();
            if ($methode !== '') {
                return $methode;
            }
        }


        return $this->contexte('methode', AppConfigurations::METHODE_DEFAUT);
    }

    /**
     * Paramètre n° $index (1-based) de la requête courante.
     */
    public function parametre(int $index): ?string
    {
        if (method_exists($this->app, 'param')) {
            $param = $this->app->param($index);
            if ($param !== null && $param !== '') {
                return (string) $param;
            }
        }


        $this->chargerContexte();

        return $this->contexte['parametres'][$index - 1] ?? null;
    }

    /**
     * @param RequetePerso $requete Requête HTTP courante.
     * @return array{classe: string, methode: string, parametres: list<string>}
     */
    private function extraireContexte(RequetePerso $requete): array
    {
        try {
            [$classe, $methode, $parametres] = AppConfigurations::decomposerCheminComplet($requete->chemin());

            return [
                'classe' => $classe,
                'methode' => $methode,
                'parametres' => $parametres,
            ];
        } catch (\Throwable) {
            return [
                'classe' => AppConfigurations::CONTROLEUR_DEFAUT,
                'methode' => AppConfigurations::METHODE_DEFAUT,
                'parametres' => [],
            ];
        }
    }

    /**
     * Vérifie si la route actuelle est publique.
     */
    public function isPublicRoute(): bool
    {
        return $this->autorisation->estRoutePublique($this->classe());
    }

    /**
     * Vérifie si l'utilisateur est connecté.
     */
    public function isConnected(): bool
    {
        return \getSess('CONNEXION') === 'oui';
    }

    /**
     * Affiche la page de connexion (route publique non connecté).
     */
    protected function afficherLogin(): void
    {
        (new \App\Controllers\Login())->index();
    }

    /**
     * Redirige vers la page de connexion.
     */
    protected function redirigerVersLogin(): void
    {
        \redirect()->to($this->route('login', 'login'));
    }

    /**
     * Redirige vers le tableau de bord.
     */
    protected function redirigerVersDashboard(): void
    {
        \redirect()->to($this->route('dashboard', 'dashboard'));
    }

    /**
     * URL d'une route connue du contrôleur, ou repli sur une route littérale.
     *
     * Évite de dépendre d'un accesseur précis du contrôleur : AuthMiddleware
     * peut ainsi être exercé avec n'importe quel contrôleur (ou en CLI).
     */
    public function route(string $accesseur, string $repli): string
    {
        if (method_exists($this->app, $accesseur)) {
            $url = $this->app->{$accesseur}();
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        return $repli;
    }

    /**
     * Vérifie si les restrictions non-admins doivent bloquer l'accès.
     *
     * @return bool true si l'accès doit être bloqué (redirection effectuée).
     */
    private function doitRefuserAcces(): bool
    {
        $classe = $this->classe();
        $methode = $this->methode();

        if ($this->autorisation->peutAccederNonAdmin($classe, $methode)) {
            return false;
        }

        $this->redirigerVersDashboard();
        return true;
    }
}
