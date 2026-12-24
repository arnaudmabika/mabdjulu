<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Garde-fou de généricité : le CORE ne doit plus contenir de vocabulaire
 * métier (comptabilité, RH, zone monétaire…). Les fonctionnalités métier
 * vivent dans app/ et app/Database.
 */
final class GeneriqueTest extends TestCase
{
    /** @var list<string> */
    private const TERMES_INTERDITS = [
        'comptabil',
        'ohada',
        'fcfa',
        'bulletin de paie',
        'employe',
        'salarie',
        'mabdjulu grh',
    ];

    public function testLeCoreNeContientPasDeVocabulaireMetier(): void
    {
        $racine = dirname(__DIR__) . '/app/Perso';
        $iterateur = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($racine, \FilesystemIterator::SKIP_DOTS)
        );

        $trouves = [];

        foreach ($iterateur as $fichier) {
            if (!$fichier->isFile() || $fichier->getExtension() !== 'php') {
                continue;
            }

            $contenu = strtolower((string) file_get_contents($fichier->getPathname()));

            foreach (self::TERMES_INTERDITS as $terme) {
                if (str_contains($contenu, $terme)) {
                    $trouves[] = str_replace(dirname(__DIR__) . '/', '', $fichier->getPathname()) . ' : ' . $terme;
                }
            }
        }

        $this->assertSame([], $trouves, "Vocabulaire métier détecté dans le CORE :\n" . implode("\n", $trouves));
    }

    public function testLesOutilsMetierViventHorsDuCore(): void
    {
        $this->assertFileDoesNotExist(dirname(__DIR__) . '/app/Perso/Database/SlugsCli.php');
        $this->assertFileExists(dirname(__DIR__) . '/app/Database/Tools/SlugsCli.php');
        $this->assertFileExists(dirname(__DIR__) . '/app/Extras/Http/ErreurPage.php');
        $this->assertFileExists(dirname(__DIR__) . '/app/Extras/Services/Periode.php');
    }
}
