<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\SQLPerso;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests P2-1 : SQLPerso::sqlite3() est un singleton par base de données.
 * Deux appels successifs avec le même nom de base retournent la MÊME
 * instance PDO (plus de réouverture de connexion à chaque appel), tout en
 * gardant une connexion distincte par base.
 */
final class SQLPersoConnexionsTest extends TestCase
{
    private string $nomTest;
    private string $dossierTest;

    protected function setUp(): void
    {
        require_once dirname(__DIR__) . '/app/Perso/Configs.php';
        $this->dossierTest = sys_get_temp_dir() . '/mabdjulu_sqlperso_instance_' . uniqid() . '/';
        mkdir($this->dossierTest, 0755, true);
        session()->set('TEMP_MABDJULU', $this->dossierTest);
        $this->nomTest = 'test_connex_' . uniqid();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossierTest . '/*', GLOB_ONLYDIR) ?: [] as $sousDossier) {
            foreach (glob($sousDossier . '/*') ?: [] as $f) {
                NettoyageTemporaire::supprimerFichier($f);
            }
            NettoyageTemporaire::supprimerDossier($sousDossier);
        }
        foreach (glob($this->dossierTest . '/*') ?: [] as $f) {
            if (is_file($f)) {
                NettoyageTemporaire::supprimerFichier($f);
            }
        }
        if (is_dir($this->dossierTest)) {
            NettoyageTemporaire::supprimerDossier($this->dossierTest);
        }
    }

    public function testMemeBaseMemeInstance(): void
    {
        $pdo1 = SQLPerso::sqlite3($this->nomTest);
        $pdo2 = SQLPerso::sqlite3($this->nomTest);

        $this->assertInstanceOf(PDO::class, $pdo1);
        $this->assertSame($pdo1, $pdo2);
    }

    public function testBasesDifferentesInstancesDifferentes(): void
    {
        $bddA = $this->nomTest . '_a';
        $bddB = $this->nomTest . '_b';

        $pdoA = SQLPerso::sqlite3($bddA);
        $pdoB = SQLPerso::sqlite3($bddB);

        $this->assertNotSame($pdoA, $pdoB);
    }

    public function testNullEtVideRetombentSurLaBasePrincipalePartagee(): void
    {
        // sqlite3(null) et sqlite3('') désignent la base principale :
        // ils doivent partager la même connexion en cache.
        $pdoNull = SQLPerso::sqlite3(null);
        $pdoVide = SQLPerso::sqlite3('');

        $this->assertSame($pdoNull, $pdoVide);
    }

    public function testEncodageToujoursEnregistreSurLaPremiereOuverture(): void
    {
        // La connexion mise en cache garde les fonctions ENCODE/DECODE
        // (enregistrées lors de la première ouverture via self::encodage()).
        $pdo = SQLPerso::sqlite3($this->nomTest);
        $pdo->exec('CREATE TABLE t (v TEXT)');
        $pdo->exec("INSERT INTO t (v) VALUES (ENCODE('roundtrip'))");

        $this->assertSame('roundtrip', $pdo->query('SELECT DECODE(v) FROM t')->fetchColumn());

        $cached = SQLPerso::sqlite3($this->nomTest);
        $this->assertSame('roundtrip', $cached->query('SELECT DECODE(v) FROM t')->fetchColumn());
    }
}