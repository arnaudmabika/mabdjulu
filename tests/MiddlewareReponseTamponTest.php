<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Http\RateLimiterInterface;
use App\Perso\Http\CsrfMiddleware;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ThrottleMiddleware;
use PHPUnit\Framework\TestCase;

final class MiddlewareReponseTamponTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testCsrfNeProduitAucuneSortieDirecteEtEmetApresEnvoyer(): void
    {
        $_SESSION = [];
        $requete = new RequetePerso(['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/x', 'REMOTE_ADDR' => '127.0.0.1']);
        $reponse = new ReponsePerso();

        ob_start();
        (new CsrfMiddleware())->handle($requete, $reponse, static function (): void {});
        $sortie = (string) ob_get_clean();

        $this->assertSame('', $sortie);
        $this->assertSame(419, $reponse->codeStatut());

        ob_start();
        $reponse->envoyer();
        $emise = (string) ob_get_clean();
        $this->assertStringContainsString('<h1>419', $emise);
    }

    public function testReponsePrepareJsonRespecteLeChangementDeLangue(): void
    {
        $_SESSION['lang'] = 'en';
        $requete = new RequetePerso([
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/api/x',
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $reponse = new ReponsePerso();

        (new CsrfMiddleware())->handle($requete, $reponse, static function (): void {});

        $this->assertSame(419, $reponse->codeStatut());
        ob_start();
        $reponse->envoyer();
        $json = json_decode((string) ob_get_clean(), true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('erreur', $json);
    }

    public function testThrottleAccepteUnLimiteurInjecteSansSortieParasite(): void
    {
        $limiteur = new class implements RateLimiterInterface {
            public int $compteur = 0;

            public function incrementer(string $identifiant): int
            {
                return ++$this->compteur;
            }

            public function reinitialiser(string $identifiant): void
            {
                $this->compteur = 0;
            }
        };

        $middleware = new ThrottleMiddleware(1, 60, null, $limiteur);
        $requete = new RequetePerso(['REQUEST_URI' => '/x', 'REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '192.0.2.1']);
        $appele = false;

        ob_start();
        $middleware->handle($requete, new ReponsePerso(), static function () use (&$appele): void {
            $appele = true;
        });
        $middleware->handle($requete, $reponse = new ReponsePerso(), static function () use (&$appele): void {
            $appele = true;
        });
        $sortie = (string) ob_get_clean();

        $this->assertTrue($appele);
        $this->assertSame('', $sortie);
        $this->assertSame(429, $reponse->codeStatut());
        $this->assertSame(2, $limiteur->compteur);
    }
}
