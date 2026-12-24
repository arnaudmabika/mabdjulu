<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\MyQueryPerso3;
use PDO;
use RuntimeException;
use PHPUnit\Framework\TestCase;

/**
 * Transactions offertes par le constructeur de requêtes.
 */
final class TransactionsTest extends TestCase
{
    private function pdo(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE comptes (id INTEGER PRIMARY KEY, solde INTEGER)');
        return $pdo;
    }

    public function testTransactionValidee(): void
    {
        $pdo = $this->pdo();
        $qb = new MyQueryPerso3();

        $resultat = $qb->transaction($pdo, static function (PDO $pdo): int {
            $pdo->exec('INSERT INTO comptes (solde) VALUES (100)');
            $pdo->exec('INSERT INTO comptes (solde) VALUES (50)');
            return 150;
        });

        $this->assertSame(150, $resultat);
        $this->assertSame(2, (int) $pdo->query('SELECT COUNT(*) FROM comptes')->fetchColumn());
        $this->assertFalse($pdo->inTransaction());
    }

    public function testTransactionAnnuleeEnCasException(): void
    {
        $pdo = $this->pdo();
        $qb = new MyQueryPerso3();

        try {
            $qb->transaction($pdo, static function (PDO $pdo): void {
                $pdo->exec('INSERT INTO comptes (solde) VALUES (100)');
                throw new RuntimeException('erreur métier');
            });
            $this->fail('Une exception devait être propagée');
        } catch (RuntimeException $e) {
            $this->assertSame('erreur métier', $e->getMessage());
        }

        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM comptes')->fetchColumn());
        $this->assertFalse($pdo->inTransaction());
    }

    public function testBeginCommitRollbackManuels(): void
    {
        $pdo = $this->pdo();
        $qb = new MyQueryPerso3();

        $this->assertTrue($qb->beginTransaction($pdo));
        $pdo->exec('INSERT INTO comptes (solde) VALUES (10)');
        $this->assertTrue($qb->commit($pdo));
        $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM comptes')->fetchColumn());

        $this->assertTrue($qb->beginTransaction($pdo));
        $pdo->exec('INSERT INTO comptes (solde) VALUES (20)');
        $this->assertTrue($qb->rollBack($pdo));
        $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM comptes')->fetchColumn());
    }
}
