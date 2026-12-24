<?php

declare(strict_types=1);

namespace App\Perso\Http;

use App\Extras\Http\FileRateLimiter;
use App\Extras\Http\RateLimiterInterface;

/**
 * Middleware de limitation de débit (throttle) par adresse IP.
 *
 * Le stockage est injectable (RateLimiterInterface) ; le stockage fichier
 * par défaut utilise un verrou exclusif (flock).
 */
class ThrottleMiddleware implements MiddlewareInterface
{
    private RateLimiterInterface $limiteur;

    public function __construct(
        private int $maxRequetes = 120,
        private int $fenetreSecondes = 60,
        ?string $repertoireCache = null,
        ?RateLimiterInterface $limiteur = null
    ) {
        $this->limiteur = $limiteur ?? new FileRateLimiter($repertoireCache, $this->fenetreSecondes);
    }

    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        $compteur = $this->limiteur->incrementer($requete->ip());

        if ($compteur > $this->maxRequetes) {
            $message = function_exists('laLang')
                ? laLang('erreur_throttle_429')
                : 'Trop de requêtes. Réessayez dans quelques instants.';
            $reponse->enTete('Retry-After', (string) $this->fenetreSecondes);
            $accept = (string) ($requete->enTete('Accept', '') ?? '');
            if ($requete->estAjax() || $requete->estHtmx() || str_contains($accept, 'application/json')) {
                $reponse->preparerJson(['erreur' => $message], 429);
            } else {
                $reponse->preparerHtml(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'), 429);
            }
            return;
        }

        $next();
    }

    public function reinitialiser(string $ip): void
    {
        $this->limiteur->reinitialiser($ip);
    }

    public function getMaxRequetes(): int
    {
        return $this->maxRequetes;
    }

    public function getFenetreSecondes(): int
    {
        return $this->fenetreSecondes;
    }
}
