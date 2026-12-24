<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\PaginationPerso;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Tests P2-3 : buildUrl() de PaginationPerso utilise le singleton routeur()
 * au lieu d'instancier un nouveau RouteurPerso à chaque lien généré.
 */
final class PaginationPersoLienTest extends TestCase
{
    public function testLeSourceUtiliseLeSingletonRouteur(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__) . '/app/Perso/PaginationPerso.php'
        );

        $this->assertStringContainsString('$app = routeur();', $source);
        $this->assertStringNotContainsString('new \\App\\Perso\\RouteurPerso()', $source);
    }

    public function testBuildUrlRetourneUneChaine(): void
    {
        // buildUrl() est privé : on l'invoque par réflection pour vérifier
        // qu'il produit un lien (sans erreur) via le helper routeur().
        $pagination = new PaginationPerso(1, 100, 10, 5, '%d');
        $reflexion = new ReflectionMethod(PaginationPerso::class, 'buildUrl');

        $url = $reflexion->invoke($pagination, 2);

        $this->assertIsString($url);
        $this->assertNotSame('', $url);
    }

    public function testLeHelperRouteurEchangeLaMemeInstance(): void
    {
        // Le helper routeur() (Communs.php:365) est un singleton en mémoire :
        // deux appels retournent la même instance.
        $instance1 = routeur();
        $instance2 = routeur();

        $this->assertInstanceOf(\App\Perso\RouteurPerso::class, $instance1);
        $this->assertSame($instance1, $instance2);
    }
}