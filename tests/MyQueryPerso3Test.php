<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\MyQueryPerso3;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests unitaires du constructeur de requêtes avancé MyQueryPerso3.
 *
 * La génération SQL (toSql) n'exige aucune base ; l'exécution utilise un
 * PDO SQLite en mémoire (aucune base réelle touchée).
 */
final class MyQueryPerso3Test extends TestCase
{
    private function sqlite(): PDO
    {
        return new PDO('sqlite::memory:');
    }

    public function testSelectFromWhere(): void
    {
        $sql = (new MyQueryPerso3())
            ->select('id, nom')
            ->from('users')
            ->where(['statut' => 'actif'])
            ->toSql();

        $this->assertSame('SELECT id, nom FROM users WHERE statut = ?', $sql);
    }

    public function testSelectParDefautEtoile(): void
    {
        $sql = (new MyQueryPerso3())->select()->from('users')->toSql();
        $this->assertSame('SELECT * FROM users', $sql);
    }

    public function testInsertSqlEtBindings(): void
    {
        $qb = (new MyQueryPerso3())->insert('users', ['nom' => 'Dupont', 'age' => 42]);

        $this->assertSame('INSERT INTO users (nom,age) VALUES (?,?)', $qb->toSql());
        $this->assertSame(['Dupont', 42], $qb->getBindings());
    }

    public function testInsertVideLeveException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MyQueryPerso3())->insert('users', []);
    }

    public function testUpdateSql(): void
    {
        $sql = (new MyQueryPerso3())
            ->update('users', ['nom' => 'Martin'])
            ->where(['id' => 5])
            ->toSql();

        $this->assertSame('UPDATE users SET nom = ? WHERE id = ?', $sql);
    }

    public function testDeleteSql(): void
    {
        $sql = (new MyQueryPerso3())
            ->delete('users')
            ->where(['id' => 7])
            ->toSql();

        $this->assertSame('DELETE FROM users WHERE id = ?', $sql);
    }

    public function testConditionsAndOr(): void
    {
        $sql = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->where(['statut' => 'actif'])
            ->and(['age' => 18], '>')
            ->or(['ville' => 'Brazzaville'])
            ->toSql();

        $this->assertSame(
            'SELECT * FROM users WHERE statut = ? AND age > ? OR ville = ?',
            $sql
        );
    }

    public function testWhereDeuxFoisLeveException(): void
    {
        $this->expectException(RuntimeException::class);
        (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->where(['a' => 1])
            ->where(['b' => 2]);
    }

    public function testWhereInEtNotIn(): void
    {
        $qb = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->whereIn('id', [1, 2, 3])
            ->andNotIn('statut', ['banni']);

        $this->assertSame(
            'SELECT * FROM users WHERE id IN (?,?,?) AND statut NOT IN (?)',
            $qb->toSql()
        );
        $this->assertSame([1, 2, 3, 'banni'], $qb->getBindings());
    }

    public function testWhereBetweenEtNotBetween(): void
    {
        $sql = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->whereBetween('age', [18, 65])
            ->andNotBetween('score', [0, 10])
            ->toSql();

        $this->assertSame(
            'SELECT * FROM users WHERE age BETWEEN ? AND ? AND score NOT BETWEEN ? AND ?',
            $sql
        );
    }

    public function testWhereNullEtNotNull(): void
    {
        $sql = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->whereNull('email')
            ->andNotNull('nom')
            ->toSql();

        $this->assertSame(
            'SELECT * FROM users WHERE email IS NULL AND nom IS NOT NULL',
            $sql
        );
    }

    public function testWhereColumn(): void
    {
        $sql = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->whereColumn('created_at', 'updated_at')
            ->toSql();

        $this->assertSame(
            'SELECT * FROM users WHERE created_at = updated_at',
            $sql
        );
    }

    public function testGroupByOrderByLimit(): void
    {
        $sql = (new MyQueryPerso3())
            ->select('role_id, COUNT(*)')
            ->from('users')
            ->groupBy('role_id')
            ->orderBy(['role_id' => 'ASC'])
            ->limit(10, 20)
            ->toSql();

        $this->assertSame(
            'SELECT role_id, COUNT(*) FROM users GROUP BY role_id ORDER BY role_id ASC LIMIT 20, 10',
            $sql
        );
    }

    public function testExecutionReelleSurSqliteEnMemoire(): void
    {
        $pdo = $this->sqlite();
        $pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT, age INTEGER)");
        $pdo->exec("INSERT INTO users (nom, age) VALUES ('Dupont', 42), ('Martin', 30)");

        // getArray avec condition
        $rows = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->where(['age' => 42])
            ->getArray($pdo);

        $this->assertCount(1, $rows);
        $this->assertSame('Dupont', $rows[0]['nom']);

        // get en objets
        $objets = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->orderBy(['age' => 'DESC'])
            ->get($pdo);

        $this->assertCount(2, $objets);
        $this->assertSame('Dupont', $objets[0]->nom);

        // first
        $premier = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->orderBy(['age' => 'ASC'])
            ->first($pdo);

        $this->assertSame('Martin', $premier->nom);

        // value
        $age = (new MyQueryPerso3())
            ->from('users')
            ->where(['nom' => 'Martin'])
            ->value($pdo, 'age');

        $this->assertSame(30, $age);

        // count
        $total = (new MyQueryPerso3())->from('users')->count($pdo);
        $this->assertSame(2, $total);

        // exists / doesntExist
        $this->assertTrue((new MyQueryPerso3())->from('users')->where(['nom' => 'Dupont'])->exists($pdo));
        $this->assertTrue((new MyQueryPerso3())->from('users')->where(['nom' => 'Inconnu'])->doesntExist($pdo));
    }

    public function testInsertExecutionReelle(): void
    {
        $pdo = $this->sqlite();
        $pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT, age INTEGER)");

        $ok = (new MyQueryPerso3())
            ->insert('users', ['nom' => 'Nouveau', 'age' => 25])
            ->execute($pdo, 'BOOL');

        $this->assertTrue($ok);
        $this->assertSame(1, (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn());
    }

    public function testSetLogger(): void
    {
        $qb = new MyQueryPerso3();
        $logger = new \App\Perso\LogsPerso('test_mq3', sys_get_temp_dir() . '/', \App\Perso\LogsPerso::DEBUG);
        $this->assertSame($qb, $qb->setLogger($logger));
    }

    public function testAliasWhereIsNullEtVariantes(): void
    {
        // Alias des variantes whereNull / whereNotNull : whereIsNull / whereIsNotNull / andIsNull / orIsNull…
        $sql = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->whereIsNull('email')
            ->andIsNotNull('nom')
            ->andIsNull('date_suppression')
            ->orIsNotNull('email')
            ->toSql();

        $this->assertSame(
            'SELECT * FROM users WHERE email IS NULL AND nom IS NOT NULL AND date_suppression IS NULL OR email IS NOT NULL',
            $sql
        );

        $this->assertSame(
            'SELECT * FROM users WHERE email IS NOT NULL',
            (new MyQueryPerso3())->select()->from('users')->whereIsNotNull('email')->toSql()
        );
    }

    public function testLibreSql(): void
    {
        $sql = (new MyQueryPerso3())->libreSql('SELECT 1 + 1 AS total')->toSql();
        $this->assertSame('SELECT 1 + 1 AS total', $sql);

        // Fragment libre ajouté en fin de requête construite
        $sql2 = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->where(['statut' => 'actif'])
            ->libreSql('ORDER BY RAND() LIMIT 5')
            ->toSql();

        $this->assertSame('SELECT * FROM users WHERE statut = ? ORDER BY RAND() LIMIT 5', $sql2);
    }

    public function testOpereExecutionDirecte(): void
    {
        $pdo = $this->sqlite();
        $pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT)");

        $qb = new MyQueryPerso3();
        $stmt = $qb->opere($pdo, "INSERT INTO users (nom) VALUES (?)", ['Dupont']);
        $this->assertNotFalse($stmt);

        $ok = $qb->opere($pdo, "DELETE FROM users WHERE nom = ?", ['Dupont'], true);
        $this->assertTrue($ok);

        $rows = $qb->opere($pdo, 'SELECT * FROM users');
        $this->assertInstanceOf(\PDOStatement::class, $rows);
    }

    public function testTypeRetourInsensibleALaCasse(): void
    {
        // Compatibilité v2 : 'sql', 'debug', 'fetchall' en minuscules fonctionnent aussi
        $sql = (new MyQueryPerso3())->select()->from('users')->execute(new PDO('sqlite::memory:'), 'sql');
        $this->assertSame('SELECT * FROM users', $sql);

        $pdo = $this->sqlite();
        $pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT)");
        $pdo->exec("INSERT INTO users (nom) VALUES ('Dupont'), ('Martin')");

        $dbg = (new MyQueryPerso3())
            ->select()
            ->from('users')
            ->where(['id' => 1])
            ->execute($pdo, 'debug');
        $this->assertArrayHasKey('SQL', $dbg);
        $this->assertArrayHasKey('PARAMETRES', $dbg);
        $this->assertSame([1], $dbg['PARAMETRES']);

        $rows = (new MyQueryPerso3())->select()->from('users')->execute($pdo, 'fetchall');
        $this->assertCount(2, $rows);
    }
}
