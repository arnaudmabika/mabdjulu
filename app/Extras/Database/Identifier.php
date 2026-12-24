<?php

declare(strict_types=1);

namespace App\Extras\Database;

use InvalidArgumentException;

/**
 * Validation des identifiants SQL (table, colonne, alias).
 *
 * Liste blanche stricte : lettres, chiffres et underscore, avec un point
 * facultatif pour un nom qualifié (table.colonne).
 */
final class Identifier
{
    public static function valider(string $identifiant): string
    {
        $identifiant = trim($identifiant);
        if ($identifiant === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $identifiant)) {
            throw new InvalidArgumentException("Identifiant SQL invalide : {$identifiant}");
        }
        return $identifiant;
    }

    public static function validerListe(string $colonnes): string
    {
        $parties = array_map('trim', explode(',', $colonnes));
        $valides = [];
        foreach ($parties as $partie) {
            if ($partie === '' || $partie === '*') {
                $valides[] = $partie;
                continue;
            }
            $valides[] = self::valider($partie);
        }
        return implode(', ', $valides);
    }
}
