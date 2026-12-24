<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Tests de la vue de la barre de déboggage (app/Perso/Http/views/debug_toolbar.php).
 *
 * La vue est un simple gabarit : on vérifie que les valeurs des métriques sont
 * échappées avant injection, car un URI ou une route peuvent contenir des
 * caractères HTML envoyés par le client.
 */
final class DebugToolbarViewTest extends TestCase
{
    /**
     * Rend la vue et renvoie son HTML.
     *
     * @param array<string, mixed> $variables Variables injectées dans la vue.
     */
    private function rendre(array $variables = []): string
    {
        $valeurs = array_merge([
            'elapsed'    => 12.5,
            'queries'    => 3,
            'memUsed'    => 2,
            'memPeak'    => 4,
            'route'      => 'Employes::index',
            'method'     => 'GET',
            'uri'        => '/employes/index',
            'isHtmx'     => false,
            'm'          => [],
            'tabsHtml'   => '<button class="mab-debug-tab">SQL</button>',
            'panelsHtml' => '<div class="mab-debug-content">sql</div>',
        ], $variables);

        return $this->capturer(function () use ($valeurs): void {
            extract($valeurs);
            include dirname(__DIR__) . '/app/Perso/Http/views/debug_toolbar.php';
        });
    }

    /**
     * Rend un gabarit PHP et renvoie sa sortie. La capture est refermée même
     * si l'include lève une exception (aucun buffer laissé ouvert).
     *
     * @param callable():void $rendu Générateur de sortie.
     */
    private function capturer(callable $rendu): string
    {
        ob_start();

        try {
            $rendu();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    public function testLaVueEstRendueAvecUnNonce(): void
    {
        $html = $this->rendre();

        $this->assertStringContainsString('id="mab-debug-toolbar"', $html);
        $this->assertMatchesRegularExpression('/<script nonce="[0-9a-f]{16}">/', $html);
    }

    public function testLaVueInjecteLesOngletsEtPanneaux(): void
    {
        $html = $this->rendre();

        $this->assertStringContainsString('<button class="mab-debug-tab">SQL</button>', $html);
        $this->assertStringContainsString('<div class="mab-debug-content">sql</div>', $html);
    }

    public function testLePrefixeHtmxNApparaitQuePourHtmx(): void
    {
        $this->assertStringContainsString('htmx', $this->rendre(['isHtmx' => true]));

        $sansHtmx = $this->rendre();
        $this->assertStringNotContainsString('<i class="fa fa-bolt"></i> htmx', $sansHtmx);
    }

    public function testLUriEstEchappee(): void
    {
        $html = $this->rendre(['uri' => '/x"><script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testLaRouteEstEchappee(): void
    {
        $html = $this->rendre(['route' => '<img src=x onerror=alert(1)>']);

        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;img src=x', $html);
    }

    public function testLaCouleurDuChronometreSuitLeSeuil(): void
    {
        $this->assertStringContainsString('#34d399', $this->rendre(['elapsed' => 10.0]));
        $this->assertStringContainsString('#fbbf24', $this->rendre(['elapsed' => 60.0]));
        $this->assertStringContainsString('#f87171', $this->rendre(['elapsed' => 150.0]));
    }
}
