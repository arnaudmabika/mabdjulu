<?php

declare(strict_types=1);

namespace App\Extras\Database;

/** Dialecte PostgreSQL. */
final class PgsqlGrammar implements SqlGrammar
{
    public function limit(int $limit, int $offset): string
    {
        return $offset > 0 ? "LIMIT {$limit} OFFSET {$offset}" : "LIMIT {$limit}";
    }

    public function random(): string
    {
        return 'RANDOM()';
    }

    public function quoteIdentifier(string $identifiant): string
    {
        return '"' . str_replace('"', '""', $identifiant) . '"';
    }
}
