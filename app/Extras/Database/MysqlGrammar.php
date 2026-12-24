<?php

declare(strict_types=1);

namespace App\Extras\Database;

/** Dialecte MySQL / MariaDB (comportement historique par défaut). */
final class MysqlGrammar implements SqlGrammar
{
    public function limit(int $limit, int $offset): string
    {
        return $offset > 0 ? "LIMIT {$offset}, {$limit}" : "LIMIT {$limit}";
    }

    public function random(): string
    {
        return 'RAND()';
    }

    public function quoteIdentifier(string $identifiant): string
    {
        return '`' . str_replace('`', '``', $identifiant) . '`';
    }
}
