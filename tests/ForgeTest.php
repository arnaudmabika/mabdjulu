<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Database\Migrations\Forge;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du Forge (constructeur de schéma des migrations), sur SQLite en mémoire.
 */
final class ForgeTest extends TestCase
{
    private PDO $pdo;
    private Forge $forge;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->forge = new Forge($this->pdo);
    }

    public function testCreateTable(): void
    {
        $this->forge->createTable('users', [
            'id'    => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'nom'   => 'VARCHAR(100) NOT NULL',
            'email' => 'VARCHAR(150) NOT NULL UNIQUE',
        ], ['id']);

        $this->assertTrue($this->forge->tableExists('users'));
        $colonnes = $this->forge->getColumns('users');
        $noms = array_column($colonnes, 'name');
        $this->assertContains('id', $noms);
        $this->assertContains('nom', $noms);
        $this->assertContains('email', $noms);
    }

    public function testCreateTableIdempotent(): void
    {
        $this->forge->createTable('t', ['id' => 'INTEGER'], ['id']);
        $this->forge->createTable('t', ['id' => 'INTEGER'], ['id']); // IF NOT EXISTS
        $this->assertTrue($this->forge->tableExists('t'));
    }

    public function testDropTable(): void
    {
        $this->forge->createTable('a_supprimer', ['id' => 'INTEGER'], ['id']);
        $this->assertTrue($this->forge->tableExists('a_supprimer'));

        $this->forge->dropTable('a_supprimer');
        $this->assertFalse($this->forge->tableExists('a_supprimer'));
    }

    public function testRenameTable(): void
    {
        $this->forge->createTable('ancien', ['id' => 'INTEGER'], ['id']);
        $this->forge->renameTable('ancien', 'nouveau');

        $this->assertFalse($this->forge->tableExists('ancien'));
        $this->assertTrue($this->forge->tableExists('nouveau'));
    }

    public function testAddColumnEtDropColumn(): void
    {
        $this->forge->createTable('users', ['id' => 'INTEGER'], ['id']);
        $this->assertFalse($this->forge->columnExists('users', 'age'));

        $this->forge->addColumn('users', 'age', 'INTEGER DEFAULT 0');
        $this->assertTrue($this->forge->columnExists('users', 'age'));

        $this->forge->dropColumn('users', 'age');
        $this->assertFalse($this->forge->columnExists('users', 'age'));
    }

    public function testAddUniqueKey(): void
    {
        $this->forge->createTable('users', [
            'id'    => 'INTEGER',
            'email' => 'VARCHAR(150)',
        ], ['id']);
        $this->forge->addUniqueKey('users', 'email');

        // La contrainte unique est effective : deux mêmes emails refusés
        $this->pdo->exec("INSERT INTO users (id, email) VALUES (1, 'a@b.fr')");
        $this->expectException(\PDOException::class);
        $this->pdo->exec("INSERT INTO users (id, email) VALUES (2, 'a@b.fr')");
    }

    public function testTruncateTable(): void
    {
        $this->forge->createTable('vides', [
            'id'   => 'INTEGER',
            'nom'  => 'TEXT',
        ], ['id']);
        $this->pdo->exec("INSERT INTO vides (id, nom) VALUES (1, 'x'), (2, 'y')");

        $this->forge->truncateTable('vides');
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM vides")->fetchColumn());
    }

    public function testQuery(): void
    {
        $this->forge->query("CREATE TABLE brute (id INTEGER PRIMARY KEY, val TEXT)");
        $this->assertTrue($this->forge->tableExists('brute'));
    }

    public function testForeignKeyEnLigneDansCreateTable(): void
    {
        $this->forge->createTable('parents', ['id' => 'INTEGER PRIMARY KEY']);
        $this->forge->createTable('enfants', [
            'id'        => 'INTEGER PRIMARY KEY',
            'parent_id' => 'INTEGER',
        ], ['id'], [], [[
            'field' => 'parent_id', 'referenceTable' => 'parents',
            'referenceField' => 'id', 'onDelete' => 'CASCADE',
        ]]);

        // La FK est effective : insérer un enfant orphelin échoue (foreign_keys activé)
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->expectException(\PDOException::class);
        $this->pdo->exec("INSERT INTO enfants (id, parent_id) VALUES (1, 999)");
    }

    public function testAddForeignKeyNonSupporteSurSqlite(): void
    {
        $this->forge->createTable('parents', ['id' => 'INTEGER PRIMARY KEY']);
        $this->forge->createTable('enfants', ['id' => 'INTEGER PRIMARY KEY']);

        $this->expectException(\Exception::class);
        $this->forge->addForeignKey('enfants', [
            'field' => 'x', 'referenceTable' => 'parents', 'referenceField' => 'id',
        ]);
    }
}
