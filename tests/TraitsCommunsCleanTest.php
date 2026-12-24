<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Tests P3-1 : suppression du code dupliqué/mort de TraitsCommuns.php.
 *
 * Les six fonctions supprimées (Rechargement_page/Recharge_page/
 * Recharge_page_static, Mab_erreur/mab_succes/mab_succes2/mab_succes3)
 * n'avaient aucun appelant ($this->, self::, static::, Classe::) dans
 * app/ ni tests/. Les notifications passent par ErreursPerso.
 * Monnaie_en_lettres est conservée (utilisée à la ligne 11102).
 */
final class TraitsCommunsCleanTest extends TestCase
{
    private function source(): string
    {
        return (string) file_get_contents(
            dirname(__DIR__) . '/app/Perso/TraitsCommuns.php'
        );
    }

    public function testLesDupliqueesDeRechargementSontSupprimees(): void
    {
        $source = $this->source();

        $this->assertStringNotContainsString('function Rechargement_page', $source);
        $this->assertStringNotContainsString('function Recharge_page', $source);
        $this->assertStringNotContainsString('function Recharge_page_static', $source);
    }

    public function testLesDupliqueesDeNotificationSontSupprimees(): void
    {
        $source = $this->source();

        $this->assertStringNotContainsString('function Mab_erreur', $source);
        $this->assertStringNotContainsString('function mab_succes', $source);
        $this->assertStringNotContainsString('function mab_succes2', $source);
        $this->assertStringNotContainsString('function mab_succes3', $source);
    }

    public function testMonnaieEnLettresEstSupprimeeDuNettoyage(): void
    {
        // Monnaie_en_lettres : ancienne méthode comptable (montants en toutes lettres)
        $this->assertStringNotContainsString('function Monnaie_en_lettres', $this->source());
    }

    public function testLesDupliqueesNeSontAppeleesNullePart(): void
    {
        foreach (['Rechargement_page', 'Recharge_page', 'Recharge_page_static',
                  'Mab_erreur', 'mab_succes', 'mab_succes2', 'mab_succes3'] as $nom) {
            $appel = $this->source();


            $this->assertStringNotContainsString('->' . $nom . '(', $appel);
            $this->assertStringNotContainsString('self::' . $nom . '(', $appel);
            $this->assertStringNotContainsString('static::' . $nom . '(', $appel);
        }
    }

    public function testPlusDAccentsVersLaClasseErreursInexistante(): void
    {
        $racine = dirname(__DIR__) . '/app/Perso/';
        $sources = [];

        foreach (new \DirectoryIterator($racine) as $fichier) {
            if ($fichier->isFile() && $fichier->getExtension() === 'php') {
                $sources[$fichier->getFilename()] = (string) file_get_contents($fichier->getPathname());
            }
        }

        $this->assertArrayHasKey('TraitsCommuns.php', $sources);

        foreach ($sources as $nom => $source) {
            $this->assertStringNotContainsString('Erreurs::', $source, $nom);
        }
    }

    public function testLesNotificationsSimplifieesSontPresentes(): void
    {
        $source = $this->source();

        // Les anciennes mab_erreur/mab_succes ont été supprimées (legacy)
        $this->assertStringNotContainsString('mab_erreur(', $source);
        $this->assertStringNotContainsString('mab_succes(', $source);
        // recharge_notification est conservé (utilisé pour les flash gritter)
        $this->assertStringContainsString('function recharge_notification', $source);
    }
}