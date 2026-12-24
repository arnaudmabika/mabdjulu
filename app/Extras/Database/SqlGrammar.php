<?php

declare(strict_types=1);

namespace App\Extras\Database;

/** Grammaire SQL minimale : différences de dialecte utilisées par le builder. */
interface SqlGrammar
{
    public function limit(int $limit, int $offset): string;

    public function random(): string;

    public function quoteIdentifier(string $identifiant): string;
}
