<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\MiddlewareInterface;
use App\Perso\Http\MiddlewarePipeline;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du pipeline de middlewares HTTP (MiddlewarePipeline).
 */
final class MiddlewarePipelineTest extends TestCase
{
    private RequetePerso $requete;
    private ReponsePerso $reponse;

    protected function setUp(): void
    {
        $this->requete = new RequetePerso(
            serveur: ['REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET']
        );
        $this->reponse = new ReponsePerso();
    }

    // ── Pipeline vide ───────────────────────────────────────────────

    public function testPipelineVideExecuteLeFinal(): void
    {
        $pipeline = new MiddlewarePipeline();
        $appele = false;

        $pipeline->run($this->requete, $this->reponse, function () use (&$appele): void {
            $appele = true;
        });

        $this->assertTrue($appele);
    }

    public function testPipelineVideRetourneZeroMiddleware(): void
    {
        $pipeline = new MiddlewarePipeline();
        $this->assertCount(0, $pipeline->getMiddlewares());
        $this->assertSame(0, $pipeline->count());
    }

    // ── Pipe + exécution ────────────────────────────────────────────

    public function testPipeAjouteUnMiddleware(): void
    {
        $pipeline = new MiddlewarePipeline();
        $middleware = new DummyMiddleware();

        $pipeline->pipe($middleware);

        $this->assertSame(1, $pipeline->count());
        $this->assertSame([$middleware], $pipeline->getMiddlewares());
    }

    public function testPipeFluideChainPlusieursMiddlewares(): void
    {
        $pipeline = new MiddlewarePipeline();
        $m1 = new DummyMiddleware();
        $m2 = new DummyMiddleware();
        $m3 = new DummyMiddleware();

        $retour = $pipeline->pipe($m1)->pipe($m2)->pipe($m3);

        $this->assertSame($pipeline, $retour);
        $this->assertSame(3, $pipeline->count());
    }

    public function testUnMiddlewareEstAppele(): void
    {
        $pipeline = new MiddlewarePipeline();
        $middleware = new TrackingMiddleware();
        $pipeline->pipe($middleware);

        $pipeline->run($this->requete, $this->reponse, function (): void {
            // final
        });

        $this->assertTrue($middleware->appele);
    }

    public function testLeFinalEstAppeleSiLeMiddlewareAppelleNext(): void
    {
        $pipeline = new MiddlewarePipeline();
        $pipeline->pipe(new DummyMiddleware());

        $finalAppele = false;
        $pipeline->run($this->requete, $this->reponse, function () use (&$finalAppele): void {
            $finalAppele = true;
        });

        $this->assertTrue($finalAppele);
    }

    // ── Court-circuit ───────────────────────────────────────────────

    public function testUnMiddlewarePeutCourtCircuiterLaRequete(): void
    {
        $pipeline = new MiddlewarePipeline();
        $pipeline->pipe(new BlockMiddleware());

        $finalAppele = false;
        $pipeline->run($this->requete, $this->reponse, function () use (&$finalAppele): void {
            $finalAppele = true;
        });

        $this->assertFalse($finalAppele);
    }

    public function testUnMiddlewarePeutDefinirLeStatutReponse(): void
    {
        $pipeline = new MiddlewarePipeline();
        $pipeline->pipe(new BlockMiddleware());

        $pipeline->run($this->requete, $this->reponse, function (): void {
        });

        $this->assertSame(429, $this->reponse->codeStatut());
    }

    // ── Ordre d'exécution ───────────────────────────────────────────

    public function testLesMiddlewaresSontExecutesDansLOrder(): void
    {
        $ordre = [];
        $pipeline = new MiddlewarePipeline();

        $pipeline->pipe(new OrderMiddleware($ordre, 'premier'));
        $pipeline->pipe(new OrderMiddleware($ordre, 'deuxieme'));
        $pipeline->pipe(new OrderMiddleware($ordre, 'troisieme'));

        $pipeline->run($this->requete, $this->reponse, function () use (&$ordre): void {
            $ordre[] = 'final';
        });

        $this->assertSame(['premier', 'deuxieme', 'troisieme', 'final'], $ordre);
    }

    // ── Requete/Reponse accessibles ─────────────────────────────────

    public function testLeMiddlewareRecoitLaRequeteEtLaReponse(): void
    {
        $requeteRecue = null;
        $reponseRecue = null;

        $middleware = new CaptureMiddleware($requeteRecue, $reponseRecue);

        $pipeline = new MiddlewarePipeline();
        $pipeline->pipe($middleware);

        $pipeline->run($this->requete, $this->reponse, function (): void {
        });

        $this->assertSame($this->requete, $requeteRecue);
        $this->assertSame($this->reponse, $reponseRecue);
    }

    // ── Cas limites ─────────────────────────────────────────────────

    public function testChainedeDeuxMiddlewaresLesDeuxSontAppeles(): void
    {
        $appeles = [];
        $pipeline = new MiddlewarePipeline();

        $pipeline->pipe(new class ($appeles) implements MiddlewareInterface {
            public function __construct(private array &$appeles) {}
            public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
            {
                $this->appeles[] = 'm1';
                $next();
                $this->appeles[] = 'm1-post';
            }
        });

        $pipeline->pipe(new class ($appeles) implements MiddlewareInterface {
            public function __construct(private array &$appeles) {}
            public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
            {
                $this->appeles[] = 'm2';
                $next();
                $this->appeles[] = 'm2-post';
            }
        });

        $pipeline->run($this->requete, $this->reponse, function () use (&$appeles): void {
            $appeles[] = 'final';
        });

        $this->assertSame(['m1', 'm2', 'final', 'm2-post', 'm1-post'], $appeles);
    }
}

// ── Helpers de test ──────────────────────────────────────────────────

/** Middleware dummy qui passe la main. */
class DummyMiddleware implements MiddlewareInterface
{
    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        $next();
    }
}

/** Middleware qui tracke s'il a été appelé. */
class TrackingMiddleware implements MiddlewareInterface
{
    public bool $appele = false;

    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        $this->appele = true;
        $next();
    }
}

/** Middleware qui bloque la chaîne (ne pas appeler $next). */
class BlockMiddleware implements MiddlewareInterface
{
    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        $reponse->preparerJson(['erreur' => 'Bloqué'], 429);
    }
}

/** Middleware qui enregistre l'ordre d'exécution. */
class OrderMiddleware implements MiddlewareInterface
{
    private $ordre;
    private string $nom;

    public function __construct(array &$ordre, string $nom)
    {
        $this->ordre = &$ordre;
        $this->nom = $nom;
    }

    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        $this->ordre[] = $this->nom;
        $next();
    }
}

/** Middleware qui capture la requête et la réponse pour vérification. */
class CaptureMiddleware implements MiddlewareInterface
{
    private $requeteRecue;
    private $reponseRecue;

    public function __construct(mixed &$requeteRecue, mixed &$reponseRecue)
    {
        $this->requeteRecue = &$requeteRecue;
        $this->reponseRecue = &$reponseRecue;
    }

    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        $this->requeteRecue = $requete;
        $this->reponseRecue = $reponse;
        $next();
    }
}
