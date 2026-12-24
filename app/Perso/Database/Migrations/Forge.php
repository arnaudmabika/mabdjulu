<?php

declare(strict_types=1);

namespace App\Perso\Database\Migrations;

use PDO;
use Throwable;

class Forge
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Créer une table (SQLite-compatible).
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
            $cols[] = "`$name` $definition";
            if (stripos($definition, 'PRIMARY KEY') !== false) {
                $hasInlinePk = true; // la PK est déjà déclarée dans la colonne
            }
        }

        // Évite la double déclaration PRIMARY KEY (inline + paramètre $primaryKeys)
        if (!empty($primaryKeys) && !$hasInlinePk) {
            $pk = is_string($primaryKeys) ? [$primaryKeys] : $primaryKeys;
            $cols[] = "PRIMARY KEY (`" . implode('`, `', $pk) . "`)";
        }

        if (!empty($indexes['unique'])) {
            foreach ($indexes['unique'] as $colsSet) {
                $cols[] = "UNIQUE (`" . implode('`, `', (array)$colsSet) . "`)";
            }
        }

        // Clés étrangères déclarées EN LIGNE (compatible SQLite ET MySQL)
        foreach ($foreignKeys as $fk) {
            $fk = array_merge([
                'field' => '', 'referenceTable' => '', 'referenceField' => '',
                'onDelete' => 'RESTRICT', 'onUpdate' => 'RESTRICT',
            ], $fk);
            $cols[] = "FOREIGN KEY (`{$fk['field']}`) REFERENCES `{$fk['referenceTable']}` (`{$fk['referenceField']}`)"
                . " ON DELETE {$fk['onDelete']} ON UPDATE {$fk['onUpdate']}";
        }

        $sql = "CREATE TABLE IF NOT EXISTS `$table` (\n  " . implode(",\n  ", $cols) . "\n)";

        try {
            return $this->db->exec($sql);
        } catch (Throwable $e) {
            throw new \Exception("Erreur création table $table: " . $e->getMessage());
        }
    }

    public function dropTable(string $table, bool $ifExists = true): int|false
    {
        return $this->db->exec("DROP TABLE " . ($ifExists ? "IF EXISTS " : "") . "`$table`");
    }

    public function renameTable(string $oldName, string $newName): int|false
    {
        return $this->db->exec("ALTER TABLE `$oldName` RENAME TO `$newName`");
    }

    public function addColumn(string $table, string $column, string $definition): int|false
    {
        return $this->db->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }

    public function dropColumn(string $table, string $column): int|false
    {
        return $this->db->exec("ALTER TABLE `$table` DROP COLUMN `$column`");
    }

    /**
     * @param array<int, string>|string $columns
     */
    public function addKey(string $table, array|string $columns, string $type = 'INDEX', ?string $name = null): int|false
    {
        $cols = is_string($columns) ? [$columns] : $columns;
        $name = $name ?? strtolower($type) . '_' . implode('_', $cols);
        return $this->db->exec("CREATE $type `$name` ON `$table` (`" . implode('`, `', $cols) . "`)");
    }

    /**
     * @param array<int, string>|string $columns
     */
    public function addUniqueKey(string $table, array|string $columns, ?string $name = null): int|false
    {
        $cols = is_string($columns) ? [$columns] : $columns;
        $name = $name ?? 'uk_' . implode('_', $cols);
        return $this->db->exec("CREATE UNIQUE INDEX `$name` ON `$table` (`" . implode('`, `', $cols) . "`)");
    }

    /**
     * @param array<string, scalar|null> $fk
     */
    public function addForeignKey(string $table, array $fk): int|false
    {
        // SQLite ne supporte pas ALTER TABLE ... ADD CONSTRAINT : les FK doivent
        // être déclarées en ligne dans createTable($foreignKeys).
        if ($this->db->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite') {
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

        return $this->db->exec("ALTER TABLE `$table` ADD CONSTRAINT `$nom`
            FOREIGN KEY (`$champ`) REFERENCES `" . (string) $fk['referenceTable'] . "` (`" . (string) $fk['referenceField'] . "`)
            ON DELETE " . (string) $fk['onDelete'] . " ON UPDATE " . (string) $fk['onUpdate']);
    }

    public function dropForeignKey(string $table, string $fkName): int|false
    {
        return $this->db->exec("ALTER TABLE `$table` DROP FOREIGN KEY `$fkName`");
    }

    public function tableExists(string $table): bool
    {
        $stmt = $this->db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=?");
        $stmt->execute([$table]);
        return (bool) $stmt->fetch();
    }

    public function columnExists(string $table, string $column): bool
    {
        $stmt = $this->db->prepare("PRAGMA table_info($table)");
        $stmt->execute();
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            if ($c['name'] === $column) return true;
        }
        return false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getColumns(string $table): array
    {
        $stmt = $this->db->prepare("PRAGMA table_info($table)");
        $stmt->execute();
        return array_values($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function truncateTable(string $table): int|false
    {
        $this->db->exec("DELETE FROM `$table`");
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