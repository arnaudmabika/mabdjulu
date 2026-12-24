<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\RouteurPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du routage : slug d'URL (url_ok).
 */
final class RouteurPersoTest extends TestCase
{
    private RouteurPerso $routeur;

    protected function setUp(): void
    {
        // L'analyse de la requête se fait sur une URI vide : aucun contrôleur chargé.
        $_SERVER['REQUEST_URI'] = '/';
        $this->routeur = new RouteurPerso();
    }

    public function testUrlOkTransformeEspacesEtAccentsEnTirets(): void
    {
        // Exemple documenté : "Nom de Comptabilité" => "nom-de-comptabilite"
        $this->assertSame('nom-de-comptabilite', $this->routeur->url_ok('Nom de Comptabilité'));
    }

    public function testUrlOkConvertitLesUnderscoresEnTirets(): void
    {
        $this->assertSame('nom-de-comptabilite', $this->routeur->url_ok('nom_de_comptabilite'));
        $this->assertSame('a-b-c', $this->routeur->url_ok('a_b-c'));
    }

    public function testUrlOkReduitLesSeparateursMultiples(): void
    {
        $this->assertSame('deja-vu-test', $this->routeur->url_ok('Déjà--Vu__  test'));
    }

    public function testUrlOkSupprimeLesTiretsEnFinDeChaine(): void
    {
        // Seuls les tirets de fin sont retirés (comme avant avec les underscores)
        $this->assertSame('-espaces', $this->routeur->url_ok('  espaces  '));
        $this->assertSame('-debut', $this->routeur->url_ok('_debut'));
        $this->assertSame('fin', $this->routeur->url_ok('fin-'));
    }

    public function testUrlOkPreserveLesCheminsAvecSlash(): void
    {
        $this->assertSame('chemin/avec/slash', $this->routeur->url_ok('chemin/avec/slash'));
    }

    public function testUrlOkGardeLesCaracteresAutorises(): void
    {
        $this->assertSame('ecole-&-cafe', $this->routeur->url_ok('ÉCOLE & Café'));
        $this->assertSame('l-ete-2026', $this->routeur->url_ok("L'été 2026!"));
    }

    public function testUrlOkSansMinuscules(): void
    {
        $this->assertSame('Nom-de-Comptabilite', $this->routeur->url_ok('Nom de Comptabilité', false));
    }

    public function testUrlOkAvecAccentsConserves(): void
    {
        $this->assertSame('comptabilité', $this->routeur->url_ok('Comptabilité', true, true));
    }

    public function testUrlOkChaineVide(): void
    {
        $this->assertSame('', $this->routeur->url_ok(''));
    }
}
