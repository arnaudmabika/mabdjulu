<?php

declare(strict_types=1);

namespace App\Extras\Http\Psr;

use App\Perso\Http\ReponsePerso;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;

/**
 * Pont entre ReponsePerso et PSR-7 (PSR-17 pour la création de flux/réponses).
 */
final class PontReponsePsr7
{
    /**
     * Construit une réponse PSR-7 depuis une ReponsePerso.
     */
    public static function versPsr(ReponsePerso $reponse, ?Psr17Factory $fabrique = null): ResponseInterface
    {
        $fabrique ??= new Psr17Factory();
        $psr = $fabrique->createResponse($reponse->codeStatut());
        foreach ($reponse->enTetetes() as $nom => $valeur) {
            $psr = $psr->withHeader($nom, $valeur);
        }
        return $psr->withBody($fabrique->createStream($reponse->contenu() ?? ''));
    }

    /**
     * Construit une ReponsePerso (contenu tamponné) depuis une réponse PSR-7.
     */
    public static function depuisPsr(ResponseInterface $reponse): ReponsePerso
    {
        $corps = PontPsr7::lireFlux($reponse->getBody());
        $resultat = new ReponsePerso();
        $resultat->preparerHtml($corps, $reponse->getStatusCode());
        foreach ($reponse->getHeaders() as $nom => $valeurs) {
            $resultat->enTete($nom, implode(', ', $valeurs));
        }
        return $resultat;
    }
}
