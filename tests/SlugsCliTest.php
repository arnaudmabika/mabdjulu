<?php

declare(strict_types=1);

namespace Tests;

use App\Database\Tools\SlugsCli;
use App\Perso\SQLPerso;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la commande slugs:convert (underscores → tirets) :
 * dry-run, application, idempotence, suffixe « _id<user> » conservé,
 * valeurs chiffrées de la BDD.
 */
final class SlugsCliTest extends TestCase
{
    private string $racine;
    private string $dbPath;

    /** Chemins créés dans le bac à sable, indexés par nom attendu. */
    private array $chemins = [];

    protected function setUp(): void
    {
        require_once dirname(__DIR__) . '/app/Perso/Configs.php';

        $this->racine = sys_get_temp_dir() . '/mabika_slugs_test_' . uniqid();
        $this->dbPath = $this->racine . '/mabdjulu.db';

        mkdir($this->racine . '/MabDJULU/Ma_Compta_id5', 0777, true);
        mkdir($this->racine . '/MabDJULU/Simple', 0777, true);
        mkdir($this->racine . '/cache/Ma_Compta_id5', 0777, true);
        mkdir($this->racine . '/Comptabilites', 0777, true);

        touch($this->racine . '/MabDJULU/Ma_Compta_id5/Ma_Compta_id5.mco');
        touch($this->racine . '/MabDJULU/Simple/Simple.mco');
        file_put_contents($this->racine . '/cache/Ma_Compta_id5/cache.dat', 'x');
        file_put_contents($this->racine . '/Comptabilites/Ma_Compta_id5.db', 'x');

        $pdo = new PDO('sqlite:' . $this->dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE admin_connexion (id INTEGER PRIMARY KEY AUTOINCREMENT, comptabilite TEXT)');
        $stmt = $pdo->prepare('INSERT INTO admin_connexion (comptabilite) VALUES (?)');
        $stmt->execute(['Ma_Compta_id5']);
        $stmt->execute(['Simple']);
        $stmt->execute(['Compta_Sans_Suffixe']);

        putenv('MABIKA_SLUGS_DB=' . $this->dbPath);
    }

    protected function tearDown(): void
    {
        putenv('MABIKA_SLUGS_DB');
        if (is_dir($this->racine)) {
            $this->supprimerRecursivement($this->racine);
        }
    }

    /** @return list<string> Racines à scanner (bac à sable uniquement). */
    private function racines(): array
    {
        return [
            $this->racine . '/MabDJULU',
            $this->racine . '/cache',
            $this->racine . '/Comptabilites',
        ];
    }

    private function executer(bool $apply = false): string
    {
        ob_start();
        (new SlugsCli($apply))->run($this->racines());
        return (string) ob_get_clean();
    }

    private function valeursBdd(): array
    {
        $pdo = new PDO('sqlite:' . $this->dbPath);
        return array_map(
            static fn (array $r): string => (string) $r['comptabilite'],
            $pdo->query('SELECT comptabilite FROM admin_connexion ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function testDryRunNeModifieRien(): void
    {
        $sortie = $this->executer(false);

        $this->assertStringContainsString('DRY-RUN', $sortie);
        $this->assertStringContainsString('Ma_Compta_id5', $sortie);
        $this->assertStringContainsString('rien n\'a été modifié', $sortie);

        // Aucun fichier renommé
        $this->assertDirectoryExists($this->racine . '/MabDJULU/Ma_Compta_id5');
        $this->assertFileExists($this->racine . '/MabDJULU/Ma_Compta_id5/Ma_Compta_id5.mco');
        $this->assertFileExists($this->racine . '/Comptabilites/Ma_Compta_id5.db');
        // BDD inchangée
        $this->assertSame(['Ma_Compta_id5', 'Simple', 'Compta_Sans_Suffixe'], $this->valeursBdd());
    }

    public function testApplyRenommeFichiersEtMetAJourLaBdd(): void
    {
        $sortie = $this->executer(true);

        $this->assertStringContainsString('✔', $sortie);

        // Dossier + fichier interne renommés, suffixe « _id5 » conservé
        $this->assertDirectoryExists($this->racine . '/MabDJULU/Ma-Compta_id5');
        $this->assertFileExists($this->racine . '/MabDJULU/Ma-Compta_id5/Ma-Compta_id5.mco');
        $this->assertDirectoryDoesNotExist($this->racine . '/MabDJULU/Ma_Compta_id5');

        // Cache et .db renommés (le suffixe _id5 n'est PAS converti en -id5)
        $this->assertDirectoryExists($this->racine . '/cache/Ma-Compta_id5');
        $this->assertFileExists($this->racine . '/Comptabilites/Ma-Compta_id5.db');
        $this->assertFileDoesNotExist($this->racine . '/Comptabilites/Ma-Compta-id5.db');
        $this->assertStringNotContainsString('Ma-Compta-id5.db', $sortie);

        // Comptabilité sans underscore intouchée
        $this->assertDirectoryExists($this->racine . '/MabDJULU/Simple');
        $this->assertFileExists($this->racine . '/MabDJULU/Simple/Simple.mco');

        // BDD mise à jour
        $this->assertSame(['Ma-Compta_id5', 'Simple', 'Compta-Sans-Suffixe'], $this->valeursBdd());
    }

    public function testIdempotence(): void
    {
        $this->executer(true);

        $sortie = $this->executer(false);
        $this->assertStringContainsString('Aucun slug contenant des underscores trouvé', $sortie);
    }

    public function testValeursChiffreesConservees(): void
    {
        // Insère une valeur chiffrée comme le fait l'application (ENCODE).
        $sqlperso = new SQLPerso();
        $pdo = new PDO('sqlite:' . $this->dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt = $pdo->prepare('INSERT INTO admin_connexion (comptabilite) VALUES (?)');
        $stmt->execute([$sqlperso->crypter('Ma_Compta_id5')]);

        $this->executer(true);

        $pdo = new PDO('sqlite:' . $this->dbPath);
        $brut = $pdo->query(
            "SELECT comptabilite FROM admin_connexion WHERE id = (SELECT MAX(id) FROM admin_connexion)"
        )->fetchColumn();

        // Toujours chiffré (pas stocké en clair) et déchiffre vers le nouveau nom
        $this->assertNotSame('Ma-Compta_id5', $brut);
        $this->assertSame('Ma-Compta_id5', $sqlperso->decrypter((string) $brut));
    }

    private function supprimerRecursivement(string $dossier): void
    {
        foreach (glob($dossier . '/*') ?: [] as $element) {
            is_dir($element) ? $this->supprimerRecursivement($element) : unlink($element);
        }
        rmdir($dossier);
    }
}
