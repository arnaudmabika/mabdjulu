<?php

declare(strict_types=1);

namespace App\Perso\Database\Migrations;

use PDO;
use Throwable;

/**
 * Constructeur de schéma des migrations, générique : identifiants et requêtes
 * d'introspection suivent le driver PDO réel (SQLite, MariaDB/MySQL,
 * PostgreSQL).
 */
class Forge
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    private function driver(): string
    {
        return strtolower((string) $this->db->getAttribute(\PDO::ATTR_DRIVER_NAME));
    }

    /** Identifiant protégé selon le driver (backticks MySQL/SQLite, guillemets PostgreSQL). */
    private function q(string $identifiant): string
    {
        return $this->driver() === 'pgsql' ? '"' . $identifiant . '"' : '`' . $identifiant . '`';
    }

    /**
     * Créer une table (SQL générique selon le driver).
     *
     * @param array<string, string> $fields
     * @param array<int, string>|string $primaryKeys
     * @param array{unique?: array<int, string|array<int, string>>} $indexes
     * @param array<int, array<string, string>> $foreignKeys
     */
    public function createTable(string $table, array $fields, array|string $primaryKeys = [], array $indexes = [], array $foreignKeys = []): int|false
    {
        $cols = [];
        $hasInlinePk = false;
        foreach ($fields as $name => $definition) {
            $cols[] = $this->q((string) $name) . " $definition";
            if (stripos($definition, 'PRIMARY KEY') !== false) {
                $hasInlinePk = true; // la PK est déjà déclarée dans la colonne
            }
        }

        // Évite la double déclaration PRIMARY KEY (inline + paramètre $primaryKeys)
        if (!empty($primaryKeys) && !$hasInlinePk) {
            $pk = is_string($primaryKeys) ? [$primaryKeys] : $primaryKeys;
            $noms = [];
            foreach ($pk as $colonne) {
                $noms[] = $this->q((string) $colonne);
            }
            $cols[] = 'PRIMARY KEY (' . implode(', ', $noms) . ')';
        }

        if (!empty($indexes['unique'])) {
            foreach ($indexes['unique'] as $colsSet) {
                $noms = [];
                foreach ((array) $colsSet as $colonne) {
                    $noms[] = $this->q((string) $colonne);
                }
                $cols[] = 'UNIQUE (' . implode(', ', $noms) . ')';
            }
        }

        // Clés étrangères déclarées EN LIGNE (compatible SQLite, MySQL, PostgreSQL)
        foreach ($foreignKeys as $fk) {
            $fk = array_merge([
                'field' => '', 'referenceTable' => '', 'referenceField' => '',
                'onDelete' => 'RESTRICT', 'onUpdate' => 'RESTRICT',
            ], $fk);
            $cols[] = 'FOREIGN KEY (' . $this->q((string) $fk['field']) . ') REFERENCES '
                . $this->q((string) $fk['referenceTable']) . ' (' . $this->q((string) $fk['referenceField']) . ')'
                . " ON DELETE {$fk['onDelete']} ON UPDATE {$fk['onUpdate']}";
        }

        $sql = 'CREATE TABLE IF NOT EXISTS ' . $this->q($table) . " (\n  " . implode(",\n  ", $cols) . "\n)";

        try {
            return $this->db->exec($sql);
        } catch (Throwable $e) {
            throw new \Exception("Erreur création table $table: " . $e->getMessage());
        }
    }

    public function dropTable(string $table, bool $ifExists = true): int|false
    {
        return $this->db->exec('DROP TABLE ' . ($ifExists ? 'IF EXISTS ' : '') . $this->q($table));
    }

    public function renameTable(string $oldName, string $newName): int|false
    {
        return $this->db->exec('ALTER TABLE ' . $this->q($oldName) . ' RENAME TO ' . $this->q($newName));
    }

    public function addColumn(string $table, string $column, string $definition): int|false
    {
        return $this->db->exec('ALTER TABLE ' . $this->q($table) . ' ADD COLUMN ' . $this->q($column) . " $definition");
    }

    public function dropColumn(string $table, string $column): int|false
    {
        return $this->db->exec('ALTER TABLE ' . $this->q($table) . ' DROP COLUMN ' . $this->q($column));
    }

    /**
     * @param array<int, string>|string $columns
     */
    public function addKey(string $table, array|string $columns, string $type = 'INDEX', ?string $name = null): int|false
    {
        $cols = is_string($columns) ? [$columns] : $columns;
        $name = $name ?? strtolower($type) . '_' . implode('_', $cols);
        $noms = [];
        foreach ($cols as $colonne) {
            $noms[] = $this->q((string) $colonne);
        }
        return $this->db->exec("CREATE $type " . $this->q($name) . ' ON ' . $this->q($table) . ' (' . implode(', ', $noms) . ')');
    }

    /**
     * @param array<int, string>|string $columns
     */
    public function addUniqueKey(string $table, array|string $columns, ?string $name = null): int|false
    {
        $cols = is_string($columns) ? [$columns] : $columns;
        $name = $name ?? 'uk_' . implode('_', $cols);
        $noms = [];
        foreach ($cols as $colonne) {
            $noms[] = $this->q((string) $colonne);
        }
        return $this->db->exec('CREATE UNIQUE INDEX ' . $this->q($name) . ' ON ' . $this->q($table) . ' (' . implode(', ', $noms) . ')');
    }

    /**
     * @param array<string, scalar|null> $fk
     */
    public function addForeignKey(string $table, array $fk): int|false
    {
        // SQLite ne supporte pas ALTER TABLE ... ADD CONSTRAINT : les FK doivent
        // être déclarées en ligne dans createTable($foreignKeys).
        if ($this->driver() === 'sqlite') {
            throw new \Exception(
                "addForeignKey() n'est pas supporté sur SQLite — déclarez les clés étrangères "
                . "dans createTable() via le paramètre \$foreignKeys."
            );
        }

        $fk = array_merge([
            'field' => '', 'referenceTable' => '', 'referenceField' => '',
            'onDelete' => 'RESTRICT', 'onUpdate' => 'RESTRICT', 'name' => null,
        ], $fk);

        $champ = (string) $fk['field'];
        $nom = is_string($fk['name']) && $fk['name'] !== '' ? $fk['name'] : 'fk_' . $table . '_' . $champ;

        return $this->db->exec('ALTER TABLE ' . $this->q($table) . ' ADD CONSTRAINT ' . $this->q($nom)
            . ' FOREIGN KEY (' . $this->q($champ) . ') REFERENCES '
            . $this->q((string) $fk['referenceTable']) . ' (' . $this->q((string) $fk['referenceField']) . ')'
            . ' ON DELETE ' . (string) $fk['onDelete'] . ' ON UPDATE ' . (string) $fk['onUpdate']);
    }

    public function dropForeignKey(string $table, string $fkName): int|false
    {
        // PostgreSQL nomme les contraintes ; MySQL/MariaDB les clés étrangères.
        $mot = $this->driver() === 'pgsql' ? 'DROP CONSTRAINT ' : 'DROP FOREIGN KEY ';
        return $this->db->exec('ALTER TABLE ' . $this->q($table) . ' ' . $mot . $this->q($fkName));
    }

    public function tableExists(string $table): bool
    {
        if ($this->driver() === 'sqlite') {
            $stmt = $this->db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=?");
            $stmt->execute([$table]);
            return (bool) $stmt->fetch();
        }

        if ($this->driver() === 'pgsql') {
            $stmt = $this->db->prepare(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?"
            );
        } else {
            $stmt = $this->db->prepare(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?"
            );
        }
        $stmt->execute([$table]);
        return (bool) $stmt->fetch();
    }

    public function columnExists(string $table, string $column): bool
    {
        foreach ($this->getColumns($table) as $c) {
            if (($c['name'] ?? '') === $column) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getColumns(string $table): array
    {
        if ($this->driver() === 'sqlite') {
            $stmt = $this->db->prepare('PRAGMA table_info(' . $this->q($table) . ')');
            $stmt->execute();
            return array_values($stmt->fetchAll(PDO::FETCH_ASSOC));
        }

        $filtre = $this->driver() === 'pgsql' ? 'current_schema()' : 'DATABASE()';
        $stmt = $this->db->prepare(
            "SELECT column_name AS name, data_type, is_nullable, column_default
             FROM information_schema.columns
             WHERE table_schema = $filtre AND table_name = ?
             ORDER BY ordinal_position"
        );
        $stmt->execute([$table]);
        return array_values($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function truncateTable(string $table): int|false
    {
        if ($this->driver() !== 'sqlite') {
            $sql = 'TRUNCATE TABLE ' . $this->q($table);
            if ($this->driver() === 'pgsql') {
                $sql .= ' RESTART IDENTITY';
            }
            return $this->db->exec($sql);
        }

        $this->db->exec('DELETE FROM ' . $this->q($table));
        try {
            return $this->db->exec("DELETE FROM sqlite_sequence WHERE name='$table'");
        } catch (Throwable $e) {
            return 0; // pas de colonne AUTOINCREMENT : sqlite_sequence n'existe pas
        }
    }

    public function query(string $sql): int|false
    {
        return $this->db->exec($sql);
    }
}
