<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\CsrfMiddleware;
use App\Perso\Http\MiddlewarePipeline;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\SecurityHeadersMiddleware;
use App\Perso\SessionManager;
use PHPUnit\Framework\TestCase;

/**
 * Test d'intégration HTTP : requête → pipeline de middlewares → final → réponse.
 */
final class HttpIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /** @param array<string, mixed> $serveur */
    private function requete(string $methode, string $uri, array $post = [], array $serveur = []): RequetePerso
    {
        return new RequetePerso(
            array_merge(['REQUEST_METHOD' => $methode, 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1'], $serveur),
            [],
            $post,
            [],
            [],
            ''
        );
    }

    public function testGetTraverseLePipelineEtProduitLaReponse(): void
    {
        $pipeline = (new MiddlewarePipeline())
            ->pipe(new SecurityHeadersMiddleware())
            ->pipe(new CsrfMiddleware());

        $requete = $this->requete('GET', '/articles/index');
        $reponse = new ReponsePerso();
        $execute = false;

        ob_start();
        $pipeline->run($requete, $reponse, static function () use ($reponse, &$execute): void {
            $execute = true;
            $reponse->preparerHtml('<p>liste</p>');
        });
        $reponse->envoyer();
        $sortie = (string) ob_get_clean();

        $this->assertTrue($execute);
        $this->assertSame(200, $reponse->codeStatut());
        $this->assertSame('<p>liste</p>', $sortie);
        $this->assertSame('SAMEORIGIN', $reponse->enTetetes()['X-Frame-Options'] ?? null);
        $this->assertSame('text/html; charset=utf-8', $reponse->enTetetes()['Content-Type'] ?? null);
    }

    public function testPostSansJetonEstCoupeParLeCsrf(): void
    {
        $pipeline = (new MiddlewarePipeline())
            ->pipe(new SecurityHeadersMiddleware())
            ->pipe(new CsrfMiddleware());

        $requete = $this->requete('POST', '/articles/enregistrer');
        $reponse = new ReponsePerso();
        $execute = false;

        ob_start();
        $pipeline->run($requete, $reponse, static function () use (&$execute): void {
            $execute = true;
        });
        $sortieAvantEnvoi = (string) ob_get_clean();
        $this->assertSame('', $sortieAvantEnvoi);

        ob_start();
        $reponse->envoyer();
        $sortie = (string) ob_get_clean();

        $this->assertFalse($execute);
        $this->assertSame(419, $reponse->codeStatut());
        $this->assertStringContainsString('419', $sortie);
        $this->assertSame('SAMEORIGIN', $reponse->enTetetes()['X-Frame-Options'] ?? null);
    }

    public function testPostAvecJetonValideAtteintLeControleur(): void
    {
        $token = (new SessionManager())->csrfToken();
        $pipeline = (new MiddlewarePipeline())
            ->pipe(new CsrfMiddleware())
            ->pipe(new SecurityHeadersMiddleware());

        $requete = $this->requete('POST', '/articles/enregistrer', ['le__csrf' => $token]);
        $reponse = new ReponsePerso();
        $execute = false;

        ob_start();
        $pipeline->run($requete, $reponse, static function () use ($reponse, &$execute): void {
            $execute = true;
            $reponse->preparerJson(['ok' => true], 201);
        });
        $reponse->envoyer();
        $sortie = (string) ob_get_clean();

        $this->assertTrue($execute);
        $this->assertSame(201, $reponse->codeStatut());
        $this->assertSame('{"ok":true}', $sortie);
        $this->assertSame('application/json; charset=utf-8', $reponse->enTetetes()['Content-Type'] ?? null);
    }
}
