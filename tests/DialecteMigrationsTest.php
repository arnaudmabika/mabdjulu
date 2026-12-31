<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Database\Migrations\Dialecte;
use PHPUnit\Framework\TestCase;

/**
 * Choix générique du dialecte de migration (SGBD de .env) et dossier associé :
 * sous-dossier dédié au dialecte s'il existe, sinon migrations SQLite
 * proposées par défaut au SGBD choisi.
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

    public function testSgbdServeursAvecBaseNommeeChoisissentLeurDialecte(): void
    {
        $this->fixerEnv('mysql', 'iuso');
        $this->assertSame('mariadb', Dialecte::actif());

        $this->fixerEnv('MariaDB', 'iuso');
        $this->assertSame('mariadb', Dialecte::actif());

        $this->fixerEnv('pgsql', 'iuso');
        $this->assertSame('pgsql', Dialecte::actif());

        $this->fixerEnv('PostgreSQL', 'iuso');
        $this->assertSame('pgsql', Dialecte::actif());
    }

    public function testDialecteInconnuResteGenerique(): void
    {
        $this->fixerEnv('oracle', 'iuso');
        $this->assertSame('oracle', Dialecte::actif());
    }

    public function testSansBaseNommeeOuEnSqliteChoisitSQLite(): void
    {
        $this->fixerEnv('mysql', '');
        $this->assertSame(Dialecte::SQLITE, Dialecte::actif());

        $this->fixerEnv('sqlite', 'iuso');
        $this->assertSame(Dialecte::SQLITE, Dialecte::actif());
    }

    public function testNomDossierDedieParDialecte(): void
    {
        $this->assertSame('SQLite', Dialecte::nomDossier('sqlite'));
        $this->assertSame('MariaDB', Dialecte::nomDossier('mariadb'));
        $this->assertSame('PostgreSQL', Dialecte::nomDossier('pgsql'));
        $this->assertSame('Oracle', Dialecte::nomDossier('oracle'));
    }

    public function testDossierDedieUtiliseQuandIlExiste(): void
    {
        $base = sys_get_temp_dir() . '/mab_dialecte_' . uniqid();
        mkdir($base . '/MariaDB', 0755, true);
        mkdir($base . '/PostgreSQL', 0755, true);
        try {
            $this->assertSame($base . '/MariaDB', Dialecte::dossier($base, 'mariadb'));
            $this->assertSame($base . '/PostgreSQL', Dialecte::dossier($base, 'pgsql'));
        } finally {
            rmdir($base . '/MariaDB');
            rmdir($base . '/PostgreSQL');
            rmdir($base);
        }
    }

    public function testSansDossierDedieLesMigrationsSqliteSontProposees(): void
    {
        $base = sys_get_temp_dir() . '/mab_dialecte_' . uniqid();
        mkdir($base, 0755, true);
        try {
            // Dossier plat : repli SQLite pour tous les SGBD.
            $this->assertSame($base, Dialecte::dossier($base, 'mariadb'));
            $this->assertSame($base, Dialecte::dossier($base, 'pgsql'));
            $this->assertSame($base, Dialecte::dossier($base, 'oracle'));
            $this->assertSame($base, Dialecte::dossier($base, Dialecte::SQLITE));

            // Sous-dossier SQLite présent : proposé en priorité.
            mkdir($base . '/SQLite', 0755, true);
            $this->assertSame($base . '/SQLite', Dialecte::dossier($base, 'mariadb'));
            $this->assertSame($base . '/SQLite', Dialecte::dossier($base, 'oracle'));
            $this->assertSame($base . '/SQLite', Dialecte::dossier($base, Dialecte::SQLITE));
            rmdir($base . '/SQLite');
        } finally {
            rmdir($base);
        }
    }
}
