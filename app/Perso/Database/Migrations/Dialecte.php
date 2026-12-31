<?php

declare(strict_types=1);

namespace App\Perso\Database\Migrations;

/**
 * SGBD cible des migrations.
 *
 * Le dialecte est lu dans .env : `DB_SGBD` normalisé (mariadb, pgsql, …) dès
 * que `DB_NAME` est renseigné, sinon `sqlite` (défaut).
 *
 * Les migrations d'un groupe vivent dans `<base>/<Dossier du dialecte>` si ce
 * sous-dossier existe ; sinon les migrations SQLite (`<base>/SQLite` s'il
 * existe, à défaut `<base>`) sont proposées au SGBD choisi.
 */
final class Dialecte
{
    public const SQLITE = 'sqlite';

    /** Alias SGBD → dialecte canonique. */
    private const ALIAS = [
        'sqlite'     => self::SQLITE,
        'sqlite3'    => self::SQLITE,
        'mysql'      => 'mariadb',
        'mariadb'    => 'mariadb',
        'pgsql'      => 'pgsql',
        'postgres'   => 'pgsql',
        'postgresql' => 'pgsql',
    ];

    /** Nom du sous-dossier dédié par dialecte canonique. */
    private const DOSSIERS = [
        'sqlite'  => 'SQLite',
        'mariadb' => 'MariaDB',
        'pgsql'   => 'PostgreSQL',
    ];

    /**
     * Dialecte actif d'après .env : `sqlite` si DB_SGBD vaut sqlite (ou si
     * DB_NAME est vide), sinon le dialecte canonique du SGBD déclaré.
     */
    public static function actif(): string
    {
        if (!function_exists('env')) {
            require_once dirname(__FILE__, 3) . '/Communs.php';
        }

        $sgbd = strtolower(trim((string) env('DB_SGBD', self::SQLITE)));
        $base = trim((string) env('DB_NAME', ''));

        if ($base === '') {
            return self::SQLITE;
        }

        return self::ALIAS[$sgbd] ?? $sgbd;
    }

    /** Nom du sous-dossier dédié à un dialecte (MariaDB, PostgreSQL, …). */
    public static function nomDossier(string $dialecte): string
    {
        return self::DOSSIERS[$dialecte] ?? ucfirst($dialecte);
    }

    /**
     * Dossier des migrations d'un groupe pour un dialecte : le sous-dossier
     * dédié au dialecte s'il existe, sinon les migrations SQLite proposées
     * par défaut à tous les SGBD.
     *
     * @param string $base     Dossier historique du groupe (ex. app/Database/Migrations).
     * @param string $dialecte Dialecte canonique (self::SQLITE, 'mariadb', 'pgsql', …).
     */
    public static function dossier(string $base, string $dialecte): string
    {
        if ($dialecte !== self::SQLITE) {
            $dedie = $base . '/' . self::nomDossier($dialecte);
            if (is_dir($dedie)) {
                return $dedie;
            }
        }

        return is_dir($base . '/SQLite') ? $base . '/SQLite' : $base;
    }
}
