<?php

declare(strict_types=1);

namespace App\Extras\Config;

/**
 * Contexte d'exécution : résout les chemins de bases sans imposer la session.
 *
 * Priorité : valeur définie explicitement (setter) → variable d'environnement
 * → configuration de l'application → repli compatible (session de transition).
 */
final class RuntimeContext
{
    private static ?string $dossierBasesNommees = null;

    private static ?string $fichierBaseTemporaire = null;

    public static function definirDossierBasesNommees(?string $dossier): void
    {
        self::$dossierBasesNommees = $dossier !== null ? rtrim($dossier, '/\\') . '/' : null;
    }

    public static function definirFichierBaseTemporaire(?string $fichier): void
    {
        self::$fichierBaseTemporaire = $fichier;
    }

    public static function dossierBasesNommees(): string
    {
        if (self::$dossierBasesNommees !== null) {
            return self::$dossierBasesNommees;
        }

        $env = function_exists('env') ? trim((string) env('TENANT_DB_PATH', '')) : '';
        if ($env !== '') {
            return rtrim($env, '/\\') . '/';
        }

        $session = $_SESSION['TEMP_MABDJULU'] ?? null;
        if (is_string($session) && $session !== '') {
            return rtrim($session, '/\\') . '/';
        }

        return dirname(__FILE__, 4) . '/writable/tmp/MABDJULU/';
    }

    public static function fichierBaseTemporaire(): ?string
    {
        if (self::$fichierBaseTemporaire !== null) {
            return self::$fichierBaseTemporaire;
        }

        $env = function_exists('env') ? trim((string) env('TEMP_DB_FILE', '')) : '';
        if ($env !== '') {
            return $env;
        }

        $session = $_SESSION['TEMP_DB_FILE'] ?? null;
        return is_string($session) && $session !== '' ? $session : null;
    }

    public static function reinitialiser(): void
    {
        self::$dossierBasesNommees = null;
        self::$fichierBaseTemporaire = null;
    }
}
