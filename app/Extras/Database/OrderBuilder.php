<?php

declare(strict_types=1);

namespace App\Extras\Database;

use InvalidArgumentException;

/** Construit la clause ORDER BY et valide les colonnes. */
final class OrderBuilder
{
    /**
     * @param array<string, string> $order Colonne => direction.
     */
    public function construire(array $order): string
    {
        if ($order === []) {
            throw new InvalidArgumentException("ORDER BY nécessite au moins une colonne.");
        }
        $parts = [];
        foreach ($order as $column => $direction) {
            $colonne = Identifier::valider((string) $column);
            $dir = strtoupper((string) $direction) === 'DESC' ? 'DESC' : 'ASC';
            $parts[] = "{$colonne} {$dir}";
        }
        return 'ORDER BY ' . implode(', ', $parts);
    }
}
