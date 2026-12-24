<?php

declare(strict_types=1);

namespace App\Extras\Http\Psr;

use App\Perso\Http\MiddlewareInterface as MiddlewareMab;
use App\Perso\Http\ReponsePerso;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface as MiddlewarePsr;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adaptateur PSR-15 : expose un middleware MabDJULU comme middleware PSR-15.
 */
final class PontMiddlewarePsr15 implements MiddlewarePsr
{
    public function __construct(private MiddlewareMab $middleware)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $requete = PontPsr7::depuisPsr($request);
        $reponse = new ReponsePerso();
        $resultat = null;

        $niveau = ob_get_level();
        ob_start();
        try {
            $this->middleware->handle(
                $requete,
                $reponse,
                static function () use (&$resultat, $handler, $request): void {
                    if ($resultat === null) {
                        $resultat = $handler->handle($request);
                    }
                }
            );
            $sortie = (string) ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $niveau) {
                ob_end_clean();
            }
            throw $e;
        }

        if ($resultat instanceof ResponseInterface) {
            $psr = $resultat;
            if ($sortie !== '') {
                $fabrique = new Psr17Factory();
                $psr = $psr->withBody(
                    $fabrique->createStream($sortie . PontPsr7::lireFlux($psr->getBody()))
                );
            }
            foreach ($reponse->enTetetes() as $nom => $valeur) {
                $psr = $psr->withHeader($nom, $valeur);
            }
            if ($reponse->codeStatut() !== 200 && $psr->getStatusCode() === 200) {
                $psr = $psr->withStatus($reponse->codeStatut());
            }
            return $psr;
        }

        $psr = PontReponsePsr7::versPsr($reponse);
        if ($sortie !== '') {
            $fabrique = new Psr17Factory();
            $psr = $psr->withBody(
                $fabrique->createStream($sortie . ($reponse->contenu() ?? ''))
            );
        }
        return $psr;
    }
}
