<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\LogsPerso;
use PHPUnit\Framework\TestCase;
use App\Perso\LoggerInterface;
use RuntimeException;
use Stringable;

/**
 * Tests unitaires de la classe de journalisation LogsPerso.
 */
final class LogsPersoTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/mablogs_test_' . uniqid();
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir . '/*.log') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tempDir);
    }

    private function logger(string $channel = 'mabdjulu', int $minLevel = LogsPerso::DEBUG): LogsPerso
    {
        return new LogsPerso($channel, $this->tempDir . '/', $minLevel);
    }

    public function testImplementeLeContratInterne(): void
    {
        $log = $this->logger();
        $this->assertInstanceOf(LoggerInterface::class, $log);
    }

    public function testEcritUneLigneInfo(): void
    {
        $log = $this->logger();
        $log->info('Connexion réussie', ['user_id' => 42]);

        $contenu = $log->getContents();
        $this->assertNotNull($contenu);
        $this->assertStringContainsString('mabdjulu.INFO: Connexion réussie', $contenu);
        $this->assertStringContainsString('"user_id":42', $contenu);
    }

    public function testFichierDuJour(): void
    {
        $log = $this->logger();
        $this->assertSame(
            $this->tempDir . '/mabdjulu-' . date('Y-m-d') . '.log',
            $log->getFile()
        );
    }

    public function testFiltrageParNiveauMinimum(): void
    {
        $log = $this->logger('filtre', LogsPerso::WARNING);
        $log->debug('ignoré');
        $log->info('ignoré');
        $log->warning('gardé');
        $log->error('gardé aussi');

        $contenu = $log->getContents();
        $this->assertNotNull($contenu);
        $this->assertStringNotContainsString('ignoré', $contenu);
        $this->assertStringContainsString('WARNING: gardé', $contenu);
        $this->assertStringContainsString('ERROR: gardé aussi', $contenu);
    }

    public function testExceptionNormaliseeDansLeContexte(): void
    {
        $log = $this->logger();
        $e = new RuntimeException('Panne critique');
        $log->critical('Erreur critique', ['exception' => $e]);

        $contenu = $log->getContents();
        $this->assertNotNull($contenu);
        $this->assertStringContainsString('CRITICAL: Erreur critique', $contenu);
        $this->assertStringContainsString('"class":"RuntimeException"', $contenu);
        $this->assertStringContainsString('"message":"Panne critique"', $contenu);
    }

    public function testAccepteStringable(): void
    {
        $log = $this->logger();
        $message = new class () implements Stringable {
            public function __toString(): string
            {
                return 'Message Stringable';
            }
        };

        $log->info($message);
        $this->assertStringContainsString('Message Stringable', (string) $log->getContents());
    }

    public function testLogAvecNomDeNiveauPsr3(): void
    {
        $log = $this->logger();
        $log->log('warning', 'Avertissement via log()');

        $contenu = $log->getContents();
        $this->assertNotNull($contenu);
        $this->assertStringContainsString('WARNING: Avertissement via log()', $contenu);
    }

    public function testLogAvecNiveauEntier(): void
    {
        $log = $this->logger();
        $log->log(LogsPerso::ERROR, 'Erreur via log()');

        $contenu = $log->getContents();
        $this->assertNotNull($contenu);
        $this->assertStringContainsString('ERROR: Erreur via log()', $contenu);
    }

    public function testClearVideLeJournal(): void
    {
        $log = $this->logger();
        $log->info('À effacer');
        $this->assertTrue($log->clear());
        $this->assertSame('', $log->getContents());
    }

    public function testGetContentsNullSiAbsent(): void
    {
        $log = $this->logger('canal_vierge');
        $this->assertNull($log->getContents());
    }

    public function testSingletonParCanal(): void
    {
        $a = LogsPerso::getInstance('singleton');
        $b = LogsPerso::getInstance('singleton');
        $c = LogsPerso::getInstance('autre_canal');

        $this->assertSame($a, $b);
        $this->assertNotSame($a, $c);
    }

    public function testLevelNameEtLevelValue(): void
    {
        $this->assertSame('ERROR', LogsPerso::levelName(LogsPerso::ERROR));
        $this->assertSame(300, LogsPerso::levelValue('warning'));
        $this->assertSame(LogsPerso::INFO, LogsPerso::levelValue('INFO'));
        $this->assertNull(LogsPerso::levelValue('inconnu'));
    }

    public function testGetLogFiles(): void
    {
        $log = $this->logger('multi');
        $log->info('un');
        $files = $log->getLogFiles();
        $this->assertCount(1, $files);
        $this->assertStringContainsString('multi-' . date('Y-m-d') . '.log', $files[0]);
    }

    public function testSetMinLevel(): void
    {
        $log = $this->logger();
        $this->assertSame(LogsPerso::DEBUG, $log->getMinLevel());

        $log->setMinLevel(LogsPerso::ERROR);
        $this->assertSame(LogsPerso::ERROR, $log->getMinLevel());
        $this->assertFalse($log->isHandling(LogsPerso::WARNING));
        $this->assertTrue($log->isHandling(LogsPerso::ERROR));
    }
}
