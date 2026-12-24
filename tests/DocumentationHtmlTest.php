<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Vérifie le guide HTML autonome : sommaire, ancres, liens internes et
 * présence des sujets et commandes actuelles.
 */
final class DocumentationHtmlTest extends TestCase
{
    private function html(): string
    {
        return (string) file_get_contents(dirname(__DIR__) . '/mabdjulu.html');
    }

    public function testLeGuideEstAutonomeSansAssetExterne(): void
    {
        $html = $this->html();
        $this->assertStringContainsString('<style>', $html);
        $this->assertDoesNotMatchRegularExpression('/<link[^>]+href="https?:\\/\\//i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script[^>]+src="https?:\\/\\//i', $html);
        $this->assertStringNotContainsString('vendors/styles', preg_replace('/<code>.*?<\/code>/s', '', $html) ?? $html);
    }

    public function testLesLiensDuSommaireOntUneCibleExistante(): void
    {
        $html = $this->html();
        preg_match('/<nav class="doc-sidebar">(.*?)<\/nav>/s', $html, $nav);
        $this->assertNotEmpty($nav[1] ?? '');

        preg_match_all('/href="#([^"]+)"/', $nav[1], $liens);
        $this->assertNotEmpty($liens[1]);

        preg_match_all('/\sid="([^"]+)"/', $html, $ids);
        $idsUniques = array_unique($ids[1]);
        $this->assertSame($idsUniques, $ids[1], 'Des identifiants HTML sont dupliqués.');

        foreach ($liens[1] as $ancre) {
            $this->assertContains($ancre, $ids[1], "Ancre du sommaire introuvable : #$ancre");
        }
    }

    public function testLeGuideCouvreLesSujetsEtCommandesActuels(): void
    {
        $html = $this->html();
        foreach ([
            'id="demarrage"',
            'id="premier-module"',
            'id="query-builder"',
            'id="formulaires"',
            'id="services"',
            'id="migrations"',
            'id="cli"',
            'id="tests-qualite"',
            'php mabika init',
            'php mabika migrate',
            'php mabika app',
            'php mabika create migration|seeder|controller|model|view|all:Nom',
            'composer serve',
            'MyQueryPerso3',
            'countOptimise',
            'ValidationResult',
            'AuthorizationService',
            'RouteContextInterface',
            'LocalStorage',
            'PdoDatabase',
            'FakerPerso',
        ] as $terme) {
            $this->assertStringContainsString($terme, $html, "Sujet absent du guide HTML : {$terme}");
        }
    }

    public function testLeGuideNeContientPasDeCodeVisibleCasse(): void
    {
        $html = $this->html();
        $this->assertStringNotContainsString('erase(', $html);
        $this->assertStringNotContainsString('formatDevise()', $html);
        $this->assertStringContainsString('&lt;?php', $html);
    }
}
