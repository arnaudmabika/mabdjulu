<?php

declare(strict_types=1);

namespace Tests;

use App\AppConfigurations;
use App\Perso\Http\AuthMiddleware;
use App\Perso\Http\RequetePerso;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * AuthMiddleware : contexte de routage lu depuis le chemin fourni.
 *
 * Les controleurs reels exposent classe(), methode() et param() ; ce test
 * verifie le repli sur la decomposition de l'URL quand le controleur ne
 * fournit rien (tests, console).
 */
final class AuthMiddlewareContexteTest extends TestCase
{
    public function testDeclarationDeChemin(): void
    {
        $this->assertSame(
            ['articles', 'index', ['mabika', '2']],
            AppConfigurations::decomposerCheminComplet('/articles/q/mabika/page/2')
        );
    }

    public function testContexteDeRoutageDepuisLUrl(): void
    {
        $middleware = new AuthMiddleware(new stdClass());
        $middleware->chargerContexte(new RequetePerso(['REQUEST_URI' => '/articles/editer/12']));
        $this->assertSame('articles', $middleware->classe());
        $this->assertSame('editer', $middleware->methode());
        $this->assertSame('12', $middleware->parametre(1));
    }

    public function testContexteParDefautSansSegment(): void
    {
        $middleware = new AuthMiddleware(new stdClass());
        $middleware->chargerContexte(new RequetePerso(['REQUEST_URI' => '/']));

        $this->assertSame(AppConfigurations::CONTROLEUR_DEFAUT, $middleware->classe());
        $this->assertSame(AppConfigurations::METHODE_DEFAUT, $middleware->methode());
        $this->assertNull($middleware->parametre(1));
    }
}
