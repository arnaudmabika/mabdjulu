<?php

declare(strict_types=1);

namespace App\Perso\Database\Migrations;

/**
 * SGBD cible des migrations : `sqlite` (défaut) ou `mariadb`.
 *
 * Chaque dialecte a ses propres fichiers de migration :
 *   - MariaDB/MySQL : <base>/MariaDB (jamais les migrations SQLite du dossier plat) ;
 *   - SQLite        : <base>/SQLite s'il existe, sinon <base> (dossier plat historique).
 */
final class Dialecte
{
    public const SQLITE = 'sqlite';
    public const MARIADB = 'mariadb';

    /**
     * Dialecte actif d'après .env : MariaDB/MySQL dès que DB_SGBD vaut
     * mysql|mariadb ET que DB_NAME est renseigné, SQLite sinon.
     */
    public static function actif(): string
    {
        if (!function_exists('env')) {
            require_once dirname(__FILE__, 3) . '/Communs.php';
        }

        $sgbd = strtolower((string) env('DB_SGBD', self::SQLITE));
        $base = trim((string) env('DB_NAME', ''));

        return in_array($sgbd, ['mysql', 'mariadb'], true) && $base !== ''
            ? self::MARIADB
            : self::SQLITE;
    }

    /**
     * Dossier des migrations d'un groupe (chemin de base donné) pour un dialecte.
     *
     * @param string $base      Dossier historique du groupe (ex. app/Database/Migrations).
     * @param string $dialecte  self::SQLITE ou self::MARIADB.
     */
    public static function dossier(string $base, string $dialecte): string
    {
        if ($dialecte === self::MARIADB) {
            return $base . '/MariaDB';
        }

        return is_dir($base . '/SQLite') ? $base . '/SQLite' : $base;
    }
}
