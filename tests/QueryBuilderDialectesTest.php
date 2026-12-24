<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Database\Identifier;
use App\Perso\MyQueryPerso3;
use InvalidArgumentException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class QueryBuilderDialectesTest extends TestCase
{
    public function testLimitSelonLeDialecte(): void
    {
        $qb = (new MyQueryPerso3())->select()->from('users')->limit(10, 20);

        $this->assertSame('SELECT * FROM users LIMIT 20, 10', $qb->toSql());
        $this->assertSame('SELECT * FROM users LIMIT 10 OFFSET 20', $qb->toSql('pgsql'));
        $this->assertSame('SELECT * FROM users LIMIT 10 OFFSET 20', $qb->toSql('sqlite'));
    }

    public function testOrderByRandSelonLeDialecte(): void
    {
        $qb = (new MyQueryPerso3())->select()->from('users')->orderByRand();

        $this->assertStringContainsString('ORDER BY RAND()', $qb->toSql('mysql'));
        $this->assertStringContainsString('ORDER BY RANDOM()', $qb->toSql('sqlite'));
        $this->assertStringContainsString('ORDER BY RANDOM()', $qb->toSql('pgsql'));
    }

    public function testIdentifierRefuseLesNomsDangereux(): void
    {
        $this->assertSame('users', Identifier::valider('users'));
        $this->assertSame('u.nom', Identifier::valider('u.nom'));

        $this->expectException(InvalidArgumentException::class);
        Identifier::valider('users; DROP TABLE users');
    }

    public function testSqlLibreEtOperePropagentLesExceptions(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $qb = new MyQueryPerso3();

        $this->expectException(PDOException::class);
        $qb->opere($pdo, 'SELECT * FROM table_inexistante');
    }

    public function testPaginateCompteSansOrderByNiLimit(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE taches (id INTEGER PRIMARY KEY, titre TEXT)');
        $pdo->exec("INSERT INTO taches (titre) VALUES ('B'), ('C'), ('A')");

        $qb = (new MyQueryPerso3())->select()->from('taches')->orderBy(['titre' => 'DESC']);
        $page = $qb->paginate($pdo, 2, 2);

        $this->assertSame(3, $page['total']);
        $this->assertSame(2, $page['current_page']);
        $this->assertCount(1, $page['data']);

        $comptage = (new MyQueryPerso3())
            ->select()
            ->from('taches')
            ->orderBy(['titre' => 'DESC'])
            ->limit(1, 0);
        $this->assertSame(3, $comptage->countOptimise($pdo));
    }

    public function testCacheDeStatementsReutiliseLaMemeRequetePreparee(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY, nom TEXT)');
        $pdo->exec("INSERT INTO t (nom) VALUES ('a'), ('b')");

        $rows1 = (new MyQueryPerso3())->select()->from('t')->where(['nom' => 'a'])->getArray($pdo);
        $rows2 = (new MyQueryPerso3())->select()->from('t')->where(['nom' => 'b'])->getArray($pdo);

        $this->assertSame('a', $rows1[0]['nom']);
        $this->assertSame('b', $rows2[0]['nom']);
    }
}
