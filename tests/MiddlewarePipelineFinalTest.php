<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\MiddlewareInterface;
use App\Perso\Http\MiddlewarePipeline;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests complémentaires du pipeline : résolution du callable final.
 *
 * Le pipeline accepte un final callable():void (héritage CodeIgniter) ou
 * callable(Requete,Reponse):void (écriture MVC moderne). La résolution est
 * faite une fois à la construction de la chaîne, pas à chaque requête.
 */
final class MiddlewarePipelineFinalTest extends TestCase
{
    private RequetePerso $requete;
    private ReponsePerso $reponse;

    protected function setUp(): void
    {
        $this->requete = new RequetePerso(['REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET']);
        $this->reponse = new ReponsePerso();
    }

    private function executerFinalSansArgument(callable $final): void
    {
        (new MiddlewarePipeline())->run($this->requete, $this->reponse, $final);
    }

    public function testFinalSansArgumentEstAppele(): void
    {
        $appele = false;

        (new MiddlewarePipeline())->run($this->requete, $this->reponse, function () use (&$appele): void {
            $appele = true;
        });

        $this->assertTrue($appele);
    }

    public function testFinalAvecRequeteEtReponseLesRecoit(): void
    {
        $vus = [];

        (new MiddlewarePipeline())->run(
            $this->requete,
            $this->reponse,
            function (RequetePerso $requete, ReponsePerso $reponse) use (&$vus): void {
                $vus = [$requete, $reponse];
            }
        );

        $this->assertSame([$this->requete, $this->reponse], $vus);
    }

    public function testFinalPrenantSeulementLaRequeteRecoitUnArgument(): void
    {
        $vus = [];

        (new MiddlewarePipeline())->run(
            $this->requete,
            $this->reponse,
            function (RequetePerso $requete) use (&$vus): void {
                $vus[] = $requete->chemin();
            }
        );

        $this->assertSame(['/'], $vus);
    }

    public function testFinalSansArgumentEstAppeleViaLeHelper(): void
    {
        $appele = false;
        $this->executerFinalSansArgument(function () use (&$appele): void {
            $appele = true;
        });

        $this->assertTrue($appele);
    }

    public function testLesMiddlewaresPartagentLaMemeReponse(): void
    {
        $pipeline = new MiddlewarePipeline();

        $pipeline->pipe(new class implements MiddlewareInterface {
            public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
            {
                $reponse->enTete('X-Trace', 'milieu');
                $next();
            }
        });

        $pipeline->run($this->requete, $this->reponse, function (RequetePerso $requete, ReponsePerso $reponse): void {
            $reponse->enTete('X-Fin', 'ok');
        });

        $entetes = $this->reponse->enTetetes();
        $this->assertSame('milieu', $entetes['X-Trace']);
        $this->assertSame('ok', $entetes['X-Fin']);
    }
}
