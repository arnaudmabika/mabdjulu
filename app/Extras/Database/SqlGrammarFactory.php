<?php

declare(strict_types=1);

namespace App\Extras\Database;

use PDO;

/** Choisit la grammaire adaptée au pilote PDO. */
final class SqlGrammarFactory
{
    public static function pourDriver(string $driver): SqlGrammar
    {
        return match (strtolower($driver)) {
            'sqlite', 'sqlite3' => new SqliteGrammar(),
            'pgsql', 'postgres', 'postgresql' => new PgsqlGrammar(),
            default => new MysqlGrammar(),
        };
    }

    public static function pourPdo(PDO $pdo): SqlGrammar
    {
        try {
            return self::pourDriver((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        } catch (\Throwable) {
            return new MysqlGrammar();
        }
    }
}
