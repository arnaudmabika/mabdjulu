<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\ReponsePerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires de la réponse HTTP (ReponsePerso).
 */
final class ReponsePersoTest extends TestCase
{
    public function testStatutParDefaut(): void
    {
        $reponse = new ReponsePerso();
        $this->assertSame(200, $reponse->codeStatut());
        $this->assertFalse($reponse->envoyee());
    }

    public function testStatutChangeLeCodeHttp(): void
    {
        $reponse = new ReponsePerso();
        $this->assertSame($reponse, $reponse->statut(404));
        $this->assertSame(404, $reponse->codeStatut());
        $this->assertSame(404, http_response_code());
    }

    public function testRaisonStatut(): void
    {
        $reponse = new ReponsePerso();
        $this->assertSame('OK', $reponse->raisonStatut(200));
        $this->assertSame('Not Found', $reponse->raisonStatut(404));
        $this->assertSame('Unprocessable Entity', $reponse->raisonStatut(422));
        $this->assertSame('Internal Server Error', $reponse->raisonStatut(500));
        $this->assertSame('Unknown', $reponse->raisonStatut(599));
    }

    public function testEnTeteMemorisee(): void
    {
        $reponse = new ReponsePerso();
        $reponse->enTete('X-Content-Type-Options', 'nosniff');
        $this->assertSame('nosniff', $reponse->enTetetes()['X-Content-Type-Options']);
    }

    public function testSansCachePoseTroisEntetes(): void
    {
        $reponse = new ReponsePerso();
        $reponse->sansCache();
        $entetes = $reponse->enTetetes();
        $this->assertStringStartsWith('no-store', $entetes['Cache-Control']);
        $this->assertSame('no-cache', $entetes['Pragma']);
        $this->assertSame('0', $entetes['Expires']);
    }

    public function testSecuritePoseLesEnTetetes(): void
    {
        $reponse = new ReponsePerso();
        $reponse->securite();
        $entetes = $reponse->enTetetes();
        $this->assertSame('SAMEORIGIN', $entetes['X-Frame-Options']);
        $this->assertSame('nosniff', $entetes['X-Content-Type-Options']);
        $this->assertSame('strict-origin-when-cross-origin', $entetes['Referrer-Policy']);
        $this->assertSame('1; mode=block', $entetes['X-XSS-Protection']);
        $this->assertArrayHasKey('Content-Security-Policy', $entetes);
        $this->assertStringContainsString("default-src 'self'", $entetes['Content-Security-Policy']);
        $this->assertStringContainsString("script-src 'self'", $entetes['Content-Security-Policy']);
    }

    public function testJsonEchoAvecStatut(): void
    {
        $reponse = new ReponsePerso();
        ob_start();
        $reponse->json(['ok' => true, 'message' => 'Café & crème'], 201);
        $sortie = (string) ob_get_clean();

        $this->assertSame(201, $reponse->codeStatut());
        $this->assertTrue($reponse->envoyee());
        $this->assertSame('{"ok":true,"message":"Café & crème"}', $sortie);
    }

    public function testHtmlEcho(): void
    {
        $reponse = new ReponsePerso();
        ob_start();
        $reponse->html('<div class="alert">ok</div>', 200);
        $sortie = (string) ob_get_clean();

        $this->assertSame('<div class="alert">ok</div>', $sortie);
        $this->assertTrue($reponse->envoyee());
    }

    public function testTexteEcho(): void
    {
        $reponse = new ReponsePerso();
        ob_start();
        $reponse->texte('Contenu brut', 200);
        $sortie = (string) ob_get_clean();

        $this->assertSame('Contenu brut', $sortie);
    }

    public function testStatutExplicitePrimeSurLeDefautDesContenus(): void
    {
        // reponse()->statut(404)->html(...) doit garder le 404 (et non repasser à 200)
        $reponse = new ReponsePerso();
        ob_start();
        $reponse->statut(404)->html('<div>Introuvable</div>');
        ob_end_clean();
        $this->assertSame(404, $reponse->codeStatut());
        $this->assertSame(404, http_response_code());

        // Un statut explicite peut être surchargé par un statut non défaut passé au contenu
        $reponse2 = new ReponsePerso();
        ob_start();
        $reponse2->statut(404)->json(['ok' => true], 201);
        ob_end_clean();
        $this->assertSame(201, $reponse2->codeStatut());
    }

    public function testChaineRetournee(): void
    {
        $reponse = new ReponsePerso();
        $this->assertSame($reponse, $reponse->statut(200));
        $this->assertSame($reponse, $reponse->sansCache());
    }
}
