<?php

declare(strict_types=1);

namespace Tests;

use App\AppConfigurations;
use App\Perso\RouteurPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests du routage par segments : correspondance URL → contrôleur, méthode
 * et paramètres, sans table de routes.
 */
final class RouteurSegmentsTest extends TestCase
{
    private function routeurPour(string $uri): RouteurPerso
    {
        $_SERVER['REQUEST_URI'] = $uri;
        $_SERVER['REQUEST_METHOD'] = 'GET';

        return new RouteurPerso();
    }

    public function testLaClasseEtLaMethodeSontResolues(): void
    {
        $routeur = $this->routeurPour('/articles/editer/12');

        $this->assertSame('articles', $routeur->classe());
        $this->assertSame('editer', $routeur->methode());
        $this->assertSame('12', $routeur->param(1));
    }

    public function testUnFiltreEnDeuxiemePositionRouteVersIndex(): void
    {
        $routeur = $this->routeurPour('/articles/q/mabika/page/2');

        $this->assertSame('articles', $routeur->classe());
        $this->assertSame('index', $routeur->methode());
        $this->assertSame('q', $routeur->param(1));
        $this->assertSame('mabika', $routeur->param(2));
    }

    public function testUnNumeroEnDeuxiemePositionRouteVersIndex(): void
    {
        $routeur = $this->routeurPour('/articles/42');

        $this->assertSame('articles', $routeur->classe());
        $this->assertSame('index', $routeur->methode());
        $this->assertSame('42', $routeur->param(1));
    }

    public function testLeSegmentAMethodeEstFormateEnCamelCase(): void
    {
        $routeur = $this->routeurPour('/articles/dessin-du-jour');

        $this->assertSame('articles', $routeur->classe());
        $this->assertSame('dessinDuJour', $routeur->methode());
    }

    public function testLExtensionAutoriseeEstRetiree(): void
    {
        $routeur = $this->routeurPour('/articles/editer/12.mab');

        $this->assertSame('articles', $routeur->classe());
        $this->assertSame('editer', $routeur->methode());
        $this->assertSame('12', $routeur->param(1));
    }
}
