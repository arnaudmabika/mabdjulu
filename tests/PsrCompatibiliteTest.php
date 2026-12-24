<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Http\Psr\ConteneurPsr11;
use App\Extras\Http\Psr\PontGestionnairePsr15;
use App\Extras\Http\Psr\PontMiddlewarePsr15;
use App\Extras\Http\Psr\PontPsr7;
use App\Extras\Http\Psr\PontReponsePsr7;
use App\Extras\Http\Psr\ServiceException;
use App\Extras\Http\Psr\ServiceIntrouvableException;
use App\Extras\Services\Conteneur;
use App\Perso\Http\MiddlewareInterface as MiddlewareMab;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PsrCompatibiliteTest extends TestCase
{
    protected function tearDown(): void
    {
        Conteneur::reinitialiser();
    }

    public function testPsr17EstImplementeParLaFabriqueNyholm(): void
    {
        $fabrique = new Psr17Factory();
        self::assertInstanceOf(RequestFactoryInterface::class, $fabrique);
        self::assertInstanceOf(ResponseFactoryInterface::class, $fabrique);
        self::assertInstanceOf(ServerRequestFactoryInterface::class, $fabrique);
        self::assertInstanceOf(StreamFactoryInterface::class, $fabrique);
        self::assertInstanceOf(UploadedFileFactoryInterface::class, $fabrique);
        self::assertInstanceOf(UriFactoryInterface::class, $fabrique);
    }

    public function testRequetePersoVersPsr7EtRetour(): void
    {
        $origine = new RequetePerso(
            [
                'REQUEST_METHOD' => 'POST',
                'REQUEST_URI'    => '/articles/12?page=2&tri=nom',
                'HTTP_HOST'      => 'example.test',
                'HTTP_X_TOKEN'   => 'abc',
                'REMOTE_ADDR'    => '10.0.0.5',
            ],
            ['page' => '2', 'tri' => 'nom'],
            ['titre' => 'Bonjour'],
            [],
            [],
            '{"clé":"valeur"}'
        );

        $psr = PontPsr7::versPsr($origine);
        self::assertSame('POST', $psr->getMethod());
        self::assertSame('/articles/12', $psr->getUri()->getPath());
        self::assertSame('page=2&tri=nom', $psr->getUri()->getQuery());
        self::assertSame('abc', $psr->getHeaderLine('X-Token'));
        self::assertSame('Bonjour', $psr->getParsedBody()['titre'] ?? null);

        $retour = PontPsr7::depuisPsr($psr);
        self::assertSame('POST', $retour->methode());
        self::assertSame('/articles/12', $retour->chemin());
        self::assertSame('2', $retour->query('page'));
        self::assertSame('Bonjour', $retour->post('titre'));
        self::assertSame('abc', $retour->enTete('X-Token'));
        self::assertSame('{"clé":"valeur"}', $retour->corpsBrut());
    }

    public function testRequetePsr7AvecQueryEtEnTeteVersRequetePerso(): void
    {
        $psr = (new Psr17Factory())
            ->createServerRequest('GET', 'https://example.test/accueil?lang=en')
            ->withQueryParams(['lang' => 'en'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest');

        $requete = PontPsr7::depuisPsr($psr);
        self::assertSame('GET', $requete->methode());
        self::assertSame('/accueil', $requete->chemin());
        self::assertSame('en', $requete->query('lang'));
        self::assertTrue($requete->estSecure());
        self::assertTrue($requete->estAjax());
    }

    public function testReponsePersoVersPsr7EtRetour(): void
    {
        $reponse = (new ReponsePerso())
            ->preparerJson(['ok' => true], 201)
            ->enTete('X-Test', 'oui');

        $psr = PontReponsePsr7::versPsr($reponse);
        self::assertSame(201, $psr->getStatusCode());
        self::assertSame('oui', $psr->getHeaderLine('X-Test'));
        self::assertSame('application/json; charset=utf-8', $psr->getHeaderLine('Content-Type'));
        self::assertSame('{"ok":true}', (string) $psr->getBody());

        $retour = PontReponsePsr7::depuisPsr($psr);
        self::assertSame(201, $retour->codeStatut());
        self::assertSame('oui', $retour->enTetetes()['X-Test'] ?? null);
        self::assertSame('{"ok":true}', $retour->contenu());
    }

    public function testConteneurPsr11ResoutEtSignaleLesAbsences(): void
    {
        $service = new \stdClass();
        Conteneur::definir('test.service', $service);
        $conteneur = new ConteneurPsr11();

        self::assertTrue($conteneur->has('test.service'));
        self::assertSame($service, $conteneur->get('test.service'));
        self::assertFalse($conteneur->has('service.inexistant'));

        $this->expectException(NotFoundExceptionInterface::class);
        $this->expectException(ServiceIntrouvableException::class);
        $conteneur->get('service.inexistant');
    }

    public function testConteneurPsr11EnveloppeLesEchecsDeFabrique(): void
    {
        Conteneur::fournir('test.echec', static function (): object {
            throw new \RuntimeException('panne');
        });
        $conteneur = new ConteneurPsr11();

        self::assertTrue($conteneur->has('test.echec'));
        $this->expectException(ServiceException::class);
        $conteneur->get('test.echec');
    }

    public function testGestionnairePsr15ExecuteLeCallableEtCaptureLaSortie(): void
    {
        $gestionnaire = new PontGestionnairePsr15(static function (RequetePerso $requete, ReponsePerso $reponse): void {
            $reponse->enTete('X-Controleur', 'oui');
            echo 'Contenu ' . $requete->chemin();
        });

        $requete = (new Psr17Factory())->createServerRequest('GET', 'http://example.test/bonjour');
        $psr = $gestionnaire->handle($requete);

        self::assertSame(200, $psr->getStatusCode());
        self::assertSame('oui', $psr->getHeaderLine('X-Controleur'));
        self::assertSame('Contenu /bonjour', (string) $psr->getBody());
        self::assertSame('text/html; charset=utf-8', $psr->getHeaderLine('Content-Type'));
    }

    public function testGestionnairePsr15RetourneDirectementUneReponsePsr(): void
    {
        $fabrique = new Psr17Factory();
        $gestionnaire = new PontGestionnairePsr15(static function (RequetePerso $requete, ReponsePerso $reponse) use ($fabrique) {
            unset($requete, $reponse);
            return $fabrique->createResponse(204);
        });

        $psr = $gestionnaire->handle($fabrique->createServerRequest('GET', 'http://example.test/vide'));
        self::assertSame(204, $psr->getStatusCode());
    }

    public function testMiddlewarePsr15CourtCircuiteLaChaine(): void
    {
        $middleware = new class implements MiddlewareMab {
            public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
            {
                unset($requete, $next);
                $reponse->preparerJson(['erreur' => 'limite'], 429);
            }
        };
        $suivant = new class implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                unset($request);
                throw new \LogicException('Le middleware aurait dû court-circuiter.');
            }
        };

        $psr = (new PontMiddlewarePsr15($middleware))->process(
            (new Psr17Factory())->createServerRequest('GET', 'http://example.test/limite'),
            $suivant
        );

        self::assertSame(429, $psr->getStatusCode());
        self::assertSame('{"erreur":"limite"}', (string) $psr->getBody());
    }

    public function testMiddlewarePsr15AppelleLeGestionnaireSuivant(): void
    {
        $middleware = new class implements MiddlewareMab {
            public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
            {
                unset($requete);
                $reponse->enTete('X-Middleware', 'passe');
                $next();
            }
        };
        $suivant = new PontGestionnairePsr15(static function (RequetePerso $requete, ReponsePerso $reponse): void {
            $reponse->preparerTexte('ok:' . $requete->chemin());
        });

        $psr = (new PontMiddlewarePsr15($middleware))->process(
            (new Psr17Factory())->createServerRequest('GET', 'http://example.test/page'),
            $suivant
        );

        self::assertSame(200, $psr->getStatusCode());
        self::assertSame('passe', $psr->getHeaderLine('X-Middleware'));
        self::assertSame('ok:/page', (string) $psr->getBody());
    }
}
