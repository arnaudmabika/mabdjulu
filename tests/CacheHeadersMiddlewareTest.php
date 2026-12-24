<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\CacheHeadersMiddleware;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du middleware d'en-têtes de cache (CacheHeadersMiddleware).
 *
 * Le middleware ne fait qu'ajouter des directives HTTP : on vérifie ici la
 * politique appliquée à chaque famille de requêtes (HTMX/AJAX, assets, pages).
 */
final class CacheHeadersMiddlewareTest extends TestCase
{
    /**
     * @param array<string, string> $serveur Superglobales $_SERVER simulées.
     * @param array<string, mixed>  $options Options du middleware.
     */
    private function executer(array $serveur, array $options = []): ReponsePerso
    {
        $requete = new RequetePerso($serveur);
        $reponse = new ReponsePerso();

        (new CacheHeadersMiddleware($options))->handle($requete, $reponse, static function (): void {
        });

        return $reponse;
    }

    private function entete(ReponsePerso $reponse, string $nom): ?string
    {
        return $reponse->enTetetes()[$nom] ?? null;
    }

    // ── Requêtes non-GET ────────────────────────────────────────────

    public function testPostNAjouteAucunEnteteDeCache(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'    => '/employes/index',
            'REQUEST_METHOD' => 'POST',
        ]);

        $this->assertNull($this->entete($reponse, 'Cache-Control'));
        $this->assertNull($this->entete($reponse, 'Pragma'));
    }

    // ── Fragments HTMX / AJAX ───────────────────────────────────────

    public function testFragmentHtmxJamaisMisEnCache(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'     => '/employes/index',
            'REQUEST_METHOD'  => 'GET',
            'HTTP_HX_REQUEST' => 'true',
        ]);

        $this->assertSame('no-cache, no-store, must-revalidate', $this->entete($reponse, 'Cache-Control'));
        $this->assertSame('no-cache', $this->entete($reponse, 'Pragma'));
        $this->assertSame('0', $this->entete($reponse, 'Expires'));
    }

    public function testRequeteAjaxJamaisMiseEnCache(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'           => '/employes/index',
            'REQUEST_METHOD'        => 'GET',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        $this->assertSame('no-cache, no-store, must-revalidate', $this->entete($reponse, 'Cache-Control'));
        $this->assertSame('0', $this->entete($reponse, 'Expires'));
    }

    // ── Assets statiques ───────────────────────────────────────────

    public function testAssetStatiqueMisEnCachePubliquement(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'    => '/assets/css/mabdjulu.css',
            'REQUEST_METHOD' => 'GET',
        ], ['max_age' => 7200]);

        $this->assertSame('public, max-age=7200, immutable', $this->entete($reponse, 'Cache-Control'));
        $this->assertNotNull($this->entete($reponse, 'Last-Modified'));
    }

    public function testAssetAvecQueryStringEstReconnu(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'    => '/assets/js/app.js?v=42',
            'REQUEST_METHOD' => 'GET',
        ]);

        $this->assertSame('public, max-age=3600, immutable', $this->entete($reponse, 'Cache-Control'));
    }

    // ── ETag faible (mtime + taille, sans MD5) ─────────────────────

    public function testETagFaibleStableEtSansMD5DuFichier(): void
    {
        $serveur = [
            'REQUEST_URI'    => '/assets/css/theme.css',
            'REQUEST_METHOD' => 'GET',
        ];

        $premier = $this->entete($this->executer($serveur), 'ETag');
        $second = $this->entete($this->executer($serveur), 'ETag');

        $this->assertNotNull($premier);
        $this->assertMatchesRegularExpression('/^W\/"[0-9a-f]{20}"$/', (string) $premier);
        // Identique d'une requête à l'autre : le ETag est mémorisé et ne
        // dépend pas du contenu complet du fichier.
        $this->assertSame($premier, $second);
        // Un ETag fort (MD5) ne serait pas préfixé W/.
        $this->assertStringStartsWith('W/"', (string) $premier);
    }

    public function testAucunETagPourUnAssetInexistant(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'    => '/assets/css/inexistant.css',
            'REQUEST_METHOD' => 'GET',
        ]);

        $this->assertNull($this->entete($reponse, 'ETag'));
        // La politique de cache reste appliquée.
        $this->assertSame('public, max-age=3600, immutable', $this->entete($reponse, 'Cache-Control'));
    }

    // ── Pages normales ─────────────────────────────────────────────

    public function testPageNormaleDoitSeRevalider(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'    => '/employes/fiche/12',
            'REQUEST_METHOD' => 'GET',
        ]);

        $this->assertSame(
            'no-cache, must-revalidate, private, stale-while-revalidate=60',
            $this->entete($reponse, 'Cache-Control')
        );
        $this->assertSame('no-cache', $this->entete($reponse, 'Pragma'));
    }

    public function testOptionsPermettentDeRetirerPrivateEtStale(): void
    {
        $reponse = $this->executer([
            'REQUEST_URI'    => '/employes/index',
            'REQUEST_METHOD' => 'GET',
        ], [
            'private'                => false,
            'must_revalidate'        => false,
            'stale_while_revalidate' => 0,
        ]);

        $this->assertSame('no-cache', $this->entete($reponse, 'Cache-Control'));
    }
}
