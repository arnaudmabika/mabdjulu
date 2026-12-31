<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Database\Migrations\Dialecte;
use PHPUnit\Framework\TestCase;

/**
 * Choix du dialecte de migration (SQLite / MariaDB) et dossier associé.
 */
final class DialecteMigrationsTest extends TestCase
{
    private const CLES = ['DB_SGBD', 'DB_NAME'];

    /** Valeurs d'origine des deux canaux lus par env() : [$_ENV, getenv()]. */
    private array $avant = [];

    protected function setUp(): void
    {
        foreach (self::CLES as $cle) {
            $this->avant[$cle] = [$_ENV[$cle] ?? null, getenv($cle)];
        }
    }

    protected function tearDown(): void
    {
        foreach (self::CLES as $cle) {
            [$dansEnv, $dansGetenv] = $this->avant[$cle];
            if ($dansEnv === null) {
                unset($_ENV[$cle]);
            } else {
                $_ENV[$cle] = $dansEnv;
            }
            if ($dansGetenv === false) {
                putenv($cle);
            } else {
                putenv($cle . '=' . $dansGetenv);
            }
        }
    }

    private function fixerEnv(string $sgbd, string $base): void
    {
        foreach (['DB_SGBD' => $sgbd, 'DB_NAME' => $base] as $cle => $valeur) {
            $_ENV[$cle] = $valeur;
            putenv($cle . '=' . $valeur);
        }
    }

    public function testMysqlEtMariadbAvecBaseNommeeChoisissentMariaDB(): void
    {
        $this->fixerEnv('mysql', 'iuso');
        $this->assertSame(Dialecte::MARIADB, Dialecte::actif());

        $this->fixerEnv('MariaDB', 'iuso');
        $this->assertSame(Dialecte::MARIADB, Dialecte::actif());
    }

    public function testSansBaseNommeeOuEnSqliteChoisitSQLite(): void
    {
        $this->fixerEnv('mysql', '');
        $this->assertSame(Dialecte::SQLITE, Dialecte::actif());

        $this->fixerEnv('sqlite', 'iuso');
        $this->assertSame(Dialecte::SQLITE, Dialecte::actif());

        $this->fixerEnv('pgsql', 'iuso');
        $this->assertSame(Dialecte::SQLITE, Dialecte::actif());
    }

    public function testDossierMariaDBEstLeSousDossierMariaDB(): void
    {
        $base = sys_get_temp_dir() . '/mab_dialecte_' . uniqid();
        $this->assertSame($base . '/MariaDB', Dialecte::dossier($base, Dialecte::MARIADB));
    }

    public function testDossierSqliteEstLeDossierPlatSansSousDossierSQLite(): void
    {
        $base = sys_get_temp_dir() . '/mab_dialecte_' . uniqid();
        mkdir($base, 0755, true);
        try {
            $this->assertSame($base, Dialecte::dossier($base, Dialecte::SQLITE));
        } finally {
            rmdir($base);
        }
    }

    public function testDossierSqliteUtiliseLeSousDossierSQLiteSilExiste(): void
    {
        $base = sys_get_temp_dir() . '/mab_dialecte_' . uniqid();
        mkdir($base . '/SQLite', 0755, true);
        try {
            $this->assertSame($base . '/SQLite', Dialecte::dossier($base, Dialecte::SQLITE));
        } finally {
            rmdir($base . '/SQLite');
            rmdir($base);
        }
    }
}
