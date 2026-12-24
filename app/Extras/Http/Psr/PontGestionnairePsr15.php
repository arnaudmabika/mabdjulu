<?php

declare(strict_types=1);

namespace App\Extras\Http\Psr;

use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adaptateur PSR-15 : transforme un callable(RequetePerso, ReponsePerso) en
 * RequestHandlerInterface PSR-15.
 */
final class PontGestionnairePsr15 implements RequestHandlerInterface
{
    /** @var \Closure(RequetePerso, ReponsePerso): mixed */
    private \Closure $controleur;

    /**
     * @param callable(RequetePerso, ReponsePerso): mixed $controleur
     */
    public function __construct(callable $controleur)
    {
        $this->controleur = \Closure::fromCallable($controleur);
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $requete = PontPsr7::depuisPsr($request);
        $reponse = new ReponsePerso();

        $niveau = ob_get_level();
        ob_start();
        try {
            $retour = ($this->controleur)($requete, $reponse);
            $sortie = (string) ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $niveau) {
                ob_end_clean();
            }
            throw $e;
        }

        if ($retour instanceof ResponseInterface) {
            if ($sortie !== '') {
                $fabrique = new Psr17Factory();
                $retour = $retour->withBody(
                    $fabrique->createStream($sortie . PontPsr7::lireFlux($retour->getBody()))
                );
            }
            return $retour;
        }

        $psr = PontReponsePsr7::versPsr($reponse);
        $contenu = $reponse->contenu();
        if ($contenu === null) {
            if ($sortie !== '') {
                $fabrique = new Psr17Factory();
                $psr = $psr->withBody($fabrique->createStream($sortie));
                if (!$psr->hasHeader('Content-Type')) {
                    $psr = $psr->withHeader('Content-Type', 'text/html; charset=utf-8');
                }
            }
        } elseif ($sortie !== '') {
            $fabrique = new Psr17Factory();
            $psr = $psr->withBody($fabrique->createStream($sortie . $contenu));
        }
        return $psr;
    }
}
