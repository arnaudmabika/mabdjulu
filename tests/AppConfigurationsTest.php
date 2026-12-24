<?php

declare(strict_types=1);

namespace Tests;

use App\AppConfigurations;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la configuration centralisée des URL (routage intelligent).
 */
final class AppConfigurationsTest extends TestCase
{
    public function testLesSegmentsSontUtilisesTelsQuelsSansAlias(): void
    {
        $this->assertSame('accueil', AppConfigurations::classe('accueil'));
        $this->assertSame('articles', AppConfigurations::classe('articles'));
        $this->assertSame('index', AppConfigurations::methode('index'));
        $this->assertSame('editer', AppConfigurations::methode('editer'));
    }

    public function testRoutesPubliques(): void
    {
        $this->assertTrue(AppConfigurations::estRoutePublique('login'));
        $this->assertTrue(AppConfigurations::estRoutePublique('forgot-password'));
        $this->assertFalse(AppConfigurations::estRoutePublique('articles'));
        $this->assertFalse(AppConfigurations::estRoutePublique('accueil'));
    }

    public function testFiltresEtExtensions(): void
    {
        $this->assertContains('q', AppConfigurations::SEGMENTS_FILTRES);
        $this->assertContains('page', AppConfigurations::SEGMENTS_FILTRES);
        $this->assertSame(['.mab', ''], AppConfigurations::EXTENSIONS_AUTORISEES);
    }

    public function testDecompositionComplete(): void
    {
        $this->assertSame(
            ['articles', 'index', ['mabika', '2']],
            AppConfigurations::decomposerCheminComplet('/articles/q/mabika/page/2')
        );
        $this->assertSame(
            ['articles', 'editer', ['12']],
            AppConfigurations::decomposerCheminComplet('/articles/editer/12')
        );
        $this->assertSame(
            [AppConfigurations::CONTROLEUR_DEFAUT, AppConfigurations::METHODE_DEFAUT, []],
            AppConfigurations::decomposerCheminComplet('/')
        );
    }

    public function testDecompositionSimple(): void
    {
        $this->assertSame(
            ['articles', 'editer'],
            AppConfigurations::decomposerChemin('/articles/editer/12')
        );
    }

    public function testMethodesSansRestrictionDeVerbe(): void
    {
        $this->assertSame(['POST'], AppConfigurations::verbesAutorises('articles', 'supprimer'));
        $this->assertNull(AppConfigurations::verbesAutorises('articles', 'index'));
        $this->assertSame(['POST'], AppConfigurations::verbesAutorises('login', 'logout'));
        $this->assertFalse(AppConfigurations::csrfExempte('articles', 'supprimer'));
        $this->assertTrue(AppConfigurations::throttleConcerne('login'));
        $this->assertFalse(AppConfigurations::throttleConcerne('articles'));
    }

    public function testAutorisationsNonAdmin(): void
    {
        // Par défaut, aucune route métier n'est ouverte aux non-admins :
        // seule la page de tableau de bord l'est (règle du middleware).
        $this->assertFalse(AppConfigurations::accesNonAdminAutorise('notifications', 'index'));
        $this->assertFalse(AppConfigurations::accesNonAdminAutorise('utilisateurs', 'theme'));
        $this->assertFalse(AppConfigurations::accesNonAdminAutorise('articles', 'supprimer'));
        $this->assertTrue(AppConfigurations::methodeDansListe(['editer', 'marquerLu'], 'marquerlu'));
    }

    public function testActionsDuMoteurInterditesAuRoutage(): void
    {
        $this->assertTrue(AppConfigurations::actionInterdite('run'));
        $this->assertTrue(AppConfigurations::actionInterdite('to'));
        $this->assertTrue(AppConfigurations::actionInterdite('with'));
        $this->assertTrue(AppConfigurations::actionInterdite('__construct'));
        $this->assertFalse(AppConfigurations::actionInterdite('index'));
        $this->assertFalse(AppConfigurations::actionInterdite('editer'));
    }
}
