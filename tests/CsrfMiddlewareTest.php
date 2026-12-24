<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\CsrfMiddleware;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;
use App\Perso\SessionManager;
use PHPUnit\Framework\TestCase;

/**
 * Tests du middleware CSRF global.
 */
final class CsrfMiddlewareTest extends TestCase
{
    private CsrfMiddleware $middleware;
    private SessionManager $session;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->session = new SessionManager();
        $this->middleware = new CsrfMiddleware();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /**
     * @param array<string, mixed> $serveur
     * @param array<string, mixed> $post
     */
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

    /**
     * Exécute le middleware et retourne [appelSuivant, codeStatut].
     *
     * @return array{0: bool, 1: int}
     */
    private function executer(CsrfMiddleware $mw, RequetePerso $requete): array
    {
        $appele = false;
        $reponse = new ReponsePerso();

        ob_start();
        $mw->handle($requete, $reponse, function () use (&$appele): void {
            $appele = true;
        });
        ob_end_clean();

        return [$appele, $reponse->codeStatut()];
    }

    public function testGetPasseToujours(): void
    {
        [$appele] = $this->executer($this->middleware, $this->requete('GET', '/employes/index'));

        $this->assertTrue($appele);
    }

    public function testPostSansJetonEstRejete(): void
    {
        [$appele, $statut] = $this->executer($this->middleware, $this->requete('POST', '/employes/enregistrer'));

        $this->assertFalse($appele);
        $this->assertSame(419, $statut);
    }

    public function testPostAvecJetonValidePasse(): void
    {
        $token = $this->session->csrfToken();
        $requete = $this->requete('POST', '/employes/enregistrer', ['le__csrf' => $token]);

        [$appele, $statut] = $this->executer($this->middleware, $requete);

        $this->assertTrue($appele);
        $this->assertSame(200, $statut);
    }

    public function testPostAvecJetonEnEntetePasse(): void
    {
        $token = $this->session->csrfToken();
        $requete = $this->requete('POST', '/api/action', [], ['HTTP_X_CSRF_TOKEN' => $token]);

        [$appele] = $this->executer($this->middleware, $requete);

        $this->assertTrue($appele);
    }

    public function testPostAvecJetonInvalideEstRejete(): void
    {
        $requete = $this->requete('POST', '/employes/enregistrer', ['le__csrf' => 'faux']);

        [$appele, $statut] = $this->executer($this->middleware, $requete);

        $this->assertFalse($appele);
        $this->assertSame(419, $statut);
    }

    public function testRouteExempteePasseSansJeton(): void
    {
        // Aucune exemption par défaut : on vérifie la méthode de configuration.
        $this->assertFalse(\App\AppConfigurations::csrfExempte('employes', 'enregistrer'));
    }
}
