<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Garde-fou de généricité étendu : aucun terme métier ni préférence
 * applicative codée en dur dans le CORE, le Login et les services.
 *
 * Exceptions documentées (compatibilité ascendante, concepts génériques) :
 * - `devise` : formatage générique de montants (Formatteur, PdfService) ;
 * - `menu_reduit` : préférence d'interface générique (migration users).
 */
final class GeneriqueEtenduTest extends TestCase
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
        'paiement',
        'immobilis',
        'tresorerie',
        'tableau_flux',
        'nom_devise',
        'mabcompta',
        'salaire',
    ];

    /** @var list<string> */
    private const COLONNES_PREFERENCES = [
        'devise_user',
        'categorie',
        'genre',
        'police',
        'couleur',
        'tableau',
        'menu_reduit',
    ];

    /** @return list<string> */
    private function fichiersCore(): array
    {
        $racine = dirname(__DIR__);
        $fichiers = [];
        foreach (['app/Perso', 'app/Extras'] as $dossier) {
            $iterateur = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($racine . '/' . $dossier, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterateur as $fichier) {
                if ($fichier instanceof \SplFileInfo && $fichier->getExtension() === 'php') {
                    $fichiers[] = $fichier->getPathname();
                }
            }
        }
        $fichiers[] = $racine . '/app/Controllers/Login.php';
        sort($fichiers);
        return $fichiers;
    }

    public function testAucunTermeMetierDansLeCore(): void
    {
        $coupables = [];
        foreach ($this->fichiersCore() as $fichier) {
            $contenu = mb_strtolower((string) file_get_contents($fichier));
            foreach (self::TERMES_INTERDITS as $terme) {
                if (str_contains($contenu, $terme)) {
                    $coupables[] = basename($fichier) . ' contient "' . $terme . '"';
                }
            }
        }

        $this->assertSame([], $coupables, implode(' ; ', $coupables));
    }

    public function testLoginNeReferenceAucunePreferenceApplicativeDirecte(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__) . '/app/Controllers/Login.php');
        foreach (self::COLONNES_PREFERENCES as $colonne) {
            $this->assertStringNotContainsString(
                "'" . $colonne . "'",
                $source,
                "Login ne doit pas coder en dur la préférence {$colonne}."
            );
        }
        $this->assertStringContainsString('AuthService', $source);
        $this->assertStringContainsString('preferencesSession', $source);
    }

    public function testLeDossierDeMigrationsApplicatifEstVide(): void
    {
        $fichiers = glob(dirname(__DIR__) . '/app/Database/Migrations/*.php') ?: [];
        $this->assertSame([], $fichiers, 'Les migrations métier ne doivent pas rester dans le CORE.');
    }

    public function testLesMigrationsMetierSontFourniesEnExemple(): void
    {
        $fichiers = glob(dirname(__DIR__) . '/examples/application-metier/Migrations/*.php') ?: [];
        $this->assertCount(54, $fichiers);
    }

    public function testLeSchemaUsersNeContientQueDesColonnesGeneriques(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__) . '/app/Perso/Database/Migrations/data/CreateUsersTable.php'
        );
        foreach (['categorie', 'genre', 'police', 'couleur', 'devise', 'tableau', 'versets'] as $colonne) {
            $this->assertStringNotContainsString("`" . $colonne . "`", $source);
        }
        foreach (['id', 'username', 'email', 'password', 'function', 'validite', 'menu_reduit'] as $colonne) {
            $this->assertStringContainsString("`" . $colonne . "`", $source);
        }
    }
}
