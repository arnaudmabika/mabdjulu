<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Interface de middleware HTTP pour MabDJULU.
 *
 * Un middleware intercepte la requête AVANT le contrôleur et peut :
 *   - modifier la requête ($requete),
 *   - retourner une réponse ($reponse) pour court-circuiter le traitement,
 *   - exécuter du code APRÈS le contrôleur (via $next).
 *
 * @example
 *   class RateLimitMiddleware implements MiddlewareInterface {
 *       public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void {
 *           if ($this->estLimite($requete->ip())) {
 *               $reponse->statut(429)->json(['erreur' => 'Trop de requêtes']);
 *               return;
 *           }
 *           $next();
 *       }
 *   }
 */
interface MiddlewareInterface
{
    /**
     * Traite la requête HTTP.
     *
     * @param RequetePerso   $requete  Requête entrante (lecture seule par convention).
     * @param ReponsePerso   $reponse  Réponse sortante (pour envoyer une réponse précoce).
     * @param callable       $next     Fonction sans argument qui lance le middleware suivant
     *                                 ou le contrôleur. Appeler $next() pour continuer la chaîne,
     *                                 ne pas appeler pour court-circuiter.
     *
     * @return void
     */
    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void;
}
