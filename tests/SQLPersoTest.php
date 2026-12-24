<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\SQLPerso;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests des connexions SQLPerso::sqlite3() : null (aucune comptabilité choisie)
 * et base nommée (comptabilité choisie).
 *
 * Isolement : TEMP_MABDJULU pointe vers un répertoire temporaire unique
 * (créé en setUp, supprimé en tearDown) — les bases nommées ne touchent
 * jamais le /tmp/MabDJULU/ de l'application. PRIVATE_DB_PATH (base
 * principale) est isolé par le bootstrap de test.
 */
final class SQLPersoTest extends TestCase
{
    private string $nomTest;
    private string $dossierTest;

    protected function setUp(): void
    {
        require_once dirname(__DIR__) . '/app/Perso/Configs.php';
        $this->dossierTest = sys_get_temp_dir() . '/mabdjulu_sqlperso_' . uniqid() . '/';
        mkdir($this->dossierTest, 0755, true);
        session()->set('TEMP_MABDJULU', $this->dossierTest);
        $this->nomTest = 'test_compta_' . uniqid();
    }

    protected function tearDown(): void
    {
        $dossier = $this->dossierTest . $this->nomTest . '/';
        if (is_dir($dossier)) {
            foreach (glob($dossier . '/*') ?: [] as $f) {
                NettoyageTemporaire::supprimerFichier($f);
            }
            NettoyageTemporaire::supprimerDossier($dossier);
        }
        if (is_dir($this->dossierTest)) {
            NettoyageTemporaire::supprimerDossier($this->dossierTest);
        }
    }

    public function testSqlite3NullNeLancePasDeTypeError(): void
    {
        // getSess('choix_bdd') renvoie null avant le choix d'une comptabilité.
        $pdo = SQLPerso::sqlite3(null);

        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame(1, (int) $pdo->query('SELECT 1')->fetchColumn());
    }

    public function testSqlite3NullRetombeSurLaBasePrincipale(): void
    {
        // sqlite3(null) doit se comporter comme sqlite3('') : base principale.
        $null = SQLPerso::sqlite3(null);
        $vide = SQLPerso::sqlite3('');

        $this->assertSame(
            $null->query('SELECT sqlite_version()')->fetchColumn(),
            $vide->query('SELECT sqlite_version()')->fetchColumn()
        );
    }

    public function testSqlite3AvecNomOuvreLaBaseNommee(): void
    {
        $pdo = SQLPerso::sqlite3($this->nomTest);

        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertFileExists(
            $this->dossierTest . $this->nomTest . '/' . $this->nomTest . '.db'
        );
    }

    public function testSqlite3EnregistreLesFonctionsCrypto(): void
    {
        // Les requêtes en ENCODE()/DECODE() doivent fonctionner sur les
        // connexions sqlite3() (ex. Marchandises_verif utilise DECODE()).
        // Vérification sur l'instance : sqliteCreateFunction est une méthode
        // d'instance du driver pdo_sqlite (method_exists(PDO::class, ...)
        // renvoie toujours false, garde inefficace).
        $probe = new PDO('sqlite::memory:');
        if (!method_exists($probe, 'sqliteCreateFunction')) {
            $this->markTestSkipped('pdo_sqlite absent : sqliteCreateFunction indisponible');
        }

        $pdo = SQLPerso::sqlite3($this->nomTest);
        $pdo->exec('CREATE TABLE t (v TEXT)');
        $pdo->exec("INSERT INTO t (v) VALUES (ENCODE('hello'))");

        $this->assertSame('hello', $pdo->query('SELECT DECODE(v) FROM t')->fetchColumn());
    }
}