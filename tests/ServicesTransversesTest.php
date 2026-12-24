<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Database\DatabaseInterface;
use App\Extras\Database\PdoDatabase;
use App\Extras\Logging\LoggerInterface;
use App\Extras\Logging\LogsPersoLogger;
use App\Extras\Services\Conteneur;
use App\Extras\Storage\LocalStorage;
use App\Extras\Storage\StorageInterface;
use App\Perso\LogsPerso;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;

final class ServicesTransversesTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/mabdjulu_extras_' . bin2hex(random_bytes(4)) . '/';
    }

    protected function tearDown(): void
    {
        Conteneur::reinitialiser();
        if (is_dir($this->dossier)) {
            $iterateur = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->dossier, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterateur as $fichier) {
                if ($fichier instanceof \SplFileInfo) {
                    $fichier->isDir() ? @rmdir($fichier->getPathname()) : @unlink($fichier->getPathname());
                }
            }
            @rmdir($this->dossier);
        }
    }

    public function testLeConteneurResoutLesNouveauxContrats(): void
    {
        $this->assertInstanceOf(LoggerInterface::class, Conteneur::obtenir(LoggerInterface::class));
        $this->assertInstanceOf(StorageInterface::class, Conteneur::obtenir(StorageInterface::class));
        $this->assertInstanceOf(DatabaseInterface::class, Conteneur::obtenir(DatabaseInterface::class));
    }

    public function testLocalStorageEcritLitSupprime(): void
    {
        $stockage = new LocalStorage($this->dossier);

        $this->assertTrue($stockage->ecrire('dossier/note.txt', 'contenu'));
        $this->assertTrue($stockage->existe('dossier/note.txt'));
        $this->assertSame('contenu', $stockage->lire('dossier/note.txt'));
        $this->assertSame($this->dossier . 'dossier/note.txt', $stockage->chemin('dossier/note.txt'));
        $this->assertTrue($stockage->supprimer('dossier/note.txt'));
        $this->assertFalse($stockage->existe('dossier/note.txt'));
        $this->assertNull($stockage->lire('dossier/note.txt'));
    }

    public function testLocalStorageRefuseLesTraverseesDeChemin(): void
    {
        $stockage = new LocalStorage($this->dossier);

        foreach (['../secret.txt', '/etc/passwd', 'a/../../b', ''] as $cle) {
            try {
                $stockage->chemin($cle);
                $this->fail('Clé invalide acceptée : ' . $cle);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testPdoDatabaseExecuteEtRetourneLesLignes(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE taches (id INTEGER PRIMARY KEY, titre TEXT)');

        $base = new PdoDatabase($pdo);
        $this->assertSame(1, $base->executer('INSERT INTO taches (titre) VALUES (?)', ['Écrire']));
        $lignes = $base->requete('SELECT titre FROM taches WHERE titre = ?', ['Écrire']);

        $this->assertCount(1, $lignes);
        $this->assertSame('Écrire', $lignes[0]['titre']);
        $this->assertSame($pdo, $base->pdo());
    }

    public function testLogsPersoLoggerDelegueAuJournal(): void
    {
        $logs = new LogsPerso('test_extras', $this->dossier, LogsPerso::DEBUG);
        $logger = new LogsPersoLogger('test_extras', $logs);

        $logger->info('Action terminée', ['id' => 9]);

        $contenu = $logs->getContents();
        $this->assertNotNull($contenu);
        $this->assertStringContainsString('Action terminée', $contenu);
        $this->assertStringContainsString('"id":9', $contenu);
    }
}
