<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Middleware de sécurité : envoie les en-têtes de sécurité HTTP.
 *
 * Sépare les responsabilités de sécurité des contrôleurs vers un middleware
 * réutilisable et configurable. Désactive les en-têtes CSP en environnement
 * de développement pour faciliter les outils de debug.
 *
 * @example
 *   $pipeline->pipe(new SecurityHeadersMiddleware());
 */
class SecurityHeadersMiddleware implements MiddlewareInterface
{
    /** @var array<string, string> En-têtes de sécurité à appliquer */
    protected array $enTetes;

    public function __construct()
    {
        $this->enTetes = [
            'X-Frame-Options'         => 'SAMEORIGIN',
            'X-Content-Type-Options'  => 'nosniff',
            'Referrer-Policy'         => 'strict-origin-when-cross-origin',
            'X-XSS-Protection'        => '1; mode=block',
        ];

        // En production, on ajoute le CSP strict
        $env = strtolower((string) ($_ENV['APP_ENV'] ?? 'production'));
        if ($env !== 'development') {
            $this->enTetes['Content-Security-Policy'] = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self'",
                "connect-src 'self'",
                "frame-ancestors 'self'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);
        }
    }

    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        foreach ($this->enTetes as $nom => $valeur) {
            $reponse->enTete($nom, $valeur);
        }

        $next();
    }
}
