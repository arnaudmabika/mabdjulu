<?php

declare(strict_types=1);

namespace App\Extras\Database;

/** Construit une clause de jointure. */
final class JoinBuilder
{
    public function construire(string $type, string $tableSure, string $condition): string
    {
        return sprintf('%s JOIN %s ON %s', strtoupper($type), $tableSure, $condition);
    }
}
