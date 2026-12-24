<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Database\Migrations\Migration;
use App\Perso\SQLPerso;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Migrations du cœur sur une base SQLite vide, dans l'ordre alphabétique
 * (comme `php mabika migrate`) : aucune ne doit échouer, et la table
 * `users` créée doit déjà contenir la colonne `menu_reduit`.
 *
 * La base utilisée est la base principale isolée des tests
 * (PRIVATE_DB_PATH, voir bootstrap.php) : `CreateUsersTable` ignore le PDO
 * injecté et rouvre cette base via SQLPerso::sqlite3(), c'est donc elle que
 * le test prépare et vérifie. Le singleton SQLPerso garantit que les deux
 * connexions désignent le même fichier.
 */
final class MigrationsCoeurTest extends TestCase
{
    private const CLE_ENV = 'SEED_PROGRAMMEUR_PASSWORD';

    private ?PDO $pdo = null;

    /** Valeurs d'origine des deux canaux lus par env() : [$_ENV, getenv()]. */
    private array $envAvant = [null, false];

    protected function setUp(): void
    {
        $this->envAvant = [$_ENV[self::CLE_ENV] ?? null, getenv(self::CLE_ENV)];

        // Mot de passe d'admin factice pour CreateUsersTable. Les deux canaux
        // sont fixés : env() lit $_ENV d'abord, et loadEnv() (immutable) ne
        // doit pas écraser la valeur par celle du .env du projet.
        $_ENV[self::CLE_ENV] = 'mot-de-passe-de-test';
        putenv(self::CLE_ENV . '=mot-de-passe-de-test');

        $this->pdo = SQLPerso::sqlite3('');
        if ($this->pdo === null) {
            $this->fail('Base SQLite de test indisponible');
        }

        $this->viderTables();
    }

    protected function tearDown(): void
    {
        if ($this->pdo !== null) {
            $this->viderTables();
            $this->pdo = null;
        }

        // Restauration exacte de chaque canal, absence comprise : laisser
        // la valeur factice fuirait vers les tests suivants.
        [$dansEnv, $dansGetenv] = $this->envAvant;
        if ($dansEnv === null) {
            unset($_ENV[self::CLE_ENV]);
        } else {
            $_ENV[self::CLE_ENV] = $dansEnv;
        }
        if ($dansGetenv === false) {
            putenv(self::CLE_ENV);
        } else {
            putenv(self::CLE_ENV . '=' . $dansGetenv);
        }
    }

    /** Base vide : supprime toutes les tables, comme sur une installation neuve. */
    private function viderTables(): void
    {
        $tables = $this->pdo->query(
            "SELECT name FROM sqlite_master
             WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $this->pdo->exec('DROP TABLE IF EXISTS "' . str_replace('"', '""', $table) . '"');
        }
    }

    public function testLesMigrationsDuCoeurSurBaseVideCreentUsersAvecMenuReduit(): void
    {
        $dossier = dirname(__DIR__) . '/app/Perso/Database/Migrations/data';
        $fichiers = glob($dossier . '/*.php') ?: [];
        sort($fichiers);
        $this->assertNotEmpty($fichiers, 'Aucune migration du cœur trouvée');

        foreach ($fichiers as $fichier) {
            // Même chargement que mabika : require_once du fichier, puis
            // instanciation de la classe du même nom dans le namespace cœur.
            require_once $fichier;
            $classe = 'App\\Perso\\Database\\Migrations\\' . basename($fichier, '.php');
            $this->assertTrue(class_exists($classe), "Classe de migration introuvable : $classe");

            /** @var Migration $migration */
            $migration = new $classe('', $this->pdo);
            $migration->up();
        }

        $colonnes = array_column(
            $this->pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC),
            'name'
        );
        $this->assertContains('menu_reduit', $colonnes);

        // L'administrateur seedé par CreateUsersTable porte la valeur par défaut.
        $this->assertSame(
            'N',
            $this->pdo->query('SELECT menu_reduit FROM users WHERE id = 1')->fetchColumn()
        );
    }
}
