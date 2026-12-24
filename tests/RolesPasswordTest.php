<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Tests P1-3/P3-4 : remplacement de crypt() (obsolète) par password_hash().
 *
 * L'ancienne méthode TraitsCommuns::Ajout_utilisateur_save() (qui contenait
 * crypt()) a été supprimée en P3-4 : elle ciblait la table admin_user d'une
 * BDD inexistante (PDOSQLITE). password_hash() reste en vigueur dans les
 * seeds d'utilisateurs réels (app/Perso/Database/Seeds/UserSeeder.php).
 */
final class RolesPasswordTest extends TestCase
{
    public function testPlusDeCryptNiCONFIG_SALTDansTraitsCommuns(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__) . '/app/Perso/TraitsCommuns.php'
        );

        $this->assertStringNotContainsString('crypt(', $source);
        $this->assertStringNotContainsString('CONFIG_SALT', $source);
    }

    public function testAjoutUtilisateurSaveSupprimee(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__) . '/app/Perso/TraitsCommuns.php'
        );

        $this->assertStringNotContainsString('Ajout_utilisateur_save', $source);
    }

    public function testLesSeedersUtilisentPasswordHash(): void
    {
        $seed = (string) file_get_contents(
            dirname(__DIR__) . '/app/Perso/Database/Seeds/UserSeeder.php'
        );

        $this->assertStringContainsString(
            'password_hash($password, PASSWORD_DEFAULT)',
            $seed
        );
    }

    public function testRoundTripPasswordHashVerify(): void
    {
        $hash = password_hash('mon-mot-de-passe', PASSWORD_DEFAULT);

        $this->assertNotSame('mon-mot-de-passe', $hash);
        $this->assertTrue(password_verify('mon-mot-de-passe', $hash));
        $this->assertFalse(password_verify('mauvais', $hash));
    }

    public function testDeuxHashsDuMemeMotDePasseDifferent(): void
    {
        // La comparaison directe d'égalité de hash (comme l'ancien
        // SELECT … WHERE mdp_user = :mdp_user) ne fonctionne pas avec
        // password_hash() : le contrôle doit passer par password_verify().
        $h1 = password_hash('secret', PASSWORD_DEFAULT);
        $h2 = password_hash('secret', PASSWORD_DEFAULT);

        $this->assertNotSame($h1, $h2);
        $this->assertTrue(password_verify('secret', $h1));
        $this->assertTrue(password_verify('secret', $h2));
    }
}
