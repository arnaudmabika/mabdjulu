<?php

declare(strict_types=1);

namespace App\Extras\Http;

use App\Perso\Http\MiddlewareInterface;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;

/**
 * Active la barre de debug par défaut pour le programmeur quand
 * APP_ENV=development et APP_DEBUG=true.
 *
 * Sans toucher au CORE : ce middleware se contente de positionner
 * la session dev_mode avant DebugToolbarMiddleware.
 */
class ActivationDebugParDefautMiddleware implements MiddlewareInterface
{
    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        if (
            function_exists('role')
            && \role() === 'programmeur'
            && function_exists('getSess')
            && function_exists('setSess')
            && function_exists('env')
        ) {
            $env = strtolower((string) \env('APP_ENV', 'production'));
            $debug = filter_var(\env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);

            if ($env === 'development' && $debug && \getSess('dev_mode') === null) {
                \setSess('dev_mode', true);
            }
        }

        $next();
    }
}