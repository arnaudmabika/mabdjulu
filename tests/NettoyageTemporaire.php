<?php

declare(strict_types=1);

namespace Tests;

/**
 * Nettoyage silencieux des artefacts temporaires produits par les tests.
 *
 * Sous Windows, un fichier SQLite encore référencé par le handle PDO du
 * singleton n'est pas libéré immédiatement : unlink() et rmdir() peuvent
 * échouer (« Resource temporarily unavailable », « Directory not empty »).
 * L'échec du nettoyage d'un répertoire temporaire ne doit jamais faire
 * échouer la suite (phpunit.xml impose failOnWarning) ni masquer un vrai
 * résultat de test.
 */
final class NettoyageTemporaire
{
    /**
     * Supprime un fichier temporaire, sans avertissement s'il est verrouillé.
     */
    public static function supprimerFichier(string $chemin): void
    {
        if (is_file($chemin)) {
            @unlink($chemin);
        }
    }

    /**
     * Supprime un répertoire temporaire vide, sans avertissement sinon.
     */
    public static function supprimerDossier(string $chemin): void
    {
        if (is_dir($chemin)) {
            @rmdir($chemin);
        }
    }

    /**
     * Supprime un fichier ou un répertoire, selon le type du chemin.
     */
    public static function supprimer(string $chemin): void
    {
        if (is_file($chemin)) {
            self::supprimerFichier($chemin);
            return;
        }

        self::supprimerDossier($chemin);
    }
}
