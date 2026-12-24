<?php

declare(strict_types=1);

namespace App\Perso\Http;

use App\AppConfigurations;

/**
 * Middleware de protection CSRF.
 *
 * Vérifie, pour chaque requête mutante (POST, PUT, PATCH, DELETE) non exemptée,
 * qu'un jeton valide accompagne la requête. Le jeton est cherché dans :
 *   1. le champ de formulaire défini par AppConfigurations::CSRF_FIELD ;
 *   2. l'en-tête HTTP défini par AppConfigurations::CSRF_HEADER (AJAX/htmx) ;
 *   3. l'en-tête classique X-CSRF-Token.
 *
 * En cas d'échec : réponse 419 (Page expirée) et arrêt du pipeline.
 *
 * @example
 *   $pipeline->pipe(new CsrfMiddleware());
 */
class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        if (!in_array($requete->methode(), AppConfigurations::CSRF_VERBES_PROTEGES, true)) {
            $next();
            return;
        }

        [$classe, $methode] = AppConfigurations::decomposerChemin($requete->chemin());

        if (AppConfigurations::csrfExempte($classe, $methode)) {
            $next();
            return;
        }

        $token = $this->extraireToken($requete);

        if ($token === '' || !$this->valider($token)) {
            $titre = function_exists('laLang') ? laLang('erreur_csrf_419_titre') : 'Page expirée';
            $message = function_exists('laLang')
                ? laLang('erreur_csrf_419_message')
                : 'Le jeton de sécurité est absent ou invalide. Rechargez la page puis réessayez.';
            $reponse->statut(419)
                ->sansCache()
                ->enTete('Cache-Control', 'no-store');
            $accept = (string) ($requete->enTete('Accept', '') ?? '');
            if ($requete->estAjax() || $requete->estHtmx() || str_contains($accept, 'application/json')) {
                $reponse->preparerJson(['erreur' => $message], 419);
            } else {
                $reponse->preparerHtml(
                    '<h1>419 — ' . $titre . '</h1><p>' . $message . '</p>'
                );
            }
            return;
        }

        $next();
    }

    /**
     * Extrait le jeton CSRF de la requête.
     *
     * Ordre : champ de formulaire, puis en-tête dédié (AJAX/htmx), puis
     * X-CSRF-Token en repli. Un jeton de forme invalide est ignoré sur
     * place : la valeur suivante n'est pas masquée par un tableau ou une
     * chaîne aberrante envoyée par un client.
     */
    protected function extraireToken(RequetePerso $requete): string
    {
        $candidats = [
            $requete->post(AppConfigurations::CSRF_FIELD),
            $requete->input(AppConfigurations::CSRF_FIELD),
            $requete->enTete(AppConfigurations::CSRF_HEADER),
            $requete->enTete('X-CSRF-Token'),
        ];

        foreach ($candidats as $candidat) {
            if (is_string($candidat) && ($jeton = trim($candidat)) !== '') {
                return $jeton;
            }
        }

        return '';
    }

    /**
     * Compare le jeton fourni au jeton de session.
     */
    protected function valider(string $token): bool
    {
        if (!function_exists('session')) {
            return false;
        }

        return session()->validateCsrfToken($token);
    }
}
