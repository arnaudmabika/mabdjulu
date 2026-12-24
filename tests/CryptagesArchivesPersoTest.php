<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\CryptagesArchivesPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour CryptagesArchivesPerso (archives chiffrées multi-fichiers).
 */
final class CryptagesArchivesPersoTest extends TestCase
{
    private static string $dossierTest = '';

    public static function setUpBeforeClass(): void
    {
        self::$dossierTest = sys_get_temp_dir() . '/mabdjulu_archive_test/';
        if (!is_dir(self::$dossierTest)) {
            mkdir(self::$dossierTest, 0755, true);
        }
    }

    public static function tearDownAfterClass(): void
    {
        foreach (glob(self::$dossierTest . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir(self::$dossierTest);
    }

    private function archivePath(string $nom = 'test.enc'): string
    {
        return self::$dossierTest . $nom;
    }

    // ── Création et ouverture ───────────────────────────────────────

    public function testCreerArchiveVide(): void
    {
        $archive = new CryptagesArchivesPerso($this->archivePath());
        $archive->create('MotDePasse123!');

        $this->assertFileExists($this->archivePath());
        $this->assertSame([], $archive->listFiles());
        $archive->close();
    }

    public function testOuvrirEtLireArchive(): void
    {
        $chemin = $this->archivePath('ouverture.enc');
        $archive = new CryptagesArchivesPerso($chemin);
        $archive->create('Secret456!');
        $archive->addFileFromString('texte.txt', 'Contenu secret');
        $archive->close();

        // Réouvrir
        $archive2 = new CryptagesArchivesPerso($chemin);
        $archive2->open('Secret456!');

        $this->assertTrue($archive2->hasFile('texte.txt'));
        $this->assertSame('Contenu secret', $archive2->getFileContent('texte.txt'));
        $archive2->close();
    }

    // ── Ajout de fichiers ───────────────────────────────────────────

    public function testAjouterDepuisChaine(): void
    {
        $archive = new CryptagesArchivesPerso($this->archivePath('ajout.enc'));
        $archive->create('Pass123!');

        $archive->addFileFromString('fichier1.txt', 'Hello');
        $archive->addFileFromString('dossier/fichier2.txt', 'World');

        $this->assertCount(2, $archive->listFiles());
        $this->assertSame('Hello', $archive->getFileContent('fichier1.txt'));
        $this->assertSame('World', $archive->getFileContent('dossier/fichier2.txt'));

        $archive->close();
    }

    public function testAjouterDepuisDisque(): void
    {
        $source = self::$dossierTest . 'source.txt';
        file_put_contents($source, 'Données du fichier source');

        $archive = new CryptagesArchivesPerso($this->archivePath('disk.enc'));
        $archive->create('Pass123!');
        $archive->addFileFromDisk('copie.txt', $source);

        $this->assertSame('Données du fichier source', $archive->getFileContent('copie.txt'));
        $archive->close();
    }

    public function testAjouterFichierInexistantLanceException(): void
    {
        $this->expectException(\RuntimeException::class);

        $archive = new CryptagesArchivesPerso($this->archivePath('err.enc'));
        $archive->create('Pass123!');
        $archive->addFileFromDisk('inexistant.txt', '/chemin/inexistant.txt');
    }

    // ── Suppression ─────────────────────────────────────────────────

    public function testSupprimerFichier(): void
    {
        $archive = new CryptagesArchivesPerso($this->archivePath('supp.enc'));
        $archive->create('Pass123!');
        $archive->addFileFromString('a.txt', 'A');
        $archive->addFileFromString('b.txt', 'B');

        $this->assertCount(2, $archive->listFiles());

        $archive->deleteFile('a.txt');
        $this->assertCount(1, $archive->listFiles());
        $this->assertFalse($archive->hasFile('a.txt'));
        $this->assertTrue($archive->hasFile('b.txt'));

        $archive->close();
    }

    public function testSupprimerFichierInexistantNeFaitRien(): void
    {
        $archive = new CryptagesArchivesPerso($this->archivePath('supp2.enc'));
        $archive->create('Pass123!');
        $archive->addFileFromString('seul.txt', 'X');

        // Ne lance pas d'exception
        $archive->deleteFile('inexistant.txt');
        $this->assertCount(1, $archive->listFiles());

        $archive->close();
    }

    // ── Extraction ──────────────────────────────────────────────────

    public function testExtraireSurDisque(): void
    {
        $archive = new CryptagesArchivesPerso($this->archivePath('extract.enc'));
        $archive->create('Pass123!');
        $archive->addFileFromString('document.pdf', 'binaire fake');

        $dest = self::$dossierTest . 'extrait/document.pdf';
        $archive->extractToDisk('document.pdf', $dest);

        $this->assertFileExists($dest);
        $this->assertSame('binaire fake', (string) file_get_contents($dest));

        $archive->close();
    }

    // ── Persistance ─────────────────────────────────────────────────

    public function testPersistanceApresFermeture(): void
    {
        $chemin = $this->archivePath('persist.enc');

        // Créer, ajouter, fermer
        $a1 = new CryptagesArchivesPerso($chemin);
        $a1->create('Pass!');
        $a1->addFileFromString('data.bin', 'contenu persistant');
        $a1->close();

        // Réouvrir et vérifier
        $a2 = new CryptagesArchivesPerso($chemin);
        $a2->open('Pass!');
        $this->assertSame('contenu persistant', $a2->getFileContent('data.bin'));
        $a2->close();
    }

    // ── Taille ──────────────────────────────────────────────────────

    public function testTailleArchive(): void
    {
        $chemin = $this->archivePath('taille.enc');
        $archive = new CryptagesArchivesPerso($chemin);
        $archive->create('Pass!');
        $archive->addFileFromString('gros.txt', str_repeat('X', 1000));
        $archive->close();

        $this->assertGreaterThan(0, $archive->getArchiveSize());
    }

    // ── Erreurs ─────────────────────────────────────────────────────

    public function testOuvrirMauvaisMotDePasseLanceException(): void
    {
        $this->expectException(\RuntimeException::class);

        $chemin = $this->archivePath('mdp.enc');
        $a = new CryptagesArchivesPerso($chemin);
        $a->create('BonMotDePasse!');
        $a->close();

        $b = new CryptagesArchivesPerso($chemin);
        $b->open('MauvaisMotDePasse!');
    }

    public function testCreerSansOuvrirLanceExceptionPourGetFile(): void
    {
        $this->expectException(\RuntimeException::class);

        $archive = new CryptagesArchivesPerso($this->archivePath('noclose.enc'));
        $archive->create('Pass!');
        $archive->close();

        // Réouvrir pour tester getFileContent sur fichier inexistant
        $a2 = new CryptagesArchivesPerso($this->archivePath('noclose.enc'));
        $a2->open('Pass!');
        $a2->getFileContent('inexistant.txt');
    }
}
